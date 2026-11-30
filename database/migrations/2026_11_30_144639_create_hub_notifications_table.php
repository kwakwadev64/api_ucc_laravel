<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_notifications', function (Blueprint $table) {
            $table->id();

            $table->string('title', 150);
            $table->text('body');

            // actualite, horaire, resultat, document, cours, recours, general...
            $table->string('category', 50)->default('general');

            // individual, promotion, faculty, general, custom
            $table->string('audience_type', 50)->default('general');

            // Informations complémentaires et lien de navigation dans l'application
            $table->json('data')->nullable();

            // Origine de la notification : Actualite, Schedule, etc.
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();

            // Administrateur ayant créé la notification
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            $table->index(['category', 'created_at']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_notifications');
    }
};
