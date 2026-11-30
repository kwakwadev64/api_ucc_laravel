<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Token Expo : ExponentPushToken[...] ou ExpoPushToken[...]
            $table->string('expo_push_token')->unique();

            // android ou ios
            $table->string('platform', 20);

            $table->string('device_name')->nullable();

            $table->timestamp('last_used_at')->nullable();

            // Permet de désactiver un appareil sans supprimer son historique
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_tokens');
    }
};
