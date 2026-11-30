<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hub_notification_recipients', function (Blueprint $table) {
            $table->id();

            $table->foreignId('hub_notification_id')
                ->constrained('hub_notifications')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Date de lecture par l'utilisateur
            $table->timestamp('read_at')->nullable();

            // pending, sent, failed, skipped
            $table->string('push_status', 20)->default('pending');

            $table->timestamp('push_sent_at')->nullable();
            $table->text('push_error')->nullable();

            $table->timestamps();

            // Empêche les doublons pour un même utilisateur
            $table->unique(
                ['hub_notification_id', 'user_id'],
                'hub_notification_user_unique'
            );

            $table->index(['user_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hub_notification_recipients');
    }
};
