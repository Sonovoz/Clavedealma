<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «Producto acabado» (ADR 0033): artículo con sus fotos definitivas y la ficha
 * completa, listo para venta directa. Lo marca el equipo; sale primero en la tienda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('finished')->default(false)->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['finished']);
            $table->dropColumn('finished');
        });
    }
};
