<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\Student\StudentInboxService;
use Illuminate\Http\Request;

/**
 * Сурагчийн notification (inbox) controller.
 *
 * Бизнес логик нь StudentInboxService-д. Энэ controller нь HTTP layer.
 *
 *   • /notifications        — бүтэн жагсаалт + filter
 *   • /notifications/{id}/read   — нэгийг уншсан болгох
 *   • /notifications/read-all    — бүгдийг уншсан
 *   • /notifications/{id}        — устгах (DELETE)
 *   • /notifications/recent      — JSON (dropdown polling-д)
 */
class NotificationController extends Controller
{
    public function __construct(private readonly StudentInboxService $inbox) {}

    /** Бүтэн жагсаалт. */
    public function index(Request $request)
    {
        $request->validate([
            'category' => 'nullable|in:invitation,exam,announcement,achievement,system',
            'status'   => 'nullable|in:unread,read',
        ]);

        $notifications = $this->inbox->paginated([
            'category' => $request->category,
            'status'   => $request->status,
        ], 25);

        $counts = $this->inbox->categoryCounts();

        return view('student.notifications.index', compact('notifications', 'counts'));
    }

    /** Тус мэдэгдлийг уншсан болгох (JSON). */
    public function markRead(string $id)
    {
        $this->inbox->markRead($id);
        return response()->json(['success' => true]);
    }

    /** Бүгдийг уншсан болгох (form submit эсвэл JSON). */
    public function markAllRead(Request $request)
    {
        $category = $request->input('category');
        $count    = $this->inbox->markAllRead(null, $category);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'count' => $count]);
        }
        return back()->with('success', "{$count} мэдэгдэл уншсан болж тэмдэглэгдлээ.");
    }

    /** Мэдэгдэл устгах. */
    public function destroy(string $id)
    {
        $this->inbox->destroy($id);
        return back()->with('success', 'Мэдэгдэл устгагдлаа.');
    }

    /** Real-time poll-д: сүүлийн 12 мэдэгдэл + unread тоо. */
    public function recent(Request $request)
    {
        return response()->json([
            'unread' => $this->inbox->unreadCount(),
            'items'  => $this->inbox->recent(12)->map(fn ($n) => [
                'id'         => $n->id,
                'title'      => $n->message,
                'icon'       => $n->icon,
                'color'      => $n->color,
                'link'       => $n->link,
                'category'   => $n->category,
                'is_unread'  => $n->is_unread,
                'age'        => $n->age,
            ]),
        ]);
    }
}
