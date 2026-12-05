<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exams', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token', 48)->unique();
            $t->string('title');
            $t->string('subject');
            $t->string('password_hash');
            $t->unsignedSmallInteger('duration');
            $t->unsignedSmallInteger('question_limit')->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->boolean('active')->default(false);
            $t->boolean('show_score')->default(false);
            $t->boolean('require_number')->default(false);
            $t->timestamps();
        });
        Schema::create('exam_classes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->string('name', 80);
            $t->unique(['exam_id', 'name']);
        });
        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20);
            $t->text('prompt');
            $t->json('answer_key');
            $t->unsignedSmallInteger('weight');
            $t->unsignedSmallInteger('position');
            $t->boolean('active');
            $t->timestamps();
            $t->index(['exam_id', 'active', 'position']);
        });
        Schema::create('question_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('position');
            $t->string('label', 500);
            $t->unique(['question_id', 'position']);
        });
        Schema::create('exam_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->string('identity_hash', 64);
            $t->string('name', 120);
            $t->string('class_name', 80);
            $t->unsignedSmallInteger('number')->nullable();
            $t->json('snapshot');
            $t->unsignedInteger('max_points');
            $t->unsignedInteger('points')->default(0);
            $t->unsignedSmallInteger('answered')->default(0);
            $t->string('status', 20);
            $t->boolean('late')->default(false);
            $t->dateTime('started_at');
            $t->dateTime('deadline');
            $t->dateTime('submitted_at')->nullable();
            $t->decimal('score', 5, 2)->nullable();
            $t->unique(['exam_id', 'identity_hash']);
            $t->index(['status', 'deadline']);
        });
        Schema::create('student_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            // Identitas soal adalah bagian dari snapshot historis attempt.
            $t->unsignedBigInteger('question_id');
            $t->json('value');
            $t->boolean('correct')->nullable();
            $t->unsignedSmallInteger('points')->default(0);
            $t->timestamps();
            $t->unique(['exam_attempt_id', 'question_id']);
        });
        Schema::create('exam_activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $t->string('event', 24);
            $t->unsignedBigInteger('question_id')->nullable();
            $t->dateTime('created_at');
        });
    }

    public function down(): void
    {
        foreach (['exam_activity_logs', 'student_answers', 'exam_attempts', 'question_options', 'questions', 'exam_classes', 'exams'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
