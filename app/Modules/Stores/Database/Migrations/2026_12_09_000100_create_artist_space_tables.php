<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Espacio del artista (ADR 0032):
| - artist_members: su equipo (por ahora, community managers). El dueño sigue en artists.user_id.
| - tour_dates: sus conciertos, con el ENLACE donde se venden las entradas (aquí no se venden).
| - artist_posts: noticias y fotos para su tienda.
| Lo que publica el artista queda pendiente hasta que lo aprueba el equipo (review).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artist_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('role', 30)->default('community_manager');
            $table->timestamps();
        });

        Schema::create('tour_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->string('city', 80);
            $table->string('venue', 120);
            $table->char('country', 2)->default('ES');
            $table->string('ticket_url', 500)->nullable();
            $table->string('ticket_vendor', 80)->nullable();
            $table->unsignedInteger('price_from_cents')->nullable();
            $table->string('status', 20)->default('on_sale');
            $table->unsignedInteger('ticket_clicks')->default(0);
            $table->string('review', 20)->default('pending')->index();
            $table->string('review_note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['artist_id', 'starts_at']);
        });

        Schema::create('artist_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artist_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->text('body')->nullable();
            $table->json('photos')->nullable();
            $table->string('review', 20)->default('pending')->index();
            $table->string('review_note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artist_posts');
        Schema::dropIfExists('tour_dates');
        Schema::dropIfExists('artist_members');
    }
};
