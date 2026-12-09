<?php

namespace App\Filament\Artist\Resources\TourDates\Pages;

use App\Filament\Artist\Concerns\SubmitsForReview;
use App\Filament\Artist\Resources\TourDates\TourDateResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTourDate extends CreateRecord
{
    use SubmitsForReview;

    protected static string $resource = TourDateResource::class;

    protected static ?string $title = 'Nuevo concierto';

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Concierto enviado. Lo revisamos y sale en tu tienda.';
    }
}
