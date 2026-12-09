<?php

namespace App\Filament\Artist\Resources\ArtistPosts\Pages;

use App\Filament\Artist\Concerns\SubmitsForReview;
use App\Filament\Artist\Resources\ArtistPosts\ArtistPostResource;
use Filament\Resources\Pages\CreateRecord;

class CreateArtistPost extends CreateRecord
{
    use SubmitsForReview;

    protected static string $resource = ArtistPostResource::class;

    protected static ?string $title = 'Nueva noticia';

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Noticia enviada. La revisamos y sale en tu tienda.';
    }
}
