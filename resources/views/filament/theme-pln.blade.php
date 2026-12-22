<style id="pln-theme-override">
    /* Background multi-tone: Sky PLN + Cyan/Teal + Amber + Grid tipis */
    body.fi-body,
    .fi-layout,
    .fi-main-ctn {
        background-color: #f1f7fb !important;
        background-image:
            radial-gradient(at 8% 12%, rgba(2, 132, 199, 0.22) 0px, transparent 44%),
            radial-gradient(at 92% 16%, rgba(13, 148, 136, 0.16) 0px, transparent 42%),
            radial-gradient(at 78% 88%, rgba(245, 158, 11, 0.22) 0px, transparent 45%),
            radial-gradient(at 18% 86%, rgba(56, 189, 248, 0.18) 0px, transparent 40%),
            linear-gradient(to right, rgba(3, 105, 161, 0.06) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(13, 148, 136, 0.055) 1px, transparent 1px) !important;
        background-size: 100% 100%, 100% 100%, 100% 100%, 100% 100%, 38px 38px, 38px 38px !important;
    }

    /* Ruang aman di bawah konten utama agar tidak tertutup footer */
    .fi-main {
        padding-bottom: 84px !important;
    }

    /* Garis aksen PLN Nusantara Power di paling atas viewport */
    body.fi-body::before,
    .fi-layout::before {
        content: "";
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        z-index: 9999;
        background: linear-gradient(90deg, #0369a1 0%, #0d9488 48%, #facc15 100%);
        pointer-events: none;
    }

    /* Sidebar biru laut korporat senada halaman login */
    aside.fi-sidebar,
    .fi-sidebar {
        background:
            radial-gradient(circle at 18% 6%, rgba(56, 189, 248, 0.28), transparent 46%),
            radial-gradient(circle at 88% 92%, rgba(250, 204, 21, 0.14), transparent 38%),
            linear-gradient(180deg, #0c4a6e 0%, #0369a1 52%, #075985 100%) !important;
        border-right: 1px solid rgba(186, 230, 253, 0.28) !important;
        box-shadow: 8px 0 28px rgba(12, 74, 110, 0.22) !important;
        backdrop-filter: blur(12px);
    }

    .fi-sidebar-header {
        background: rgba(255, 255, 255, 0.96) !important;
        border-bottom: 1px solid rgba(2, 132, 199, 0.18) !important;
    }

    .fi-sidebar-group-label,
    .fi-sidebar-group-collapse-button {
        color: #bae6fd !important;
        font-weight: 800 !important;
        letter-spacing: 0.04em;
    }

    .fi-sidebar-item-button {
        border-radius: 10px !important;
        transition: background 0.18s ease, transform 0.18s ease !important;
    }

    .fi-sidebar-item-button:hover {
        background: rgba(255, 255, 255, 0.14) !important;
    }

    .fi-sidebar-item-label {
        color: #f0f9ff !important;
        font-weight: 500;
    }

    .fi-sidebar-item-icon {
        color: #7dd3fc !important;
    }

    .fi-sidebar-item-active > a,
    .fi-sidebar-item-active > button {
        background: linear-gradient(90deg, rgba(255, 255, 255, 0.24) 0%, rgba(14, 165, 233, 0.35) 100%) !important;
        border-left: 4px solid #facc15 !important;
        border-radius: 10px !important;
        box-shadow: 0 6px 18px rgba(2, 132, 199, 0.28) !important;
    }

    .fi-sidebar-item-active > a .fi-sidebar-item-label,
    .fi-sidebar-item-active > a .fi-sidebar-item-icon,
    .fi-sidebar-item-active > button .fi-sidebar-item-label,
    .fi-sidebar-item-active > button .fi-sidebar-item-icon {
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    header.fi-topbar > nav,
    .fi-topbar > nav {
        background: rgba(255, 255, 255, 0.94) !important;
        border-bottom: 1px solid rgba(2, 132, 199, 0.18) !important;
        backdrop-filter: blur(10px);
    }

    section.fi-section,
    .fi-section,
    .fi-wi-stats-overview-stat,
    .fi-ta-ctn,
    .fi-ta-content {
        background: rgba(255, 255, 255, 0.96) !important;
        border: 1px solid rgba(2, 132, 199, 0.16) !important;
        border-top: 3px solid #0284c7 !important;
        box-shadow: 0 12px 28px rgba(3, 105, 161, 0.08) !important;
        border-radius: 16px !important;
        transition: transform 0.2s ease, box-shadow 0.2s ease !important;
    }

    .fi-wi-stats-overview-stat:hover {
        transform: translateY(-2px);
        box-shadow: 0 16px 32px rgba(3, 105, 161, 0.12) !important;
    }

    .fi-wi-stats-overview > div > div:nth-child(2) .fi-wi-stats-overview-stat {
        border-top-color: #0d9488 !important;
    }

    .fi-wi-stats-overview > div > div:last-child .fi-wi-stats-overview-stat {
        border-top-color: #eab308 !important;
    }

    .fi-wi-chart .fi-section-content,
    .fi-wi-chart .fi-section-content > div {
        height: 100%;
    }

    .fi-ta-header-cell {
        background: #e0f2fe !important;
        color: #0c4a6e !important;
    }

    .fi-ta-row:hover {
        background: rgba(224, 242, 254, 0.5) !important;
    }

    .fi-btn-primary {
        background: linear-gradient(90deg, #0369a1, #0284c7) !important;
        box-shadow: 0 8px 18px rgba(2, 132, 199, 0.24) !important;
    }

    /* Footer korporat selalu muncul di area panel (mengikuti lebar sidebar di desktop) */
    .pln-panel-footer {
        position: fixed;
        bottom: 0;
        right: 0;
        left: 0;
        z-index: 40;
        padding: 10px 24px;
        background: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(10px);
        border-top: 1px solid rgba(2, 132, 199, 0.18);
        box-shadow: 0 -6px 20px rgba(3, 105, 161, 0.06);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: 12px;
        color: #475569;
    }

    @media (min-width: 1024px) {
        .pln-panel-footer {
            left: var(--sidebar-width, 20rem);
        }
    }

    .pln-panel-footer strong {
        color: #0c4a6e;
    }

    .pln-panel-footer__tag {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 2px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        color: #92400e;
        background: #fef3c7;
        border: 1px solid #fde68a;
    }

    main.fi-main,
    .fi-main-ctn {
        animation: plnPageFade 0.34s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    @keyframes plnPageFade {
        from {
            opacity: 0;
            transform: translateY(8px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .fi-wi-stats-overview-stat,
        .fi-sidebar-item-button,
        main.fi-main,
        .fi-main-ctn {
            animation: none !important;
            transition: none !important;
        }
    }
</style>
