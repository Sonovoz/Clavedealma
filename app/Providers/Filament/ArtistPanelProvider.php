<?php

namespace App\Providers\Filament;

use App\Filament\Resources\ArtistNotices\ArtistNoticeResource;
use App\Filament\Support\InitialsAvatarProvider;
use App\Http\Controllers\ArtistSpace\ArtistKitController;
use App\Http\Controllers\ArtistSpace\QrCodeController;
use App\Http\Controllers\ArtistSpace\ViewAsArtistController;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Platform\Artists\ArtistScope;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Espacio del artista (ADR 0032): clavedealma.es/artista. Un panel propio, oscuro y con
 * el nombre del artista, donde él (y su community manager) «pilota su portal»: cómo van
 * sus ventas (sin datos de clientes), su gira, noticias y fotos, enlaces y QR, y los
 * recursos para redes. Lo que publica lo revisa antes el equipo de Clave de Alma.
 */
class ArtistPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('artista')
            ->path('artista')
            ->login()
            ->passwordReset()
            ->profile(isSimple: false)
            // Recomendada, no obligatoria: el artista la activa en «Mi perfil».
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()->brandName('Clave de Alma · Artistas')])
            ->strictAuthorization()
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->brandName(fn (): string => self::brand())
            ->favicon(asset('favicon-96x96.png'))
            ->defaultThemeMode(ThemeMode::Dark)
            ->colors([
                'primary' => Color::hex('#c9a227'),
                'gray' => Color::Stone,
            ])
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('60s')
            ->navigationGroups(['Mi tienda', 'Mi escenario', 'Mi comunidad', 'Mi cuenta'])
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.artist-space.styles'))
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): View => view('filament.artist-space.app'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn (): View => view('filament.artist-space.sidebar-footer'))
            ->discoverResources(in: app_path('Filament/Artist/Resources'), for: 'App\Filament\Artist\Resources')
            ->discoverPages(in: app_path('Filament/Artist/Pages'), for: 'App\Filament\Artist\Pages')
            ->discoverWidgets(in: app_path('Filament/Artist/Widgets'), for: 'App\Filament\Artist\Widgets')
            // «Avisos» es el mismo de siempre (ADR 0023), ahora también aquí.
            ->resources([ArtistNoticeResource::class])
            ->authenticatedRoutes(function (): void {
                Route::get('qr', QrCodeController::class)->middleware('signed')->name('qr');
                Route::get('kit-fotos', ArtistKitController::class)->name('kit');
                Route::get('ver-como/{artist}', ViewAsArtistController::class)->whereNumber('artist')->name('view-as');
            })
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

    private static function brand(): string
    {
        $user = auth()->user();
        $artist = $user instanceof User && ! $user->isSuperadmin() ? ArtistScope::artist($user) : null;

        return $artist === null ? 'Espacio del artista' : $artist->display_name;
    }
}
