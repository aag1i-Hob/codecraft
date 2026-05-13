<?php

namespace App\Notifications;

use App\Models\TeacherAnnouncement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TeacherAnnouncementNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly TeacherAnnouncement $announcement) {}

    public function via($notifiable): array
    {
        $prefs    = $notifiable->notification_preferences ?? [];
        $channels = ['database'];

        // Зөвхөн yaaraltai/чухал зарлал имэйлээр явна
        if ($this->announcement->priority === 'urgent'
            || (in_array($this->announcement->priority, ['high', 'normal'])
                && ($prefs['email_announcements'] ?? true) === true)) {
            if ($notifiable->email) $channels[] = 'mail';
        }
        return $channels;
    }

    public function toArray($notifiable): array
    {
        return [
            'type'            => 'announcement',
            'announcement_id' => $this->announcement->id,
            'title'           => $this->announcement->title,
            'body'            => $this->announcement->body,
            'priority'        => $this->announcement->priority,
            'classroom_id'    => $this->announcement->classroom_id,
            'classroom_name'  => $this->announcement->classroom->name ?? null,
            'teacher_name'    => $this->announcement->teacher->name ?? '',
            'message'         => $this->announcement->title,
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $msg = (new MailMessage)
            ->subject("[" . ($this->announcement->classroom->name ?? 'Бүх анги') . "] {$this->announcement->title}")
            ->greeting("Сайн байна уу, {$notifiable->name}!");

        if ($this->announcement->priority === 'urgent') {
            $msg->error()->line('🚨 ЯАРАЛТАЙ ЗАРЛАЛ');
        }

        return $msg
            ->line($this->announcement->body)
            ->line('—')
            ->line('Багш: ' . ($this->announcement->teacher->name ?? ''));
    }
}
