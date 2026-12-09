<?php

namespace App\Filament\Resources\TourDateReviews\Pages;

use App\Filament\Resources\TourDateReviews\TourDateReviewResource;
use Filament\Resources\Pages\ListRecords;

class ListTourDateReviews extends ListRecords
{
    protected static string $resource = TourDateReviewResource::class;

    public function getSubheading(): ?string
    {
        return 'Comprueba fecha, sala y que el enlace de entradas sea el oficial. Al aprobar sale en la tienda del artista.';
    }
}
