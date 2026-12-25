<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fotos con persona (ADR 0039): en la web van siempre delante de las ilustraciones y los
 * detalles. A lo que ya hay se le aplica la regla del protocolo: la primera foto es la de persona.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->boolean('with_person')->default(false)->after('is_swatch');
        });

        DB::table('product_images')->where('is_swatch', false)->orderBy('product_id')->orderBy('position')
            ->get(['id', 'product_id'])->unique('product_id')->pluck('id')->chunk(500)
            ->each(fn ($ids) => DB::table('product_images')->whereIn('id', $ids)->update(['with_person' => true]));
    }

    public function down(): void
    {
        Schema::table('product_images', fn (Blueprint $table) => $table->dropColumn('with_person'));
    }
};
