<?php

namespace App\Http\Controllers\ArtistSpace;

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Infrastructure\Models\Artist;
use App\Platform\Artists\ArtistScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** «Ver como…»: el superadmin elige qué artista ver en /artista, tal y como lo ve él. */
class ViewAsArtistController
{
    public function __invoke(Request $request, int $artist): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isSuperadmin() && Artist::query()->whereKey($artist)->exists(), 403);
        $request->session()->put(ArtistScope::SESSION, $artist);

        return redirect('/artista');
    }
}
