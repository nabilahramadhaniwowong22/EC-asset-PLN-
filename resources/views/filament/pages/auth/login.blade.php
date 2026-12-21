<div class="pln-login-root">
    <style>
        .pln-login-root {
            position: fixed;
            inset: 0;
            z-index: 50;
            overflow-y: auto;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background:
                radial-gradient(circle at 12% 15%, rgba(0, 158, 227, 0.16), transparent 46%),
                radial-gradient(circle at 90% 85%, rgba(250, 204, 21, 0.18), transparent 44%),
                linear-gradient(155deg, #f0f9ff 0%, #e0f2fe 52%, #f8fafc 100%);
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #0f172a;
        }

        .pln-grid-overlay {
            position: fixed;
            inset: 0;
            pointer-events: none;
            background-image:
                linear-gradient(to right, rgba(2, 132, 199, 0.06) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(2, 132, 199, 0.06) 1px, transparent 1px);
            background-size: 42px 42px;
            mask-image: radial-gradient(circle at center, #000 50%, transparent 95%);
        }

        .pln-glow {
            position: fixed;
            border-radius: 9999px;
            filter: blur(90px);
            pointer-events: none;
            opacity: 0.55;
            animation: plnDrift 12s ease-in-out infinite alternate;
        }

        .pln-glow--sky {
            width: 360px;
            height: 360px;
            top: -110px;
            left: -90px;
            background: #7dd3fc;
        }

        .pln-glow--amber {
            width: 300px;
            height: 300px;
            bottom: -110px;
            right: -70px;
            background: #fde047;
            animation-delay: -5s;
        }

        .pln-shell {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 980px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            border-radius: 22px;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid rgba(2, 132, 199, 0.16);
            box-shadow: 0 24px 60px rgba(3, 105, 161, 0.14);
            animation: plnEnter 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        .pln-brand-panel {
            position: relative;
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: linear-gradient(160deg, #0369a1 0%, #0284c7 58%, #0ea5e9 100%);
            color: #ffffff;
        }

        .pln-brand-panel::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #facc15, #fef08a, #38bdf8);
        }

        .pln-logo-pill {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 10px 15px;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.14);
            width: fit-content;
        }

        .pln-logo-pill img {
            height: 32px;
            width: auto;
            object-fit: contain;
            display: block;
        }

        .pln-logo-text strong {
            display: block;
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.02em;
        }

        .pln-logo-text span {
            display: block;
            font-size: 11px;
            font-weight: 700;
            color: #0284c7;
        }

        .pln-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 24px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 600;
            color: #fef9c3;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(254, 240, 138, 0.45);
            width: fit-content;
        }

        .pln-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #facc15;
            box-shadow: 0 0 10px rgba(250, 204, 21, 0.9);
            animation: plnPulse 2.2s ease-in-out infinite;
        }

        .pln-hero-title {
            margin: 16px 0 10px;
            font-size: 30px;
            line-height: 1.2;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #ffffff;
        }

        .pln-hero-desc {
            margin: 0;
            font-size: 13.5px;
            line-height: 1.65;
            color: rgba(240, 249, 255, 0.92);
        }

        .pln-features {
            margin-top: 28px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .pln-feature-card {
            padding: 12px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.13);
            border: 1px solid rgba(255, 255, 255, 0.22);
            transition: transform 0.22s ease, background 0.22s ease;
        }

        .pln-feature-card:hover {
            transform: translateY(-2px);
            background: rgba(255, 255, 255, 0.19);
        }

        .pln-feature-card strong {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #fef08a;
        }

        .pln-feature-card span {
            display: block;
            margin-top: 3px;
            font-size: 11px;
            color: rgba(240, 249, 255, 0.88);
        }

        .pln-form-panel {
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
        }

        .pln-form-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.015em;
        }

        .pln-form-header p {
            margin: 6px 0 22px;
            font-size: 13px;
            color: #64748b;
        }

        .pln-form-panel label {
            color: #334155 !important;
            font-size: 13px !important;
            font-weight: 600 !important;
        }

        .pln-form-panel .fi-input-wrp {
            background-color: #f8fafc !important;
            border-radius: 10px !important;
            box-shadow: 0 0 0 1px #cbd5e1 !important;
        }

        .pln-form-panel .fi-input-wrp:focus-within {
            box-shadow: 0 0 0 2px #0284c7 !important;
        }

        .pln-form-panel button[type="submit"] {
            width: 100%;
            border-radius: 10px !important;
            background: linear-gradient(90deg, #0369a1, #0284c7) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            box-shadow: 0 8px 18px rgba(2, 132, 199, 0.25) !important;
        }

        .pln-footer {
            margin-top: 22px;
            padding-top: 14px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 11.5px;
            color: #64748b;
        }

        .pln-footer .pln-secure {
            color: #0284c7;
            font-weight: 700;
        }

        @keyframes plnEnter {
            from {
                opacity: 0;
                transform: translateY(16px) scale(0.988);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes plnDrift {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(28px, 20px) scale(1.08); }
        }

        @keyframes plnPulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.7; }
        }

        @media (max-width: 900px) {
            .pln-shell {
                grid-template-columns: 1fr;
                max-width: 460px;
            }
            .pln-brand-panel {
                display: none;
            }
            .pln-form-panel {
                padding: 32px 24px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .pln-shell, .pln-glow, .pln-dot {
                animation: none !important;
            }
        }
    </style>

    <div class="pln-grid-overlay"></div>
    <div class="pln-glow pln-glow--sky"></div>
    <div class="pln-glow pln-glow--amber"></div>

    <div class="pln-shell">
        <div class="pln-brand-panel">
            <div>
                <div class="pln-logo-pill">
                    <img src="{{ asset('images/pln-nusantara-power.png') }}" alt="PLN Nusantara Power">
                    <div class="pln-logo-text">
                        <strong>EC-ASSET</strong>
                        <span>UPDK BAKARU</span>
                    </div>
                </div>

                <div class="pln-badge">
                    <span class="pln-dot"></span>
                    Sistem Inventarisasi &amp; Stock Opname
                </div>

                <h1 class="pln-hero-title">
                    Kelola aset fisik lebih presisi &amp; terukur.
                </h1>

                <p class="pln-hero-desc">
                    Rekonsiliasi data 2020–2026, validasi berjenjang Admin &amp; Petugas Aset, bukti foto lapangan, cetak label barcode, serta ekspor XLSX &amp; PDF dalam satu portal.
                </p>
            </div>

            <div class="pln-features">
                <div class="pln-feature-card">
                    <strong>Audit Trail</strong>
                    <span>Log aktivitas aman</span>
                </div>
                <div class="pln-feature-card">
                    <strong>Label &amp; Foto</strong>
                    <span>Bukti fisik unit</span>
                </div>
                <div class="pln-feature-card">
                    <strong>Rekonsiliasi</strong>
                    <span>XLSX &amp; PDF siap</span>
                </div>
            </div>
        </div>

        <div class="pln-form-panel">
            <div class="pln-form-header">
                <h2>Masuk ke Panel</h2>
                <p>Gunakan akun resmi Petugas Aset atau Administrator PLN UPDK Bakaru.</p>
            </div>

            <x-filament-panels::form wire:submit="authenticate" class="space-y-4">
                {{ $this->form }}

                <x-filament-panels::form.actions
                    :actions="$this->getCachedFormActions()"
                    :full-width="$this->hasFullWidthFormActions()"
                />
            </x-filament-panels::form>

            <div class="pln-footer">
                <span>PLN Nusantara Power · UPDK Bakaru</span>
                <span class="pln-secure">Akses Terproteksi</span>
            </div>
        </div>
    </div>
</div>
