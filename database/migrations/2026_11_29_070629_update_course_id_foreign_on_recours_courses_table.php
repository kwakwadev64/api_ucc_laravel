<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recours_courses', function (Blueprint $table) {

            // Supprimer l'ancienne contrainte
            $table->dropForeign(['course_id']);

            // Recréer la contrainte avec ON DELETE CASCADE
            $table->foreign('course_id')
                ->references('id')
                ->on('courses')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('recours_courses', function (Blueprint $table) {

            // Supprimer la contrainte CASCADE
            $table->dropForeign(['course_id']);

            // Restaurer le comportement initial
            $table->foreign('course_id')
                ->references('id')
                ->on('courses')
                ->restrictOnDelete();
        });
    }
};
