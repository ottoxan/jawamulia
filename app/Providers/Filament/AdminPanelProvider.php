<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->spa(hasPrefetching: true)
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login(Login::class)
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (): HtmlString => new HtmlString(<<<'HTML'
                    <script>
                        (function () {
                            try {
                                if (sessionStorage.getItem('auth_transfer_entering') !== '1') {
                                    return;
                                }
                                sessionStorage.removeItem('auth_transfer_entering');

                                var veil = document.createElement('div');
                                veil.className = 'auth-arrival-veil';
                                veil.setAttribute('aria-hidden', 'true');
                                veil.innerHTML = ''
                                    + '<div class="auth-arrival-content">'
                                    + '  <div class="auth-transfer-check">'
                                    + '    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">'
                                    + '      <path d="M5 13l4 4L19 7" />'
                                    + '    </svg>'
                                    + '  </div>'
                                    + '  <div class="auth-transfer-title">Berhasil Masuk</div>'
                                    + '  <div class="auth-transfer-subtitle">Memuat dasbor...</div>'
                                    + '</div>';
                                document.body.appendChild(veil);

                                var revealDashboard = function () {
                                    window.setTimeout(function () {
                                        veil.classList.add('is-fading');
                                        window.setTimeout(function () {
                                            veil.remove();
                                        }, 620);
                                    }, 200);
                                };

                                if (document.readyState === 'complete') {
                                    revealDashboard();
                                } else {
                                    window.addEventListener('load', revealDashboard, { once: true });
                                    window.setTimeout(revealDashboard, 1200);
                                }
                            } catch (e) {}
                        })();
                    </script>
                HTML),
            )
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->font('Instrument Sans')
            ->colors([
                'primary' => Color::hex('#7f1d1d'),
                'gray' => Color::Stone,
            ])
            ->navigationGroups([
                'Master data',
                'Gudang',
                'Produksi',
                'Keuangan',
            ])
            ->maxContentWidth('full')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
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
