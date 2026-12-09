<?php

namespace App\Filament\Artist\Resources\TourDates\Pages;

use App\Filament\Artist\Resources\TourDates\TourDateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTourDates extends ListRecords
{
    protected static string $resource = TourDateResource::class;

    public function getSubheading(): ?string
    {
        return 'Salen en tu tienda con el botón «Comprar entradas» cuando nuestro equipo las revisa (normalmente en el día).';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Añadir concierto')];
    }
}
