<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Secret Google Authenticator chiffré par Laravel
            $table->text('google2fa_secret')->nullable();

            // Codes de récupération chiffrés par Laravel
            $table->text('google2fa_recovery_codes')->nullable();

            // Date d'activation de la double authentification
            $table->timestamp('google2fa_enabled_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'google2fa_secret',
                'google2fa_recovery_codes',
                'google2fa_enabled_at',
            ]);
        });
    }
};
