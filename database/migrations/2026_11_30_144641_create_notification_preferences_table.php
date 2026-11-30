<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // general, actualite, horaire, resultat, document...
            $table->string('category', 50);

            // true : push autorisé, false : push désactivé
            $table->boolean('push_enabled')->default(true);

            $table->timestamps();

            // Une seule préférence par catégorie et utilisateur
            $table->unique(
                ['user_id', 'category'],
                'user_notification_category_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
