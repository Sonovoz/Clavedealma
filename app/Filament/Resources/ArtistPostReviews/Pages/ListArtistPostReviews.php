<?php

namespace App\Filament\Resources\ArtistPostReviews\Pages;

use App\Filament\Resources\ArtistPostReviews\ArtistPostReviewResource;
use Filament\Resources\Pages\ListRecords;

class ListArtistPostReviews extends ListRecords
{
    protected static string $resource = ArtistPostReviewResource::class;

    public function getSubheading(): ?string
    {
        return 'Revisa texto y fotos (derechos de imagen, nada ofensivo, sin datos de terceros). Al aprobar sale en la tienda del artista.';
    }
}
