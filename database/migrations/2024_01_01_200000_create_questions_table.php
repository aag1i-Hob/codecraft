<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('topic_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');                         // Question text
            $table->string('image_path')->nullable();     // Optional question image
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');
            $table->enum('type', ['single', 'multiple'])->default('single');
            $table->text('explanation')->nullable();       // AI or manual explanation
            $table->integer('year')->nullable();           // EYESH year if from past exam
            $table->boolean('is_active')->default(true);
            $table->boolean('is_ai_generated')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('times_answered')->default(0);
            $table->integer('times_correct')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['subject_id', 'difficulty', 'is_active']);
            $table->index(['topic_id', 'is_active']);
        });

        Schema::create('answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('label', 1);              // A, B, C, D
            $table->text('body');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();

            $table->index(['question_id', 'is_correct']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('answers');
        Schema::dropIfExists('questions');
    }
};
