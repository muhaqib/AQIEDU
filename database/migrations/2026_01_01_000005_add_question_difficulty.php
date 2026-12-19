<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->string('difficulty', 16)->default('basic');
            $table->index(['exam_id', 'active', 'difficulty'], 'questions_exam_difficulty_index');
        });
    }

    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
            $table->dropIndex('questions_exam_difficulty_index');
            $table->dropColumn('difficulty');
        });
    }
};
