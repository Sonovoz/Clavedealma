<?php

namespace App\Http\Middleware;

use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * El artista y su community manager tienen su propio espacio (/artista, ADR 0032):
 * si entran en el panel de gestión (/admin), los llevamos allí.
 */
class RedirectArtistsToTheirSpace
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && self::belongsInArtistSpace($user) && $request->isMethod('GET') && ! $request->hasHeader('X-Livewire')) {
            return redirect('/artista');
        }

        return $next($request);
    }

    public static function belongsInArtistSpace(User $user): bool
    {
        return $user->usesArtistSpace()
            && ! $user->hasAnyRole([Role::Superadmin->value, Role::CatalogManager->value, Role::Manufacturer->value]);
    }
}
