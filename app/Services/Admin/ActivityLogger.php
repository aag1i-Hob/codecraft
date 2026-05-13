<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Админы үйлдлийг activity_logs хүснэгтэд хадгалах нэгдсэн service.
 *
 * Өмнө нь AdminController дотор `audit()` private method байсныг
 * энд төвлөрүүлснээр бүх controller, command, queue job-ээс ашиглах боломжтой.
 */
class ActivityLogger
{
    /**
     * Лог бичих.
     *
     * @param string      $action      Үйлдэл, e.g. 'question.created'
     * @param Model|null  $subject     Хамаарах объект
     * @param string      $description Чөлөөт текст
     * @param array       $properties  Нэмэлт metadata
     * @param string      $level       'info' | 'warning' | 'critical'
     */
    public function log(
        string $action,
        ?Model $subject = null,
        string $description = '',
        array $properties = [],
        string $level = 'info'
    ): ActivityLog {
        return ActivityLog::create([
            'user_id'      => auth()->id(),
            'action'       => $action,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id'   => $subject?->getKey(),
            'level'        => $level,
            'description'  => $description ?: $this->autoDescription($action, $subject),
            'properties'   => $properties,
            'ip_address'   => request()->ip(),
            'user_agent'   => substr((string) request()->userAgent(), 0, 255),
        ]);
    }

    public function info(string $action, ?Model $subject = null, array $props = []): ActivityLog
    {
        return $this->log($action, $subject, '', $props, 'info');
    }

    public function warning(string $action, ?Model $subject = null, array $props = []): ActivityLog
    {
        return $this->log($action, $subject, '', $props, 'warning');
    }

    public function critical(string $action, ?Model $subject = null, array $props = []): ActivityLog
    {
        return $this->log($action, $subject, '', $props, 'critical');
    }

    /** Үйлдэл, объектоос хүний унших боломжтой Монгол тайлбар үүсгэнэ. */
    private function autoDescription(string $action, ?Model $subject): string
    {
        $verb = match (true) {
            str_ends_with($action, '.created')      => 'үүсгэв',
            str_ends_with($action, '.updated')      => 'шинэчлэв',
            str_ends_with($action, '.deleted')      => 'устгав',
            str_ends_with($action, '.deactivated')  => 'идэвхгүй болгов',
            str_ends_with($action, '.activated')    => 'идэвхжүүлэв',
            str_ends_with($action, '.approved')     => 'баталгаажуулав',
            str_ends_with($action, '.rejected')     => 'татгалзав',
            str_ends_with($action, '.imported')     => 'импортлов',
            str_ends_with($action, '.exported')     => 'экспортлов',
            str_ends_with($action, '.sent')         => 'илгээв',
            default                                  => 'үйлдэв',
        };

        $entity = match (true) {
            str_starts_with($action, 'question.')     => 'асуулт',
            str_starts_with($action, 'exam.')         => 'шалгалт',
            str_starts_with($action, 'lesson.')       => 'хичээл',
            str_starts_with($action, 'user.')         => 'хэрэглэгч',
            str_starts_with($action, 'subscription.') => 'захиалга',
            str_starts_with($action, 'notification.') => 'мэдэгдэл',
            str_starts_with($action, 'settings.')     => 'тохиргоо',
            default                                    => 'объект',
        };

        return ucfirst($entity) . ' ' . ($subject?->getKey() ? "#{$subject->getKey()} " : '') . $verb;
    }
}
