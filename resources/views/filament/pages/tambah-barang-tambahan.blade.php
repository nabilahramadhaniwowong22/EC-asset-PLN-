<x-filament-panels::page>
    <div class="pln-tambahan-wrap">
        <style>
            .pln-tambahan-wrap,
            .pln-tambahan-wrap .pln-tambahan-card,
            .pln-tambahan-wrap form {
                max-width: 100%;
                overflow-x: clip;
            }

            .pln-tambahan-wrap .pln-tambahan-card {
                background: #ffffff;
                border: 1px solid rgba(2, 132, 199, 0.18);
                border-top: 3px solid #0284c7;
                border-radius: 16px;
                padding: 18px 22px;
                box-shadow: 0 12px 28px rgba(3, 105, 161, 0.08);
            }

            .pln-tambahan-wrap .pln-tambahan-note {
                margin-bottom: 14px;
                padding: 10px 14px;
                border-radius: 12px;
                background: #f0f9ff;
                border: 1px solid #bae6fd;
                border-left: 4px solid #0284c7;
                font-size: 13px;
                color: #0c4a6e;
            }

            /* Rapatkan jarak antar-field & baris di dalam form Filament v3 */
            .pln-tambahan-wrap .fi-section-content-ctn,
            .pln-tambahan-wrap .fi-section-content,
            .pln-tambahan-wrap .fi-fo-component-ctn,
            .pln-tambahan-wrap .fi-fo-component-ctn > .grid,
            .pln-tambahan-wrap .fi-fo-grid {
                row-gap: 0.65rem !important;
                column-gap: 1rem !important;
                gap: 0.65rem 1rem !important;
            }

            .pln-tambahan-wrap .fi-fo-component-ctn,
            .pln-tambahan-wrap .fi-fo-grid,
            .pln-tambahan-wrap .fi-fo-field-wrp {
                min-width: 0 !important;
                max-width: 100% !important;
            }

            .pln-tambahan-wrap .fi-fo-component-ctn > .grid > div {
                align-self: start;
            }

            .pln-tambahan-wrap .fi-fo-field-wrp {
                gap: 0.25rem !important;
            }

            .pln-tambahan-wrap .fi-fo-field-wrp-helper-text {
                margin-top: 0 !important;
                font-size: 11px !important;
                line-height: 1.25 !important;
            }

            .pln-tambahan-wrap .pln-tambahan-actions {
                margin-top: 16px;
                padding-top: 14px;
                border-top: 1px solid #e2e8f0;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: flex-end;
                gap: 12px;
            }
        </style>

        <form wire:submit="save" class="space-y-4">
            <div class="pln-tambahan-card">
                <div class="pln-tambahan-note">
                    <strong>Input Barang Tambahan:</strong> Lengkapi identitas, lokasi, kondisi, serta bukti fisik aset sebelum disimpan.
                </div>

                {{ $this->form }}

                <div class="pln-tambahan-actions">
                    <x-filament::button type="submit" icon="heroicon-o-check-circle">
                        Simpan Barang Tambahan
                    </x-filament::button>
                </div>
            </div>
        </form>
    </div>
</x-filament-panels::page>
