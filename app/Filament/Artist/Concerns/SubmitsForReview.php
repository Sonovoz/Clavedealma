<?php

namespace App\Filament\Artist\Concerns;

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Platform\Artists\ArtistContent;
use App\Platform\Artists\ArtistScope;

/**
 * Crear o cambiar en el Espacio del artista (ADR 0032): queda a nombre de su artista y
 * pasa a revisión del equipo de Clave de Alma.
 */
trait SubmitsForReview
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        $artist = ArtistScope::artist($user instanceof User ? $user : null);
        abort_if($artist === null || ! $user instanceof User || $user->isSuperadmin(), 403);

        return $data + ['artist_id' => $artist->id, 'created_by' => $user->id];
    }

    protected function afterCreate(): void
    {
        $this->submit();
    }

    protected function afterSave(): void
    {
        $this->submit();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    private function submit(): void
    {
        $record = $this->getRecord();
        if ($record instanceof TourDate || $record instanceof ArtistPost) {
            ArtistContent::submitted($record->loadMissing('artist'));
        }
    }
}
