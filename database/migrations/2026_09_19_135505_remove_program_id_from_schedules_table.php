<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('schedules', 'program_id')) {
            return;
        }

        foreach (Schema::getForeignKeys('schedules') as $foreignKey) {
            if ($foreignKey['columns'] === ['program_id']) {
                Schema::table('schedules', fn (Blueprint $table) => $table->dropForeign($foreignKey['name']));
            }
        }

        Schema::table('schedules', fn (Blueprint $table) => $table->dropColumn('program_id'));
    }

    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $program = $table->foreignId('program_id')->nullable();

            if (Schema::hasTable('programs')) {
                $program->constrained()->nullOnDelete();
            }
        });
    }
};
