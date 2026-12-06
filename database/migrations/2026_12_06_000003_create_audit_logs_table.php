<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // Conserver l'identifiant historique même après la suppression du compte.
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_role', 40)->nullable();
            $table->string('source', 20);
            $table->string('event', 40);
            $table->string('outcome', 20);
            $table->uuid('request_id')->nullable()->index();
            $table->ipAddress('ip_address')->nullable();
            $table->string('http_method', 16)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('route')->nullable();
            $table->string('operation')->nullable();
            $table->string('subject_type')->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('created_at')->index();

            $table->index(['actor_id', 'created_at']);
            $table->index(['source', 'created_at']);
            $table->index(['event', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
