<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('classroom_students', function (Blueprint $table) {
            if (!Schema::hasColumn('classroom_students', 'status')) {
                $table->enum('status', ['pending','accepted','declined'])->default('pending')->after('invited_email');
            }
            if (!Schema::hasColumn('classroom_students', 'token')) {
                $table->string('token', 64)->nullable()->after('status');
            }
        });

        // notifications table
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }
    }
    public function down(): void {
        Schema::table('classroom_students', function (Blueprint $table) {
            $table->dropColumn(['status','token']);
        });
    }
};
