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
                radial-gradient(circle at 14% 16%, rgba(3, 105, 161, 0.14), transparent 46%),
                radial-gradient(circle at 86% 84%, rgba(202, 138, 4, 0.12), transparent 45%),
                linear-gradient(160deg, #e6f3fc 0%, #f8fafc 55%, #eef6fb 100%);
            isolation: isolate;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #0f172a;
        }

        .pln-grid-overlay {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background-image:
                linear-gradient(to right, rgba(12, 74, 110, 0.055) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(12, 74, 110, 0.055) 1px, transparent 1px);
            background-size: 46px 46px;
            mask-image: radial-gradient(circle at center, #000 45%, transparent 94%);
        }

        /* 2 karakter di sisi kiri & kanan (tidak mendorong/mengepengkan kartu) */
        .pln-side-crew {
            position: fixed;
            bottom: 18px;
            z-index: 2;
            width: 170px;
            height: auto;
            pointer-events: none;
            filter: drop-shadow(0 12px 24px rgba(12, 74, 110, 0.15));
        }

        .pln-side-crew--left {
            left: max(12px, calc(50% - 675px));
        }

        .pln-side-crew--right {
            right: max(12px, calc(50% - 675px));
        }

        .pln-shell {
            position: relative;
            z-index: 3;
            width: 100%;
            max-width: 980px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            border-radius: 20px;
            overflow: hidden;
            background: #ffffff;
            border: 1px solid rgba(12, 74, 110, 0.16);
            box-shadow: 0 24px 60px rgba(12, 74, 110, 0.18);
            animation: plnEnter 0.45s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        /* Panel biru laut solid */
        .pln-brand-panel {
            position: relative;
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: linear-gradient(165deg, #0c4a6e 0%, #0369a1 58%, #075985 100%);
            color: #ffffff;
            overflow: hidden;
        }

        .pln-brand-panel::before {
            content: "";
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 32px 32px;
            pointer-events: none;
        }

        .pln-brand-panel::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #eab308, #facc15 45%, #38bdf8 100%);
        }

        .pln-brand-panel > * {
            position: relative;
            z-index: 1;
        }

        .pln-logo-pill {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            padding: 10px 15px;
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.16);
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
            color: #0369a1;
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
            color: #e0f2fe;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(186, 230, 253, 0.28);
            width: fit-content;
        }

        .pln-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: #facc15;
            animation: plnPulse 2.6s ease-in-out infinite;
        }

        .pln-hero-title {
            margin: 16px 0 10px;
            font-size: 29px;
            line-height: 1.22;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #ffffff;
        }

        .pln-hero-desc {
            margin: 0;
            font-size: 13.5px;
            line-height: 1.65;
            color: rgba(224, 242, 254, 0.9);
        }

        .pln-features {
            margin-top: 28px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
        }

        .pln-feature-card {
            padding: 12px;
            border-radius: 10px;
            background: rgba(15, 23, 42, 0.24);
            border: 1px solid rgba(186, 230, 253, 0.22);
            transition: border-color 0.2s ease, background 0.2s ease;
        }

        .pln-feature-card:hover {
            border-color: rgba(250, 204, 21, 0.55);
            background: rgba(15, 23, 42, 0.34);
        }

        .pln-feature-card strong {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #fde047;
        }

        .pln-feature-card span {
            display: block;
            margin-top: 3px;
            font-size: 11px;
            color: rgba(224, 242, 254, 0.85);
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
            box-shadow: 0 0 0 2px #0369a1 !important;
        }

        .pln-form-panel button[type="submit"] {
            width: 100%;
            border-radius: 10px !important;
            background: linear-gradient(90deg, #0c4a6e, #0369a1) !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            box-shadow: 0 8px 18px rgba(12, 74, 110, 0.22) !important;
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
            color: #0369a1;
            font-weight: 700;
        }

        /* Animasi karakter kiri & kanan */
        .pln-eng-left { animation: plnLeftBob 4.0s ease-in-out infinite; }
        .pln-head-left { transform-box: fill-box; transform-origin: center bottom; animation: plnHeadTilt 4.0s ease-in-out infinite; }
        .pln-scroll-roll { transform-box: fill-box; transform-origin: center; animation: plnScrollFlip 3.0s ease-in-out infinite; }

        .pln-eng-right { animation: plnRightBob 3.8s ease-in-out infinite; }
        .pln-arm-point { transform-box: fill-box; transform-origin: 118px 98px; animation: plnPointArc 2.8s ease-in-out infinite; }
        .pln-point-ping { transform-box: fill-box; transform-origin: center; animation: plnPingRing 2.1s ease-out infinite; }

        @keyframes plnEnter {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes plnLeftBob { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-6px); } }
        @keyframes plnHeadTilt { 0%, 100% { transform: rotate(0deg); } 50% { transform: rotate(-3.5deg); } }
        @keyframes plnScrollFlip { 0%, 100% { transform: rotate(-16deg); } 50% { transform: rotate(-6deg); } }
        @keyframes plnRightBob { 0%, 100% { transform: translateY(0px); } 50% { transform: translateY(-6px); } }
        @keyframes plnPointArc { 0%, 100% { transform: rotate(0deg); } 50% { transform: rotate(-9deg); } }
        @keyframes plnPingRing { 0% { transform: scale(0.5); opacity: 0.95; } 100% { transform: scale(2.4); opacity: 0; } }
        @keyframes plnPulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.45; } }

        @media (max-width: 1320px) {
            .pln-side-crew { display: none; }
        }

        @media (max-width: 900px) {
            .pln-shell { grid-template-columns: 1fr; max-width: 460px; }
            .pln-brand-panel { display: none; }
            .pln-form-panel { padding: 32px 24px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .pln-shell, .pln-eng-left, .pln-head-left, .pln-scroll-roll, .pln-eng-right, .pln-arm-point, .pln-point-ping, .pln-dot {
                animation: none !important;
            }
        }
    </style>

    <div class="pln-grid-overlay" aria-hidden="true"></div>

    {{-- Karakter Kiri: cek gulungan blueprint --}}
    <svg class="pln-side-crew pln-side-crew--left" viewBox="0 0 210 245" fill="none" aria-hidden="true">
        <g class="pln-eng-left">
            <ellipse cx="105" cy="228" rx="46" ry="6" fill="rgba(15, 23, 42, 0.14)"/>
            <path d="M82 152 L78 214 H96 L98 152 Z" fill="#1e293b"/>
            <path d="M110 152 L113 214 H131 L128 152 Z" fill="#0f172a"/>
            <path d="M73 214 H98 C101 214 102 224 97 226 H72 Z" fill="#0f172a"/>
            <path d="M111 214 H136 C139 214 140 224 135 226 H110 Z" fill="#1e293b"/>
            <path d="M66 92 C66 82 144 82 144 92 L150 156 H60 Z" fill="#1e3a8a"/>
            <path d="M76 86 H134 L140 156 H70 Z" fill="#0284c7"/>
            <path d="M70 124 H140" stroke="#e2e8f0" stroke-width="5"/>
            <rect x="80" y="102" width="14" height="10" rx="2" fill="#facc15" opacity="0.9"/>
            <rect x="64" y="84" width="10" height="20" rx="3" fill="#0f172a"/>
            <line x1="69" y1="74" x2="69" y2="84" stroke="#0f172a" stroke-width="2.5"/>
            <g class="pln-head-left">
                <rect x="97" y="72" width="16" height="14" rx="5" fill="#e5b48c"/>
                <path d="M83 58 C83 44 127 44 127 58 C127 72 118 78 105 78 C92 78 83 72 83 58 Z" fill="#f1c29b"/>
                <path d="M85 55 C89 47 104 47 116 53 C110 57 96 59 85 55 Z" fill="#1e293b"/>
                <rect x="90" y="57" width="12" height="7" rx="2" stroke="#0f172a" stroke-width="1.6"/>
                <rect x="110" y="57" width="12" height="7" rx="2" stroke="#0f172a" stroke-width="1.6"/>
                <line x1="102" y1="60" x2="110" y2="60" stroke="#0f172a" stroke-width="1.6"/>
                <path d="M99 70 Q105 73 111 70" stroke="#7c2d12" stroke-width="1.8" stroke-linecap="round"/>
                <path d="M78 50 C78 29 132 29 132 50 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2"/>
                <path d="M73 50 H137" stroke="#e2e8f0" stroke-width="4" stroke-linecap="round"/>
                <rect x="99" y="34" width="12" height="8" rx="2" fill="#facc15"/>
            </g>
            <path d="M134 96 L158 124 L136 138" stroke="#0284c7" stroke-width="15" stroke-linecap="round" stroke-linejoin="round"/>
            <g class="pln-scroll-roll">
                <rect x="34" y="114" width="76" height="20" rx="10" fill="#ffffff" stroke="#0369a1" stroke-width="2.5"/>
                <ellipse cx="110" cy="124" rx="5" ry="10" fill="#e0f2fe" stroke="#0369a1" stroke-width="2"/>
                <path d="M48 124 H96" stroke="#38bdf8" stroke-width="2" stroke-dasharray="6 4"/>
            </g>
        </g>
    </svg>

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

    {{-- Karakter Kanan: menunjuk koordinat + ping --}}
    <svg class="pln-side-crew pln-side-crew--right" viewBox="0 0 215 245" fill="none" aria-hidden="true">
        <g class="pln-eng-right">
            <ellipse cx="98" cy="228" rx="46" ry="6" fill="rgba(15, 23, 42, 0.14)"/>
            <path d="M75 152 L71 214 H89 L91 152 Z" fill="#1e293b"/>
            <path d="M103 152 L106 214 H124 L121 152 Z" fill="#0f172a"/>
            <path d="M66 214 H91 C94 214 95 224 90 226 H65 Z" fill="#0f172a"/>
            <path d="M104 214 H129 C132 214 133 224 128 226 H103 Z" fill="#1e293b"/>
            <path d="M59 92 C59 82 137 82 137 92 L143 156 H53 Z" fill="#1e3a8a"/>
            <path d="M69 86 H127 L133 156 H63 Z" fill="#0284c7"/>
            <path d="M63 124 H133" stroke="#e2e8f0" stroke-width="5"/>
            <rect x="90" y="72" width="16" height="14" rx="5" fill="#e5b48c"/>
            <path d="M76 58 C76 44 120 44 120 58 C120 72 111 78 98 78 C85 78 76 72 76 58 Z" fill="#f1c29b"/>
            <path d="M78 55 C85 48 105 48 117 55 C109 61 89 62 78 55 Z" fill="#451a03"/>
            <path d="M92 70 Q98 73 104 70" stroke="#7c2d12" stroke-width="1.8" stroke-linecap="round"/>
            <path d="M71 50 C71 29 125 29 125 50 Z" fill="#f8fafc" stroke="#cbd5e1" stroke-width="2"/>
            <path d="M66 50 H130" stroke="#e2e8f0" stroke-width="4" stroke-linecap="round"/>
            <rect x="92" y="34" width="12" height="8" rx="2" fill="#facc15"/>
            <rect x="39" y="114" width="28" height="38" rx="4" fill="#ffffff" stroke="#0369a1" stroke-width="2.5"/>
            <line x1="46" y1="124" x2="60" y2="124" stroke="#0284c7" stroke-width="2"/>
            <line x1="46" y1="132" x2="58" y2="132" stroke="#94a3b8" stroke-width="2"/>
            <g class="pln-arm-point">
                <path d="M127 98 L172 74" stroke="#0284c7" stroke-width="14" stroke-linecap="round"/>
                <circle cx="176" cy="72" r="7" fill="#f1c29b"/>
                <path d="M181 69 L195 63" stroke="#f1c29b" stroke-width="5.5" stroke-linecap="round"/>
                <circle cx="199" cy="61" r="4.5" fill="#facc15"/>
                <circle class="pln-point-ping" cx="199" cy="61" r="12" stroke="#eab308" stroke-width="2"/>
            </g>
        </g>
    </svg>
</div>
