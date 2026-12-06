<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hub_notification_recipients', function (Blueprint $table) {
            $table->json('push_accepted_device_ids')->nullable();
            $table->index(['push_status', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('hub_notification_recipients', function (Blueprint $table) {
            $table->dropIndex(['push_status', 'id']);
            $table->dropColumn('push_accepted_device_ids');
        });
    }
};
