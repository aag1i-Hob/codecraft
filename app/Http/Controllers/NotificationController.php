<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\User;

class NotificationController extends Controller
{
    // Нэг notification-г уншсан болгох
    public function markRead(string $id)
    {
        DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_id', Auth::id())
            ->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }

    // Бүгдийг уншсан болгох
    public function markAllRead()
    {
        DB::table('notifications')
            ->where('notifiable_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }

    // Admin: мэдэгдэл илгээх хуудас
    public function adminIndex()
    {
        $stats = [
            'total'    => User::count(),
            'students' => User::where('role', 'student')->count(),
            'teachers' => User::where('role', 'teacher')->count(),
        ];

        $recent = DB::table('notifications')
            ->where('type', 'admin_broadcast')
            ->orderByDesc('created_at')
            ->take(10)->get()
            ->map(fn($n) => (object)[
                'data'       => json_decode($n->data, true),
                'created_at' => $n->created_at,
            ]);

        return view('admin.notifications', compact('stats', 'recent'));
    }

    // Admin: мэдэгдэл илгээх
    public function adminSend(Request $request)
    {
        $request->validate([
            'title'      => 'required|string|max:100',
            'message'    => 'required|string|max:500',
            'target'     => 'required|in:all,students,teachers',
        ]);

        $query = User::query();
        if ($request->target === 'students') $query->where('role', 'student');
        if ($request->target === 'teachers') $query->where('role', 'teacher');

        $users = $query->get();
        $count = 0;
        $data  = json_encode([
            'title'        => $request->title,
            'message'      => $request->message,
            'sender'       => Auth::user()->name,
            'sent_at'      => now()->toDateTimeString(),
        ]);

        foreach ($users as $user) {
            DB::table('notifications')->insert([
                'id'              => Str::uuid(),
                'type'            => 'admin_broadcast',
                'notifiable_type' => 'App\\Models\\User',
                'notifiable_id'   => $user->id,
                'data'            => $data,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
            $count++;
        }

        return back()->with('success', $count . ' хэрэглэгчид мэдэгдэл илгээгдлээ!');
    }
}
