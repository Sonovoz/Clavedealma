<?php

namespace App\Filament\Resources\ArtistPostReviews\Pages;

use App\Filament\Resources\ArtistPostReviews\ArtistPostReviewResource;
use App\Filament\Support\ReviewActions;
use Filament\Resources\Pages\EditRecord;

/** El equipo puede corregir una errata antes de aprobar (no vuelve a revisión). */
class EditArtistPostReview extends EditRecord
{
    protected static string $resource = ArtistPostReviewResource::class;

    protected function getHeaderActions(): array
    {
        return ReviewActions::make();
    }
}
