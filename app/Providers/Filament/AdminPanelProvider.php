<?php

namespace App\Providers\Filament;

use App\Filament\Auth\NationalIdLogin;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\SystemOverviewReport;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Css;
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
            ->id('admin')
            ->path('admin')
            ->spa()
            ->login(NationalIdLogin::class)
            ->font(
                'Estedad',
                url: asset('css/estedad.css'),
                provider: LocalFontProvider::class,
                preload: [
                    asset('fonts/estedad/estedad-arabic-400.woff2'),
                    asset('fonts/estedad/estedad-arabic-800.woff2'),
                ],
            )
            ->assets([
                Css::make('persian-ui', public_path('css/persian-ui.css'))
                    ->relativePublicPath('css/persian-ui.css'),
            ])
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString(
                    '<link rel="stylesheet" href="'.asset('css/glass-ui.css').'?v='.filemtime(public_path('css/glass-ui.css')).'" data-navigate-track>',
                ),
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): HtmlString => new HtmlString(
                    '<script src="'.asset('js/glass-ui.js').'?v='.filemtime(public_path('js/glass-ui.js')).'" data-navigate-once defer></script>',
                ),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_LOGO_AFTER,
                fn (): HtmlString => new HtmlString(
                    '<div class="fi-sidebar-brand-caption"><span>سامانه امور رفاهی، اداری و دانشجویی</span><span>دانشکده مهارت نیشابور</span></div>',
                ),
            )
            ->brandName('آراد')
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationItems([
                NavigationItem::make("\u{062E}\u{0648}\u{0627}\u{0628}\u{06AF}\u{0627}\u{0647} \u{0648} \u{0645}\u{06CC}\u{0647}\u{0645}\u{0627}\u{0646}\u{06CC}")
                    ->group("\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}")
                    ->icon('heroicon-o-building-office')
                    ->sort(1),
                NavigationItem::make("\u{0648}\u{0631}\u{0632}\u{0634} \u{0648} \u{0631}\u{0632}\u{0631}\u{0648}")
                    ->group("\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}")
                    ->icon('heroicon-o-trophy')
                    ->sort(2),
                NavigationItem::make("\u{067E}\u{0634}\u{062A}\u{06CC}\u{0628}\u{0627}\u{0646}\u{06CC}")
                    ->group("\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}")
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->sort(3),
                NavigationItem::make("\u{0645}\u{062F}\u{06CC}\u{0631}\u{06CC}\u{062A} \u{0633}\u{0627}\u{0645}\u{0627}\u{0646}\u{0647}")
                    ->group("\u{0645}\u{062F}\u{06CC}\u{0631}\u{06CC}\u{062A} \u{0633}\u{0627}\u{0645}\u{0627}\u{0646}\u{0647}")
                    ->icon('heroicon-o-cog-6-tooth')
                    ->sort(1),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                SystemOverviewReport::class,
                AccountWidget::class,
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
