<?php

namespace App\Filament\Artist\Resources\ArtistPosts\Pages;

use App\Filament\Artist\Resources\ArtistPosts\ArtistPostResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListArtistPosts extends ListRecords
{
    protected static string $resource = ArtistPostResource::class;

    public function getSubheading(): ?string
    {
        return 'Salen en tu tienda, en «Noticias», cuando nuestro equipo las revisa.';
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Publicar noticia o fotos')];
    }
}
