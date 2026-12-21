<x-filament-panels::page>
    <div
        class="space-y-6"
        x-data
        @barcode-scanned.window="
            if ($event.detail?.targetId === 'scanner-barang-tambahan') {
                $wire.set('data.barcode', $event.detail.barcode);
            }
        "
    >
        <div class="rounded-xl border border-sky-200 dark:border-sky-800 bg-sky-50/70 dark:bg-sky-950/40 px-4 py-3 text-sm text-sky-900 dark:text-sky-100">
            <strong>Alur Input Barang Tambahan:</strong> Scan barcode via kamera (bila tersedia) atau isi manual, lengkapi lokasi, kondisi, foto, lalu simpan. Entri petugas akan masuk berstatus <code>pending</code> hingga disahkan Admin.
        </div>

        <x-barcode-camera-scanner
            target-id="scanner-barang-tambahan"
            label="Scan Barcode Barang Tambahan"
        />

        <form wire:submit="save" class="space-y-6">
            {{ $this->form }}

            <div class="flex items-center gap-3">
                <x-filament::button type="submit" icon="heroicon-o-check">
                    Simpan Barang Tambahan
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
