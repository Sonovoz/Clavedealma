<?php

namespace App\Filament\Artist\Resources\TourDates\Pages;

use App\Filament\Artist\Concerns\SubmitsForReview;
use App\Filament\Artist\Resources\TourDates\TourDateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTourDate extends EditRecord
{
    use SubmitsForReview;

    protected static string $resource = TourDateResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Cambios enviados. Vuelve a revisión y sale en cuanto lo veamos.';
    }
}
