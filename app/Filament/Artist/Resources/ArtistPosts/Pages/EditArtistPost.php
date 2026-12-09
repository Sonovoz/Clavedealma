<?php

namespace App\Filament\Artist\Resources\ArtistPosts\Pages;

use App\Filament\Artist\Concerns\SubmitsForReview;
use App\Filament\Artist\Resources\ArtistPosts\ArtistPostResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArtistPost extends EditRecord
{
    use SubmitsForReview;

    protected static string $resource = ArtistPostResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Cambios enviados. Vuelve a revisión y sale en cuanto lo veamos.';
    }
}
