<?php

namespace App\Http\Controllers\ArtistSpace;

use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Platform\Artists\ArtistScope;
use App\Platform\Artists\ArtistSpace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * «Descargar fotos» de Recursos para redes (ADR 0032): un ZIP con las fotos de los
 * artículos publicados de la tienda del artista, con nombres claros, para que su
 * community manager las suba a redes sin pedirlas.
 */
class ArtistKitController
{
    /** Tope para que la descarga no se haga eterna. */
    private const MAX_PHOTOS = 200;

    public function __invoke(Request $request): BinaryFileResponse
    {
        $user = $request->user();
        $artist = ArtistScope::artist($user instanceof User ? $user : null, ArtistScope::chosen());
        $store = ArtistSpace::mainStore($artist);
        abort_if($store === null, 404);

        $products = Product::query()
            ->where('store_id', $store->id)
            ->where('status', ProductStatus::Published)
            ->with(['images' => fn ($q) => $q->where('is_swatch', false)->orderBy('position')])
            ->orderBy('name')
            ->get();

        $disk = Storage::disk('public');
        $file = tempnam(sys_get_temp_dir(), 'kit');
        abort_if($file === false, 500);
        $zip = new ZipArchive;
        $zip->open($file, ZipArchive::OVERWRITE);
        $added = 0;
        foreach ($products as $product) {
            foreach ($product->images->values() as $i => $image) {
                if ($added >= self::MAX_PHOTOS || ! $disk->exists($image->path)) {
                    continue;
                }
                $extension = pathinfo($image->path, PATHINFO_EXTENSION) ?: 'jpg';
                $zip->addFromString(Str::slug($product->name).'-'.($i + 1).'.'.$extension, (string) $disk->get($image->path));
                $added++;
            }
        }
        if ($added === 0) {
            $zip->addFromString('LEEME.txt', "Aún no hay fotos de artículos publicados en {$store->name}.");
        }
        $zip->close();

        return response()->download($file, 'fotos-'.Str::slug($store->name).'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
