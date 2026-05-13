<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminPermission extends Model
{
    protected $fillable = ['user_id', 'permission', 'granted_by'];

    /** Боломжит эрхүүдийн жагсаалт. */
    public const ALL = [
        'manage_users'        => 'Хэрэглэгч удирдах',
        'manage_questions'    => 'Асуулт удирдах',
        'review_questions'    => 'Асуулт review хийх',
        'manage_exams'        => 'Шалгалт удирдах',
        'manage_lessons'      => 'Хичээл удирдах',
        'manage_subjects'     => 'Хичээлийн сэдэв удирдах',
        'view_reports'        => 'Тайлан үзэх',
        'manage_subscriptions'=> 'Захиалга удирдах',
        'send_notifications'  => 'Мэдэгдэл илгээх',
        'view_activity_log'   => 'Үйл ажиллагааны лог үзэх',
        'manage_settings'     => 'Тохиргоо удирдах',
        'manage_admins'       => 'Админ хэрэглэгч удирдах',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
