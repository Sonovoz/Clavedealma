<?php

use App\Modules\Identity\Database\Seeders\RolesSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Crea los roles que falten (ahora, «community_manager», ADR 0032). Así el servidor los
 * tiene con solo pulsar «Migrate», sin volver a lanzar los seeders. No borra ninguno.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new RolesSeeder)->run();
    }

    public function down(): void
    {
        // Los roles se quedan: puede haber usuarios que los tengan.
    }
};
