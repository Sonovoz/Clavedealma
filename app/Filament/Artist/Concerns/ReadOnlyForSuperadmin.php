<?php

namespace App\Filament\Artist\Concerns;

use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * En el Espacio del artista el superadmin solo mira («Ver como…»): no crea, cambia ni borra
 * en nombre del artista. Para eso tiene la revisión en /admin (ADR 0032).
 */
trait ReadOnlyForSuperadmin
{
    public static function canCreate(): bool
    {
        return ! self::isSuperadmin() && parent::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return ! self::isSuperadmin() && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return ! self::isSuperadmin() && parent::canDelete($record);
    }

    private static function isSuperadmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperadmin();
    }
}
