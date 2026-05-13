<?php

namespace App\View\Components;

use App\Services\Student\StudentInboxService;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Notification bell — топ-бар-д.
 *
 * <x-inbox-bell /> хэлбэрээр layout-аас дуудна. Сервис тарьж кэшлэгдсэн
 * unread count-ыг ашигладаг.
 */
class InboxBell extends Component
{
    public int $unread;
    public $recent;

    public function __construct(StudentInboxService $inbox)
    {
        $this->unread = $inbox->unreadCount();
        $this->recent = $inbox->recent(8);
    }

    public function render(): View
    {
        return view('components.inbox-bell');
    }
}
