<?php

namespace App\Notifications;

use App\Models\Classroom;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Сурагчид ангид ороход илгээх урилга.
 */
class ClassroomInvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly Classroom $classroom,
        public readonly string $token
    ) {}

    public function via($notifiable): array
    {
        $prefs    = $notifiable->notification_preferences ?? [];
        $channels = ['database'];
        if (($prefs['email_invitations'] ?? true) === true && $notifiable->email) {
            $channels[] = 'mail';
        }
        return $channels;
    }

    public function toArray($notifiable): array
    {
        return [
            'type'           => 'classroom_invitation',
            'classroom_id'   => $this->classroom->id,
            'classroom_name' => $this->classroom->name,
            'teacher_name'   => $this->classroom->teacher->name ?? '',
            'token'          => $this->token,
            'message'        => ($this->classroom->teacher->name ?? 'Багш')
                                . ' таныг "' . $this->classroom->name . '" ангид урьж байна.',
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $acceptUrl  = url(route('teacher.classrooms.accept',  ['token' => $this->token]));
        $declineUrl = url(route('teacher.classrooms.decline', ['token' => $this->token]));

        return (new MailMessage)
            ->subject("Ангийн урилга: " . $this->classroom->name)
            ->greeting("Сайн байна уу, {$notifiable->name}!")
            ->line(($this->classroom->teacher->name ?? '') . ' багш таныг "' . $this->classroom->name . '" ангид урьж байна.')
            ->action('Урилга зөвшөөрөх', $acceptUrl)
            ->line('Хэрэв хүсэхгүй бол: ' . $declineUrl);
    }
}
