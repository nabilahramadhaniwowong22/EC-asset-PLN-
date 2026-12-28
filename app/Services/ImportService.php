<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetRecord;
use App\Models\Category;
use App\Models\Location;
use App\Models\Period;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

class ImportService
{
    /**
     * Membaca file .xlsx, memvalidasi struktur & baris (header baris 7, data baris 8+),
     * dan mengembalikan ringkasan preview + daftar error.
     *
     * @return array{
     *   file_hash: string,
     *   sheet_name: string,
     *   period: Period,
     *   forced_location_id: int|null,
     *   valid_rows: array<int, array<string, mixed>>,
     *   skipped_duplicate_imports: int,
     *   errors: array<int, array{row: int, message: string}>
     * }
     */
    public function analyze(string $diskPath, string $sheetType, int $periodId, ?int $forcedLocationId = null): array
    {
        $period = Period::query()->findOrFail($periodId);
        $forcedLocation = $forcedLocationId !== null
            ? Location::query()->findOrFail($forcedLocationId)
            : null;

        $fullPath = Storage::disk('local')->path($diskPath);

        if (! file_exists($fullPath)) {
            throw new RuntimeException("File tidak ditemukan di penyimpanan privat: {$diskPath}");
        }

        $fileHash = hash_file('sha256', $fullPath);
        $targetSheetName = $sheetType === '2026' ? 'Data 2026' : 'Referensi 2020';

        $reader = new Reader();
        $reader->open($fullPath);

        $foundSheet = false;
        $rowNumber = 0;
        $validRows = [];
        $errors = [];
        $skippedDuplicateImports = 0;
        $seenBarcodesInFile = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                if (trim($sheet->getName()) !== $targetSheetName) {
                    continue;
                }

                $foundSheet = true;
                $rowNumber = 0;

                /** @var Row $row */
                foreach ($sheet->getRowIterator() as $row) {
                    $rowNumber++;

                    if ($rowNumber < 7) {
                        continue;
                    }

                    $cells = [];
                    foreach ($row->getCells() as $cell) {
                        $cells[] = $cell->getValue();
                    }

                    if ($rowNumber === 7) {
                        $this->validateHeader($cells, $sheetType);
                        continue;
                    }

                    if ($this->isIgnorableRow($cells, $sheetType)) {
                        continue;
                    }

                    // Cek apakah baris identik pada file yang sama sudah pernah diimpor
                    $alreadyImported = AssetRecord::query()
                        ->where('period_id', $period->id)
                        ->when($forcedLocation !== null, fn ($q) => $q->where('location_id', $forcedLocation->id))
                        ->where('source_file_hash', $fileHash)
                        ->where('source_sheet', $targetSheetName)
                        ->where('source_row', $rowNumber)
                        ->exists();

                    if ($alreadyImported) {
                        $skippedDuplicateImports++;
                        continue;
                    }

                    $parsed = $sheetType === '2026'
                        ? $this->parseData2026Row($cells, $rowNumber)
                        : $this->parseReference2020Row($cells, $rowNumber);

                    if (! empty($parsed['errors'])) {
                        foreach ($parsed['errors'] as $msg) {
                            $errors[] = [
                                'row' => $rowNumber,
                                'message' => $msg,
                            ];
                        }
                        continue;
                    }

                    $barcode = $parsed['barcode'];
                    if ($barcode !== null) {
                        if (isset($seenBarcodesInFile[$barcode])) {
                            $errors[] = [
                                'row' => $rowNumber,
                                'message' => "Barcode ganda di sheet {$targetSheetName}: {$barcode} (muncul juga di baris {$seenBarcodesInFile[$barcode]}).",
                            ];
                            continue;
                        }
                        $seenBarcodesInFile[$barcode] = $rowNumber;
                    }

                    if ($forcedLocation !== null) {
                        $parsed['data']['location_code'] = $forcedLocation->code;
                        $parsed['data']['location_name'] = $forcedLocation->name;
                    }

                    $validRows[] = $parsed['data'];
                }

                break;
            }
        } finally {
            $reader->close();
        }

        if (! $foundSheet) {
            throw new RuntimeException("Sheet \"{$targetSheetName}\" tidak ditemukan di file Excel.");
        }

        return [
            'file_hash' => $fileHash,
            'sheet_name' => $targetSheetName,
            'period' => $period,
            'forced_location_id' => $forcedLocation?->id,
            'valid_rows' => $validRows,
            'skipped_duplicate_imports' => $skippedDuplicateImports,
            'errors' => $errors,
        ];
    }

    /**
     * Menyimpan hasil analisis yang valid ke database dalam satu transaksi atomik.
     * Jika ada error validasi, proses ditolak agar tidak menghasilkan data parsial.
     *
     * @param  array<string, mixed>  $analysis
     * @return array{imported_count: int, skipped_duplicates: int, error_count: int}
     */
    public function commit(array $analysis, int $userId, bool $allowPartialErrors = false): array
    {
        if (! empty($analysis['errors']) && ! $allowPartialErrors) {
            throw new RuntimeException('Terdapat baris bermasalah pada file Excel. Perbaiki data terlebih dahulu sebelum konfirmasi import.');
        }

        /** @var Period $period */
        $period = $analysis['period'];
        $fileHash = $analysis['file_hash'];
        $sheetName = $analysis['sheet_name'];
        $validRows = $analysis['valid_rows'];
        $forcedLocationId = isset($analysis['forced_location_id']) && $analysis['forced_location_id'] !== null
            ? (int) $analysis['forced_location_id']
            : null;

        $forcedLocation = $forcedLocationId !== null
            ? Location::query()->findOrFail($forcedLocationId)
            : null;

        $importedCount = 0;

        DB::transaction(function () use ($validRows, $period, $fileHash, $sheetName, $userId, $forcedLocation, &$importedCount): void {
            $lockedPeriod = Period::query()->whereKey($period->id)->lockForUpdate()->firstOrFail();

            if ($lockedPeriod->status === 'closed') {
                throw new RuntimeException("Periode {$lockedPeriod->year} sudah ditutup (read-only).");
            }

            foreach ($validRows as $rowData) {
                $barcode = $rowData['barcode'];
                $asset = null;

                if ($barcode !== null) {
                    $asset = Asset::query()
                        ->where('barcode', $barcode)
                        ->lockForUpdate()
                        ->first();
                }

                if (! $asset) {
                    $asset = Asset::create([
                        'barcode' => $barcode,
                        'registration_status' => 'registered',
                        'registered_at' => now(),
                    ]);
                } elseif ($asset->registration_status !== 'archived') {
                    $asset->update([
                        'registration_status' => 'registered',
                        'registered_at' => $asset->registered_at ?? now(),
                    ]);
                }

                // Cek konflik snapshot pada pasangan (asset_id, period_id) (serta location_id jika terikat unit)
                $existingRecord = AssetRecord::query()
                    ->where('asset_id', $asset->id)
                    ->where('period_id', $lockedPeriod->id)
                    ->when($forcedLocation !== null, fn ($q) => $q->where('location_id', $forcedLocation->id))
                    ->first();

                if ($existingRecord) {
                    $sameSourceFile = $existingRecord->source_file_hash === $fileHash
                        && $existingRecord->source_sheet === $sheetName
                        && (int) $existingRecord->source_row === (int) $rowData['source_row'];

                    if ($sameSourceFile) {
                        continue;
                    }

                    throw new RuntimeException(
                        "Konflik snapshot pada baris {$rowData['source_row']}: aset (ID {$asset->id}) sudah memiliki data resmi pada periode {$lockedPeriod->year}."
                    );
                }

                $categoryId = null;
                if (! empty($rowData['category_name'])) {
                    $category = Category::query()
                        ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($rowData['category_name']))])
                        ->first();

                    if ($category) {
                        $categoryId = $category->id;
                    }
                }

                $locationId = null;
                $locationName = $rowData['location_name'];

                if ($forcedLocation !== null) {
                    $locationId = $forcedLocation->id;
                    $locationName = $forcedLocation->name;
                } elseif (! empty($rowData['location_code'])) {
                    $code = trim((string) $rowData['location_code']);
                    $location = Location::query()->where('code', $code)->lockForUpdate()->first();

                    if (! $location) {
                        $location = Location::create([
                            'code' => $code,
                            'name' => filled($rowData['location_name']) ? trim((string) $rowData['location_name']) : $code,
                            'is_active' => true,
                        ]);
                    }

                    $locationId = $location->id;
                }

                $verificationStatus = $lockedPeriod->status === 'reference'
                    ? 'reference'
                    : ($rowData['verification_status'] ?? 'unverified');

                AssetRecord::create([
                    'asset_id' => $asset->id,
                    'period_id' => $lockedPeriod->id,
                    'category_id' => $categoryId,
                    'location_id' => $locationId,
                    'location_name' => $locationName,
                    'old_inventory_number' => $rowData['old_inventory_number'],
                    'description' => $rowData['description'],
                    'type_brand' => $rowData['type_brand'],
                    'specification_serial' => $rowData['specification_serial'],
                    'unit' => $rowData['unit'],
                    'quantity' => $rowData['quantity'],
                    'acquisition_year' => $rowData['acquisition_year'],
                    'acquisition_price' => $rowData['acquisition_price'],
                    'price_confirmed' => $rowData['price_confirmed'],
                    'sub_location' => $rowData['sub_location'],
                    'condition' => $rowData['condition'],
                    'usage_status' => $rowData['usage_status'],
                    'pic' => $rowData['pic'],
                    'document_reference' => $rowData['document_reference'],
                    'notes' => $rowData['notes'],
                    'verification_status' => $verificationStatus,
                    'verification_date' => $rowData['verification_date'],
                    'inspector_name_source' => $rowData['inspector_name_source'],
                    'source_sheet' => $sheetName,
                    'source_row' => $rowData['source_row'],
                    'source_file_hash' => $fileHash,
                    'source_payload' => $rowData['source_payload'],
                ]);

                $importedCount++;
            }

            ActivityLog::create([
                'user_id' => $userId,
                'subject_type' => 'period',
                'subject_id' => $lockedPeriod->id,
                'action' => 'import_excel',
                'old_value' => null,
                'new_value' => [
                    'period_year' => $lockedPeriod->year,
                    'location_id' => $forcedLocation?->id,
                    'location_code' => $forcedLocation?->code,
                    'sheet_name' => $sheetName,
                    'file_hash' => $fileHash,
                    'imported_count' => $importedCount,
                ],
            ]);
        });

        return [
            'imported_count' => $importedCount,
            'skipped_duplicates' => (int) $analysis['skipped_duplicate_imports'],
            'error_count' => count($analysis['errors']),
        ];
    }

    private function validateHeader(array $cells, string $sheetType): void
    {
        $minCols = $sheetType === '2026' ? 25 : 16;
        if (count($cells) < $minCols) {
            throw new RuntimeException('Struktur kolom pada baris 7 tidak sesuai (ditemukan ' . count($cells) . " kolom, minimal {$minCols} kolom).");
        }
    }

    private function isIgnorableRow(array $cells, string $sheetType): bool
    {
        if ($sheetType === '2026') {
            $barcode = $this->cleanString($cells[1] ?? null);
            $description = $this->cleanString($cells[3] ?? null);

            return $barcode === null && $description === null;
        }

        $barcode = $this->cleanString($cells[1] ?? null);
        $description = $this->cleanString($cells[5] ?? null);

        return $barcode === null && $description === null;
    }

    /**
     * Parsing sheet Data 2026 (25 kolom, indeks 0..24 => kolom A..Y).
     */
    private function parseData2026Row(array $cells, int $rowNumber): array
    {
        $errors = [];

        $rawNo = $cells[0] ?? null;
        $barcode = $this->cleanString($cells[1] ?? null);
        $oldInv = $this->cleanString($cells[2] ?? null);
        $description = $this->cleanString($cells[3] ?? null);
        $categoryName = $this->cleanString($cells[4] ?? null);
        $typeBrand = $this->cleanString($cells[5] ?? null);
        $specSerial = $this->cleanString($cells[6] ?? null);
        $unit = $this->cleanString($cells[7] ?? null);
        $qtyRaw = $cells[8] ?? null;
        $yearRaw = $cells[9] ?? null;
        $priceRaw = $cells[10] ?? null;
        $oldLocCode = $this->cleanString($cells[11] ?? null);
        $oldLocName = $this->cleanString($cells[12] ?? null);
        $locCode = $this->cleanString($cells[13] ?? null);
        $locName = $this->cleanString($cells[14] ?? null);
        $subLocation = $this->cleanString($cells[15] ?? null);
        $condition = $this->cleanString($cells[16] ?? null);
        $usageStatus = $this->cleanString($cells[17] ?? null);
        $pic = $this->cleanString($cells[18] ?? null);
        $docRef = $this->cleanString($cells[19] ?? null);
        $notes = $this->cleanString($cells[20] ?? null);
        $verDateRaw = $cells[21] ?? null;
        $inspectorSource = $this->cleanString($cells[22] ?? null);
        $barcodeStatusRaw = $cells[23] ?? null;
        $verFlagRaw = $this->cleanString($cells[24] ?? null);

        if ($description === null) {
            $errors[] = 'Deskripsi Barang (kolom D) wajib diisi.';
        }

        $quantity = $this->parseNonNegativeDecimal($qtyRaw, 'Jumlah (kolom I)', $errors);
        $acquisitionYear = $this->parseAcquisitionYear($yearRaw, 'Tahun Perolehan (kolom J)', $errors);
        $acquisitionPrice = $this->parseNonNegativeDecimal($priceRaw, 'Harga (kolom K)', $errors);

        $verificationDate = $this->parseFlexibleDate($verDateRaw, 'Tanggal Pendataan (kolom V)', $errors);
        $verFlagUpper = strtoupper((string) ($verFlagRaw ?? ''));

        if (in_array($verFlagUpper, ['Y', 'YA', 'YES', 'VERIFIED', 'SUDAH DIVERIFIKASI'], true)) {
            $verificationStatus = $verificationDate !== null ? 'verified' : 'date_missing';
        } else {
            $verificationStatus = 'unverified';
        }

        $payload = [
            'source_row_number' => $rowNumber,
            'no' => $rawNo,
            'barcode' => $barcode,
            'old_inventory_number' => $oldInv,
            'description' => $description,
            'category_name' => $categoryName,
            'type_brand' => $typeBrand,
            'specification_serial' => $specSerial,
            'unit' => $unit,
            'quantity' => $qtyRaw,
            'acquisition_year' => $yearRaw,
            'acquisition_price' => $priceRaw,
            'last_2020_location_code' => $oldLocCode,
            'last_2020_location_name' => $oldLocName,
            'location_code' => $locCode,
            'location_name' => $locName,
            'sub_location' => $subLocation,
            'condition' => $condition,
            'usage_status' => $usageStatus,
            'pic' => $pic,
            'document_reference' => $docRef,
            'notes' => $notes,
            'verification_date' => $verDateRaw,
            'inspector_name_source' => $inspectorSource,
            'barcode_status_formula' => $barcodeStatusRaw,
            'verification_2026_raw' => $verFlagRaw,
        ];

        return [
            'barcode' => $barcode,
            'errors' => $errors,
            'data' => [
                'source_row' => $rowNumber,
                'barcode' => $barcode,
                'old_inventory_number' => $oldInv,
                'description' => $description ?? '',
                'category_name' => $categoryName,
                'type_brand' => $typeBrand,
                'specification_serial' => $specSerial,
                'unit' => $unit,
                'quantity' => $quantity,
                'acquisition_year' => $acquisitionYear,
                'acquisition_price' => $acquisitionPrice,
                'price_confirmed' => false,
                'location_code' => $locCode,
                'location_name' => $locName,
                'sub_location' => $subLocation,
                'condition' => $condition,
                'usage_status' => $usageStatus,
                'pic' => $pic,
                'document_reference' => $docRef,
                'notes' => $notes,
                'verification_status' => $verificationStatus,
                'verification_date' => $verificationDate,
                'inspector_name_source' => $inspectorSource,
                'source_payload' => $payload,
            ],
        ];
    }

    /**
     * Parsing sheet Referensi 2020 (16 kolom, indeks 0..15 => kolom A..P).
     */
    private function parseReference2020Row(array $cells, int $rowNumber): array
    {
        $errors = [];

        $rawNo = $cells[0] ?? null;
        $barcode = $this->cleanString($cells[1] ?? null);
        $oldInv = $this->cleanString($cells[2] ?? null);
        $locCode = $this->cleanString($cells[3] ?? null);
        $locName = $this->cleanString($cells[4] ?? null);
        $description = $this->cleanString($cells[5] ?? null);
        $typeBrand = $this->cleanString($cells[6] ?? null);
        $unit = $this->cleanString($cells[7] ?? null);
        $qtyRaw = $cells[8] ?? null;
        $yearRaw = $cells[9] ?? null;
        $priceRaw = $cells[10] ?? null;
        $condition = $this->cleanString($cells[11] ?? null);
        $pic = $this->cleanString($cells[12] ?? null);
        $subLocation = $this->cleanString($cells[13] ?? null);
        $notes = $this->cleanString($cells[14] ?? null);
        $sourceLine2020 = $cells[15] ?? null;

        if ($description === null) {
            $errors[] = 'Deskripsi Barang (kolom F) wajib diisi.';
        }

        $quantity = $this->parseNonNegativeDecimal($qtyRaw, 'Jumlah (kolom I)', $errors);
        $acquisitionYear = $this->parseAcquisitionYear($yearRaw, 'Tahun Perolehan (kolom J)', $errors);
        $acquisitionPrice = $this->parseNonNegativeDecimal($priceRaw, 'Harga (kolom K)', $errors);

        $payload = [
            'source_row_number' => $rowNumber,
            'no' => $rawNo,
            'barcode' => $barcode,
            'old_inventory_number' => $oldInv,
            'location_code' => $locCode,
            'location_name' => $locName,
            'description' => $description,
            'type_brand' => $typeBrand,
            'unit' => $unit,
            'quantity' => $qtyRaw,
            'acquisition_year' => $yearRaw,
            'acquisition_price' => $priceRaw,
            'condition' => $condition,
            'pic' => $pic,
            'sub_location' => $subLocation,
            'notes' => $notes,
            'source_line_2020' => $sourceLine2020,
        ];

        return [
            'barcode' => $barcode,
            'errors' => $errors,
            'data' => [
                'source_row' => $rowNumber,
                'barcode' => $barcode,
                'old_inventory_number' => $oldInv,
                'description' => $description ?? '',
                'category_name' => null,
                'type_brand' => $typeBrand,
                'specification_serial' => null,
                'unit' => $unit,
                'quantity' => $quantity,
                'acquisition_year' => $acquisitionYear,
                'acquisition_price' => $acquisitionPrice,
                'price_confirmed' => false,
                'location_code' => $locCode,
                'location_name' => $locName,
                'sub_location' => $subLocation,
                'condition' => $condition,
                'usage_status' => null,
                'pic' => $pic,
                'document_reference' => null,
                'notes' => $notes,
                'verification_status' => 'reference',
                'verification_date' => null,
                'inspector_name_source' => null,
                'source_payload' => $payload,
            ],
        ];
    }

    private function cleanString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_float($value) || is_int($value)) {
            $str = trim((string) $value);
            return $str === '' ? null : $str;
        }

        $str = trim((string) $value);

        return $str === '' ? null : $str;
    }

    private function parseNonNegativeDecimal(mixed $value, string $fieldLabel, array &$errors): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (is_numeric($value)) {
            $num = (float) $value;
            if ($num < 0) {
                $errors[] = "{$fieldLabel} tidak boleh bernilai negatif.";
                return null;
            }
            return number_format($num, 3, '.', '');
        }

        $normalized = str_replace(',', '.', trim((string) $value));
        if (! is_numeric($normalized) || (float) $normalized < 0) {
            $errors[] = "{$fieldLabel} tidak valid: " . (string) $value;
            return null;
        }

        return number_format((float) $normalized, 3, '.', '');
    }

    private function parseAcquisitionYear(mixed $value, string $fieldLabel, array &$errors): ?int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '0' || (is_numeric($trimmed) && (int) $trimmed === 0)) {
            return null;
        }

        if (! preg_match('/^\d{4}$/', $trimmed)) {
            $errors[] = "{$fieldLabel} tidak valid: {$trimmed}";
            return null;
        }

        $year = (int) $trimmed;
        if ($year < 1900 || $year > 2100) {
            $errors[] = "{$fieldLabel} di luar rentang wajar: {$year}";
            return null;
        }

        return $year;
    }

    private function parseFlexibleDate(mixed $value, string $fieldLabel, array &$errors): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('Y-m-d');
        }

        if (is_int($value) || is_float($value)) {
            if ((float) $value > 1000) {
                $days = (int) floor((float) $value);
                return Carbon::create(1899, 12, 30)->addDays($days)->format('Y-m-d');
            }
            $errors[] = "{$fieldLabel} format tanggal angka tidak valid: " . (string) $value;
            return null;
        }

        $str = trim((string) $value);
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{2}|\d{4})$/', $str, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $yearRaw = (int) $m[3];
            $year = strlen($m[3]) === 2 ? (2000 + $yearRaw) : $yearRaw;

            if (! checkdate($month, $day, $year)) {
                $errors[] = "{$fieldLabel} tidak valid: {$str}";
                return null;
            }

            return sprintf('%04d-%02d-%02d', $year, $month, $day);
        }

        try {
            return Carbon::parse($str)->format('Y-m-d');
        } catch (\Throwable) {
            $errors[] = "{$fieldLabel} tidak dapat dibaca: {$str}";
            return null;
        }
    }
}
