<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\LowStockWidget;
use App\Filament\Widgets\OperationsOverviewWidget;
use App\Filament\Widgets\PaymentSplitWidget;
use App\Filament\Widgets\SetAdoptionWidget;
use App\Http\Controllers\Admin\MediaCaptureController;
use App\Http\Middleware\SetLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->profile()
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => view('filament.components.locale-switcher'),
            )
            ->brandName(config('naqsha.brand.name_ar'))
            ->brandLogo(asset('images/brand/logo_h_black.svg'))
            ->darkModeBrandLogo(asset('images/brand/logo_h_white.svg'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('favicon.ico'))
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<link rel="icon" type="image/svg+xml" href="'.e(asset('images/brand/favicon.svg')).'">'
                    .'<link rel="apple-touch-icon" href="'.e(asset('images/apple-touch-icon.png')).'">',
            )
            // Cairo carries Arabic well and still looks right for the Latin fallback.
            ->font('Cairo')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                OperationsOverviewWidget::class,
                LowStockWidget::class,
                SetAdoptionWidget::class,
                PaymentSplitWidget::class,
            ])
            // Registered inside the panel so they inherit its session and auth handling.
            ->authenticatedRoutes(function (): void {
                Route::post('products/{product}/media/capture/frame', [MediaCaptureController::class, 'chunk'])
                    ->name('media.capture.frame');

                Route::post('products/{product}/media/capture/finalize', [MediaCaptureController::class, 'finalize'])
                    ->name('media.capture.finalize');

                Route::get('products/{product}/turntable-guide', [MediaCaptureController::class, 'guide'])
                    ->name('media.turntable-guide');
            })
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                SetLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
