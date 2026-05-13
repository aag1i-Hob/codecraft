<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Админы үйлдлийн лог хүснэгт.
 * AdminController-ийн audit() method-аас давтаж бичиж байсан Log::info() мөрүүдийг
 * жинхэнэ DB хүснэгт болгож, админы UI-аас харах боломжтой болгох.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Үйлдлийн төрөл (e.g. 'question.created', 'user.deleted')
            $table->string('action', 80)->index();

            // Хамаарах объект — polymorphic холбоос
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();

            // Эрсдэлийн түвшин — UI-д өнгөөр ялгахад
            $table->enum('level', ['info', 'warning', 'critical'])->default('info');

            // Чөлөөт текст тайлбар
            $table->string('description', 500)->nullable();

            // JSON metadata — ip, user_agent, before/after, бусад context
            $table->json('properties')->nullable();

            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
            $table->index(['user_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
