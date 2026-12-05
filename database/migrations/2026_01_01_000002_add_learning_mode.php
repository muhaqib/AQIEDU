<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->string('mode', 12)->default('exam');
            $table->string('explanation_release', 16)->default('immediate');
        });
        Schema::table('questions', function (Blueprint $table) {
            $table->text('explanation')->nullable();
            $table->text('reference_material')->nullable();
        });
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dateTime('points_reached_at', 6)->nullable();
            $table->index(['exam_id', 'points'], 'attempt_points_index');
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropIndex('attempt_points_index');
            $table->dropColumn('points_reached_at');
        });
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn(['explanation', 'reference_material']));
        Schema::table('exams', fn (Blueprint $table) => $table->dropColumn(['mode', 'explanation_release']));
    }
};
