<?php

namespace App\Services\Student;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Сурагчийн inbox (мэдэгдэл) центрлэсэн service.
 *
 *   • Layout-ийн notification bell-д
 *   • /notifications хуудаст
 *   • /classrooms хуудаст (зөвхөн classroom_invitation)
 *
 * Кэшлэгдсэн unread count нь топ-бар-д render тутамд query хийгдэхээс
 * сэргийлдэг (өмнө байсан асуудал).
 *
 * Notification бүрд:
 *   - id, type, data (array), read_at, created_at, age (string)
 *   - category: invitation | exam | announcement | achievement | system | other
 *   - icon, color, link
 *
 * Сэргийлэлт: гадаад нөлөөтэй ажиллана. Тус notifications хүснэгт байхгүй
 * үед exception гарвал хоосон collection буцаана.
 */
class StudentInboxService
{
    /** unread count кэш TTL — 60 секунд (real-time бараг). */
    private const UNREAD_TTL = 60;

    /** Тус хэрэглэгчийн уншаагүй тоо (cached). */
    public function unreadCount(?int $userId = null): int
    {
        $userId ??= Auth::id();
        if (!$userId) return 0;

        return Cache::remember(
            "inbox:{$userId}:unread",
            self::UNREAD_TTL,
            fn () => $this->safeQuery(fn () =>
                DB::table('notifications')
                    ->where('notifiable_id', $userId)
                    ->whereNull('read_at')
                    ->count(),
            ) ?? 0
        );
    }

    /** Сүүлийн N мэдэгдэл (bell dropdown-д). */
    public function recent(int $limit = 12, ?int $userId = null)
    {
        $userId ??= Auth::id();
        return $this->safeQuery(fn () =>
            DB::table('notifications')
                ->where('notifiable_id', $userId)
                ->orderByDesc('created_at')
                ->take($limit)->get()
                ->map(fn ($n) => $this->decorate($n))
        ) ?? collect();
    }

    /**
     * Page-аар хуваагдсан жагсаалт + категориор шүүх.
     *
     * @param  array{category?:string|null, status?:string|null}  $filters
     */
    public function paginated(array $filters = [], int $perPage = 25, ?int $userId = null)
    {
        $userId ??= Auth::id();
        try {
            $query = DB::table('notifications')
                ->where('notifiable_id', $userId);

            if (!empty($filters['status']) && $filters['status'] === 'unread') {
                $query->whereNull('read_at');
            } elseif (!empty($filters['status']) && $filters['status'] === 'read') {
                $query->whereNotNull('read_at');
            }

            if (!empty($filters['category'])) {
                $types = $this->typesForCategory($filters['category']);
                if (!empty($types)) {
                    $query->whereIn('type', $types);
                }
            }

            return $query->orderByDesc('created_at')
                ->paginate($perPage)
                ->through(fn ($n) => $this->decorate($n));
        } catch (\Throwable $e) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, $perPage);
        }
    }

    /** Категори тус бүрд тоо хэдэн уншаагүй. */
    public function categoryCounts(?int $userId = null): array
    {
        $userId ??= Auth::id();

        $rows = $this->safeQuery(fn () =>
            DB::table('notifications')
                ->where('notifiable_id', $userId)
                ->whereNull('read_at')
                ->select('type', DB::raw('COUNT(*) as c'))
                ->groupBy('type')
                ->pluck('c', 'type')
        ) ?? collect();

        $cat = ['invitation' => 0, 'exam' => 0, 'announcement' => 0, 'achievement' => 0, 'system' => 0, 'all' => 0];
        foreach ($rows as $type => $count) {
            $c = $this->categoryFor($type);
            $cat[$c] = ($cat[$c] ?? 0) + $count;
            $cat['all'] += $count;
        }
        return $cat;
    }

    /** Тус мэдэгдлийг "уншсан" гэж тэмдэглэх. */
    public function markRead(string $id, ?int $userId = null): bool
    {
        $userId ??= Auth::id();
        $affected = $this->safeQuery(fn () =>
            DB::table('notifications')
                ->where('id', $id)
                ->where('notifiable_id', $userId)
                ->update(['read_at' => now()])
        ) ?? 0;

        $this->flushUnread($userId);
        return $affected > 0;
    }

    /** Бүх мэдэгдлийг уншсан болгох. */
    public function markAllRead(?int $userId = null, ?string $category = null): int
    {
        $userId ??= Auth::id();
        $count = $this->safeQuery(function () use ($userId, $category) {
            $q = DB::table('notifications')
                ->where('notifiable_id', $userId)
                ->whereNull('read_at');
            if ($category) {
                $types = $this->typesForCategory($category);
                if (!empty($types)) $q->whereIn('type', $types);
            }
            return $q->update(['read_at' => now()]);
        }) ?? 0;

        $this->flushUnread($userId);
        return $count;
    }

    /** Тус мэдэгдлийг устгах. */
    public function destroy(string $id, ?int $userId = null): bool
    {
        $userId ??= Auth::id();
        $affected = $this->safeQuery(fn () =>
            DB::table('notifications')
                ->where('id', $id)
                ->where('notifiable_id', $userId)
                ->delete()
        ) ?? 0;

        $this->flushUnread($userId);
        return $affected > 0;
    }

    /** Зөвхөн classroom_invitation төрөл (анги нэгдэхэд). */
    public function pendingInvitations(?int $userId = null)
    {
        $userId ??= Auth::id();
        return $this->safeQuery(fn () =>
            DB::table('notifications')
                ->where('notifiable_id', $userId)
                ->where('type', 'classroom_invitation')
                ->whereNull('read_at')
                ->orderByDesc('created_at')->get()
                ->map(fn ($n) => $this->decorate($n))
        ) ?? collect();
    }

    /** Unread cache-ийг flush хийх (бичих үйлдлийн дараа автоматаар). */
    public function flushUnread(?int $userId = null): void
    {
        $userId ??= Auth::id();
        Cache::forget("inbox:{$userId}:unread");
    }

    // ─── Private helpers ───────────────────────────────────────

    /** Notification мөрийг decorate хийж UI-ийн ашиглалтад бэлэн. */
    private function decorate(object $n): object
    {
        $data = is_string($n->data) ? json_decode($n->data, true) : (array) $n->data;
        $data = $data ?? [];

        return (object) [
            'id'         => $n->id,
            'type'       => $n->type,
            'data'       => $data,
            'message'    => $data['message'] ?? $data['title'] ?? 'Шинэ мэдэгдэл',
            'title'      => $data['title']   ?? null,
            'body'       => $data['body']    ?? null,
            'read_at'    => $n->read_at,
            'is_unread'  => is_null($n->read_at),
            'created_at' => \Carbon\Carbon::parse($n->created_at),
            'age'        => \Carbon\Carbon::parse($n->created_at)->diffForHumans(),
            'category'   => $this->categoryFor($n->type),
            'icon'       => $this->iconFor($n->type),
            'color'      => $this->colorFor($n->type),
            'link'       => $this->linkFor($n->type, $data),
        ];
    }

    private function categoryFor(string $type): string
    {
        return match ($type) {
            'classroom_invitation'                       => 'invitation',
            'classroom_exam', 'exam_reminder'            => 'exam',
            'announcement', 'admin_broadcast'            => 'announcement',
            'achievement', 'level_up', 'badge_earned'    => 'achievement',
            default                                       => 'system',
        };
    }

    private function typesForCategory(string $category): array
    {
        return match ($category) {
            'invitation'    => ['classroom_invitation'],
            'exam'          => ['classroom_exam', 'exam_reminder'],
            'announcement'  => ['announcement', 'admin_broadcast'],
            'achievement'   => ['achievement', 'level_up', 'badge_earned'],
            'system'        => ['system', 'classroom_join_request'],
            default         => [],
        };
    }

    private function iconFor(string $type): string
    {
        return match ($type) {
            'classroom_invitation' => '📨',
            'classroom_exam'       => '📋',
            'exam_reminder'        => '⏰',
            'classroom_join_request' => '👋',
            'announcement', 'admin_broadcast' => '📢',
            'achievement', 'badge_earned' => '🏆',
            'level_up'             => '⬆️',
            default                => '🔔',
        };
    }

    private function colorFor(string $type): string
    {
        return match ($type) {
            'classroom_invitation' => '#f59e0b',
            'classroom_exam'       => '#6366f1',
            'exam_reminder'        => '#ef4444',
            'announcement', 'admin_broadcast' => '#a855f7',
            'achievement', 'level_up', 'badge_earned' => '#fbbf24',
            default                => '#94a3b8',
        };
    }

    private function linkFor(string $type, array $data): string
    {
        return match ($type) {
            'classroom_invitation' => route('teacher.classrooms.accept', ['token' => $data['token'] ?? '']),
            'classroom_exam', 'exam_reminder' => isset($data['exam_id'])
                ? "/exams/{$data['exam_id']}/start"
                : route('student.classrooms'),
            'announcement', 'admin_broadcast' => isset($data['classroom_id'])
                ? "/classrooms"
                : '/dashboard',
            'achievement', 'level_up', 'badge_earned' => route('profile.show'),
            default => '#',
        };
    }

    /** Хүснэгт байхгүй эсвэл exception гарвал null буцаана. */
    private function safeQuery(\Closure $fn)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
