@if (auth()->check() && ! request()->routeIs('filament.*.auth.login'))
    <footer class="pln-panel-footer">
        <div>
            <strong>EC-ASSET</strong> · PLN Nusantara Power — UPDK Bakaru
            <span style="margin: 0 6px; color: #94a3b8;">|</span>
            <span>Sistem Inventarisasi &amp; Stock Opname Aset</span>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <span class="pln-panel-footer__tag">Periode 2020–2026</span>
            <span>&copy; {{ date('Y') }}</span>
        </div>
    </footer>
@endif
