<?php
namespace App\Http\Controllers;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LessonController extends Controller
{
    public function index(Request $request)
    {
        $subjects = Subject::where('is_active', true)->withCount(['lessons' => fn($q) => $q->where('is_active', true)])->get();

        $lessons = Lesson::where('is_active', true)
            ->with('subject', 'topic')
            ->when($request->subject_id, fn($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when(!Auth::user()->isPremium(), fn($q) => $q->where('is_premium', false))
            ->orderBy('subject_id')->orderBy('sort_order')
            ->paginate(20);

        return view('lessons.index', compact('lessons', 'subjects'));
    }

    public function show(Lesson $lesson)
    {
        if ($lesson->is_premium && !Auth::user()->isPremium()) {
            return redirect()->route('premium.index')->with('error', 'Энэ хичээлийг үзэхийн тулд Premium эрх шаардана.');
        }

        $lesson->increment('views');
        $progress = LessonProgress::firstOrCreate(
            ['user_id' => Auth::id(), 'lesson_id' => $lesson->id],
            ['completed' => false, 'progress_percent' => 0]
        );

        $prev = Lesson::where('subject_id', $lesson->subject_id)->where('sort_order', '<', $lesson->sort_order)->orderByDesc('sort_order')->first();
        $next = Lesson::where('subject_id', $lesson->subject_id)->where('sort_order', '>', $lesson->sort_order)->orderBy('sort_order')->first();

        return view('lessons.show', compact('lesson', 'progress', 'prev', 'next'));
    }

    public function markComplete(Request $request, Lesson $lesson)
    {
        LessonProgress::updateOrCreate(
            ['user_id' => Auth::id(), 'lesson_id' => $lesson->id],
            ['completed' => true, 'progress_percent' => 100, 'last_watched_at' => now()]
        );
        Auth::user()->addXp(5, 'lesson_complete', $lesson);
        return response()->json(['success' => true]);
    }

    public function updateProgress(Request $request, Lesson $lesson)
    {
        $request->validate(['percent' => 'required|integer|min:0|max:100']);
        LessonProgress::updateOrCreate(
            ['user_id' => Auth::id(), 'lesson_id' => $lesson->id],
            ['progress_percent' => $request->percent, 'last_watched_at' => now()]
        );
        return response()->json(['success' => true]);
    }
}
