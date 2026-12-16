<x-filament-panels::page>
    <form wire:submit="analyzeFile" class="space-y-6">
        {{ $this->form }}

        <div class="flex items-center gap-3">
            <x-filament::button type="submit">
                Analisis & Preview File
            </x-filament::button>
        </div>
    </form>

    @if ($previewResult)
        <x-filament::section heading="Hasil Preview Analisis ({{ $previewResult['sheet_name'] }} - Periode {{ $previewResult['period_year'] }})" class="mt-6">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3 mb-4">
                <div class="rounded-lg border p-3">
                    <div class="text-xs text-gray-500">Baris Siap Diimpor</div>
                    <div class="text-xl font-bold text-success-600">{{ $previewResult['valid_count'] }}</div>
                </div>
                <div class="rounded-lg border p-3">
                    <div class="text-xs text-gray-500">Baris Duplikat Terlewati</div>
                    <div class="text-xl font-bold text-info-600">{{ $previewResult['skipped_duplicate_imports'] }}</div>
                </div>
                <div class="rounded-lg border p-3">
                    <div class="text-xs text-gray-500">Baris Bermasalah / Error</div>
                    <div class="text-xl font-bold text-danger-600">{{ count($previewResult['errors']) }}</div>
                </div>
            </div>

            @if (! empty($previewResult['errors']))
                <div class="mb-4 rounded-lg border border-danger-300 bg-danger-50 p-4 text-sm text-danger-800">
                    <div class="font-semibold mb-2">Daftar Error (perbaiki file Excel sebelum konfirmasi import):</div>
                    <ul class="list-disc pl-5 space-y-1 max-h-60 overflow-y-auto">
                        @foreach ($previewResult['errors'] as $err)
                            <li>Baris {{ $err['row'] }}: {{ $err['message'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="mb-4">
                    <x-filament::button color="success" wire:click="confirmImport" wire:loading.attr="disabled">
                        Konfirmasi & Simpan ke Database
                    </x-filament::button>
                </div>
            @endif

            @if (! empty($previewResult['valid_rows']))
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead>
                            <tr class="border-b">
                                <th class="py-2 px-2">Baris</th>
                                <th class="py-2 px-2">Barcode</th>
                                <th class="py-2 px-2">Deskripsi</th>
                                <th class="py-2 px-2">Kode Lokasi</th>
                                <th class="py-2 px-2">Jumlah</th>
                                <th class="py-2 px-2">Satuan</th>
                                <th class="py-2 px-2">Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (array_slice($previewResult['valid_rows'], 0, 20) as $r)
                                <tr class="border-b">
                                    <td class="py-1.5 px-2">{{ $r['source_row'] }}</td>
                                    <td class="py-1.5 px-2">{{ $r['barcode'] ?? '-' }}</td>
                                    <td class="py-1.5 px-2">{{ $r['description'] }}</td>
                                    <td class="py-1.5 px-2">{{ $r['location_code'] ?? '-' }}</td>
                                    <td class="py-1.5 px-2">{{ $r['quantity'] ?? '-' }}</td>
                                    <td class="py-1.5 px-2">{{ $r['unit'] ?? '-' }}</td>
                                    <td class="py-1.5 px-2">{{ $r['verification_status'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if (count($previewResult['valid_rows']) > 20)
                        <p class="text-xs text-gray-500 mt-2">Menampilkan 20 baris pertama dari {{ count($previewResult['valid_rows']) }} baris valid.</p>
                    @endif
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
