<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Админы эрхийн нарийвчилсан удирдлага.
 * Үндсэн role (admin/teacher/student)-аас гадна тодорхой эрхүүдийг
 * хэрэглэгч бүрд өгөх боломжтой болгоно.
 *
 * Жишээ: super_admin (бүх эрх), content_admin (зөвхөн агуулга), 
 * support_admin (зөвхөн хэрэглэгчийн дэмжлэг)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permission', 60)->index();  // e.g. 'manage_users', 'review_questions'
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'permission']);
        });

        // is_super_admin flag — хязгааргүй эрхтэй админ
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'is_super_admin')) {
                $table->boolean('is_super_admin')->default(false)->after('role');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('is_active');
            }
            if (!Schema::hasColumn('users', 'last_login_ip')) {
                $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_permissions');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_super_admin', 'last_login_at', 'last_login_ip']);
        });
    }
};
