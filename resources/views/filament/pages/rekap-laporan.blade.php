<x-filament-panels::page>
    <div class="space-y-6">
        {{ $this->form }}

        @php($stats = $this->summaryStats)
        @php($dataset = $this->reportDataset)

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-filament::section class="border-t-4 border-sky-600">
                <div class="text-xs text-gray-500 dark:text-gray-400">Total Snapshot Record</div>
                <div class="text-2xl font-bold mt-1 text-sky-900 dark:text-sky-200">{{ number_format($stats['total_records']) }}</div>
            </x-filament::section>

            <x-filament::section class="border-t-4 border-cyan-500">
                <div class="text-xs text-gray-500 dark:text-gray-400">Total Kuantitas</div>
                <div class="text-2xl font-bold mt-1 text-gray-900 dark:text-white">{{ number_format($stats['total_qty'], 2) }}</div>
            </x-filament::section>

            <x-filament::section class="border-t-4 border-amber-400">
                <div class="text-xs text-gray-500 dark:text-gray-400">Total Nilai Perolehan</div>
                <div class="text-2xl font-bold mt-1 text-gray-900 dark:text-white">Rp {{ number_format($stats['total_price'], 0, ',', '.') }}</div>
            </x-filament::section>

            <x-filament::section class="border-t-4 border-emerald-500">
                <div class="text-xs text-gray-500 dark:text-gray-400">Opname Disetujui & Verifikasi</div>
                <div class="text-sm font-semibold mt-1 text-gray-900 dark:text-white">
                    Opname OK: {{ $stats['opname_approved'] }} | Verified: {{ $stats['verified_count'] }}
                </div>
            </x-filament::section>
        </div>

        <x-filament::section heading="Pratinjau & Ekspor Laporan ({{ count($dataset['rows']) }} baris)">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Pending: <strong>{{ $stats['pending_assets'] }}</strong> |
                    Diarsipkan: <strong>{{ $stats['archived_assets'] }}</strong> |
                    Date Missing: <strong>{{ $stats['date_missing_count'] }}</strong> |
                    Unverified: <strong>{{ $stats['unverified_count'] }}</strong>
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::button wire:click="exportReportXlsx" icon="heroicon-o-arrow-down-tray">
                        Export {{ $dataset['filename'] }}
                    </x-filament::button>

                    <x-filament::button
                        tag="a"
                        :href="route('admin.reports.export-pdf', array_filter([
                            'report_type' => $this->filterData['report_type'] ?? 'reconciliation',
                            'period_id' => $this->filterData['period_id'] ?? null,
                            'verification_status' => $this->filterData['verification_status'] ?? null,
                        ], fn ($v) => filled($v)))"
                        target="_blank"
                        color="info"
                        icon="heroicon-o-document-arrow-down"
                    >
                        Export PDF
                    </x-filament::button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="border-b border-sky-200 dark:border-sky-800 bg-sky-50/70 dark:bg-sky-950/40 text-sky-950 dark:text-sky-100">
                            @foreach ($dataset['headers'] as $colHeader)
                                <th class="py-2 px-2 whitespace-nowrap font-semibold">{{ $colHeader }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (array_slice($dataset['rows'], 0, 50) as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800 hover:bg-sky-50/40 dark:hover:bg-sky-900/20">
                                @foreach ($row as $cell)
                                    <td class="py-1.5 px-2 whitespace-nowrap">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($dataset['headers']) }}" class="py-4 px-2 text-center text-gray-500">
                                    Belum ada data untuk filter laporan yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if (count($dataset['rows']) > 50)
                    <p class="text-xs text-gray-500 mt-2">
                        Menampilkan 50 baris pertama di layar dari {{ count($dataset['rows']) }} baris; klik Export XLSX untuk mengunduh seluruh data.
                    </p>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
