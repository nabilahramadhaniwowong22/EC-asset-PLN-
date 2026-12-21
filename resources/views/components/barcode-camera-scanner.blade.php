<div
    x-data="barcodeScannerComponent(@js($targetId))"
    x-init="init()"
    class="rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 p-4 space-y-3"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <div class="text-sm font-semibold text-gray-900 dark:text-white">{{ $label }}</div>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Arahkan kamera ke label barcode aset atau gunakan scanner fisik/input manual.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button
                type="button"
                x-show="!scanning"
                @click="startCamera()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-sky-500 transition"
            >
                <span>Aktifkan Kamera</span>
            </button>

            <button
                type="button"
                x-show="scanning"
                @click="stopCamera()"
                class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-red-500 transition"
            >
                <span>Matikan Kamera</span>
            </button>
        </div>
    </div>

    <div x-show="errorMsg" class="rounded-lg bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700 px-3 py-2 text-xs text-amber-800 dark:text-amber-200" x-text="errorMsg"></div>

    <div x-show="scanning" class="space-y-2">
        <div class="relative overflow-hidden rounded-lg border border-sky-300 dark:border-sky-700 bg-black aspect-video max-h-64 w-full">
            <video x-ref="videoEl" class="h-full w-full object-cover" playsinline muted></video>
            <div x-ref="qrContainer" class="hidden h-full w-full"></div>
        </div>
        <p class="text-[11px] text-gray-500 dark:text-gray-400">
            Pastikan izin kamera diberikan di browser dan koneksi memakai HTTPS atau <code>localhost</code>/<code>127.0.0.1</code>.
        </p>
    </div>

    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-1">
        <input
            id="{{ $targetId }}"
            type="text"
            x-model="manualCode"
            @keydown.enter.prevent="applyCode(manualCode)"
            placeholder="Hasil scan / ketik barcode lalu tekan Enter..."
            class="flex-1 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500"
        />

        <button
            type="button"
            @click="applyCode(manualCode)"
            class="inline-flex items-center justify-center rounded-lg border border-sky-600 px-3 py-2 text-xs font-semibold text-sky-700 dark:text-sky-300 hover:bg-sky-50 dark:hover:bg-sky-950 transition"
        >
            Terapkan Kode
        </button>
    </div>
</div>

<script>
    function barcodeScannerComponent(targetId) {
        return {
            scanning: false,
            manualCode: '',
            errorMsg: '',
            stream: null,
            rafId: null,
            detector: null,

            init() {
                if ('BarcodeDetector' in window) {
                    try {
                        this.detector = new window.BarcodeDetector({
                            formats: ['code_128', 'code_39', 'ean_13', 'ean_8', 'upc_a', 'upc_e', 'qr_code', 'codabar', 'itf']
                        });
                    } catch (e) {
                        this.detector = null;
                    }
                }
            },

            async startCamera() {
                this.errorMsg = '';
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    this.errorMsg = 'Browser tidak mendukung akses kamera. Gunakan input barcode manual atau barcode scanner USB.';
                    return;
                }

                try {
                    this.stream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: 'environment' } },
                        audio: false
                    });
                    this.scanning = true;

                    this.$nextTick(() => {
                        const video = this.$refs.videoEl;
                        if (!video) return;
                        video.srcObject = this.stream;
                        video.play();

                        if (this.detector) {
                            this.scanWithNativeDetector(video);
                        } else {
                            this.errorMsg = 'BarcodeDetector native tidak tersedia di browser ini; silakan ketik atau gunakan barcode scanner USB.';
                        }
                    });
                } catch (err) {
                    this.errorMsg = 'Gagal mengakses kamera: ' + (err?.message || 'Izin ditolak atau perangkat kamera tidak ditemukan.');
                    this.scanning = false;
                }
            },

            async scanWithNativeDetector(video) {
                const tick = async () => {
                    if (!this.scanning) return;

                    if (video.readyState === video.HAVE_ENOUGH_DATA && this.detector) {
                        try {
                            const barcodes = await this.detector.detect(video);
                            if (barcodes && barcodes.length > 0) {
                                const code = (barcodes[0].rawValue || '').trim();
                                if (code) {
                                    this.applyCode(code);
                                    this.stopCamera();
                                    return;
                                }
                            }
                        } catch (e) {
                            // Abaikan error frame tunggal saat scanning
                        }
                    }

                    this.rafId = requestAnimationFrame(tick);
                };

                this.rafId = requestAnimationFrame(tick);
            },

            stopCamera() {
                this.scanning = false;
                if (this.rafId) {
                    cancelAnimationFrame(this.rafId);
                    this.rafId = null;
                }
                if (this.stream) {
                    this.stream.getTracks().forEach((t) => t.stop());
                    this.stream = null;
                }
            },

            applyCode(raw) {
                const code = (raw || '').toString().trim();
                if (!code) return;

                this.manualCode = code;
                const el = document.getElementById(targetId);
                if (el) {
                    el.value = code;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                }

                window.dispatchEvent(new CustomEvent('barcode-scanned', {
                    detail: { barcode: code, targetId }
                }));
            }
        };
    }
</script>
