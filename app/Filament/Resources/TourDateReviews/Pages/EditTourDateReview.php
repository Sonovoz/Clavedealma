<?php

namespace App\Filament\Resources\TourDateReviews\Pages;

use App\Filament\Resources\TourDateReviews\TourDateReviewResource;
use App\Filament\Support\ReviewActions;
use Filament\Resources\Pages\EditRecord;

/** El equipo puede corregir una errata antes de aprobar (no vuelve a revisión). */
class EditTourDateReview extends EditRecord
{
    protected static string $resource = TourDateReviewResource::class;

    protected function getHeaderActions(): array
    {
        return ReviewActions::make();
    }
}
