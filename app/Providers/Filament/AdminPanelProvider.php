<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\AssetConditionChart;
use App\Filament\Widgets\AssetLocationChart;
use App\Filament\Widgets\AssetOverviewStats;
use App\Filament\Widgets\StockOpnameProgressChart;
use App\Filament\Widgets\VerificationProgressChart;
use App\Http\Middleware\EnsureUserIsActive;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('EC-ASSET · PLN Nusantara Power')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('images/pln-nusantara-power.png'))
            ->login(\App\Filament\Pages\Auth\Login::class)
            ->colors([
                'primary' => Color::Sky,
                'warning' => Color::Amber,
                'success' => Color::Emerald,
                'danger' => Color::Red,
                'info' => Color::Cyan,
            ])
            ->navigationGroups([
                NavigationGroup::make('Operasional'),
                NavigationGroup::make('Master Data'),
                NavigationGroup::make('Laporan & Monitoring'),
                NavigationGroup::make('Administrasi'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                AssetOverviewStats::class,
                StockOpnameProgressChart::class,
                AssetConditionChart::class,
                AssetLocationChart::class,
                VerificationProgressChart::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => view('filament.theme-pln')->render(),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('filament.footer-pln')->render(),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                EnsureUserIsActive::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                EnsureUserIsActive::class,
            ]);
    }
}
