<?php

namespace App\Http\Controllers\Admin;

use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Topic;
use App\Services\Admin\AdminStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Админы хичээлийн (lesson) удирдлага.
 * Видео, PDF, текст хичээл — premium шинж чанартай.
 */
class LessonController extends BaseAdminController
{
    public function index(Request $request)
    {
        $this->requirePermission('manage_lessons');

        $lessons = Lesson::with('subject', 'topic')
            ->when($request->subject_id, fn ($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->type,       fn ($q) => $q->where('type', $request->type))
            ->when($request->status,     fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->when($request->search,     fn ($q) => $q->where('title_mn', 'like', "%{$request->search}%"))
            ->latest()->paginate(20)->withQueryString();

        $subjects = Subject::all();
        return view('admin.lessons.index', compact('lessons', 'subjects'));
    }

    public function create()
    {
        $this->requirePermission('manage_lessons');
        return view('admin.lessons.create', [
            'subjects' => Subject::with('topics')->get(),
            'topics'   => Topic::all(),
        ]);
    }

    public function store(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_lessons');
        $request->validate([
            'title_mn'   => 'required|string|max:200',
            'subject_id' => 'required|exists:subjects,id',
            'type'       => 'required|in:video,pdf,text',
            'file'       => 'nullable|file|max:51200',
        ]);

        $filePath = $request->hasFile('file')
            ? $request->file('file')->store('lessons', 'public')
            : null;

        $lesson = Lesson::create([
            'title_mn'         => $request->title_mn,
            'title'            => $request->title ?? $request->title_mn,
            'description'      => $request->description,
            'subject_id'       => $request->subject_id,
            'topic_id'         => $request->topic_id,
            'type'             => $request->type,
            'video_url'        => $request->video_url,
            'file_path'        => $filePath,
            'duration_minutes' => $request->duration_minutes,
            'is_premium'       => $request->boolean('is_premium'),
            'is_active'        => $request->boolean('is_active', true),
        ]);

        $this->audit('lesson.created', $lesson);
        $stats->flush();
        return redirect()->route('admin.lessons.index')->with('success', 'Хичээл нэмэгдлээ!');
    }

    public function edit(Lesson $lesson)
    {
        $this->requirePermission('manage_lessons');
        return view('admin.lessons.create', [
            'lesson'   => $lesson,
            'subjects' => Subject::with('topics')->get(),
            'topics'   => Topic::all(),
        ]);
    }

    public function update(Request $request, Lesson $lesson, AdminStatsService $stats)
    {
        $this->requirePermission('manage_lessons');
        $data = $request->only([
            'title_mn', 'title', 'description', 'subject_id', 'topic_id',
            'type', 'video_url', 'duration_minutes', 'sort_order',
        ]);
        $data['is_premium'] = $request->boolean('is_premium');
        $data['is_active']  = $request->boolean('is_active', true);

        if ($request->hasFile('file')) {
            if ($lesson->file_path) Storage::disk('public')->delete($lesson->file_path);
            $data['file_path'] = $request->file('file')->store('lessons', 'public');
        }

        $lesson->update($data);
        $this->audit('lesson.updated', $lesson);
        $stats->flush();
        return redirect()->route('admin.lessons.index')->with('success', 'Хичээл шинэчлэгдлээ!');
    }

    public function destroy(Lesson $lesson, AdminStatsService $stats)
    {
        $this->requirePermission('manage_lessons');
        if ($lesson->file_path) Storage::disk('public')->delete($lesson->file_path);
        $lesson->delete();
        $this->audit('lesson.deleted', null, ['lesson_id' => $lesson->id, 'title' => $lesson->title_mn], 'warning');
        $stats->flush();
        return back()->with('success', 'Хичээл устгагдлаа.');
    }

    public function toggle(Lesson $lesson, AdminStatsService $stats)
    {
        $this->requirePermission('manage_lessons');
        $lesson->update(['is_active' => !$lesson->is_active]);
        $stats->flush();
        return back()->with('success', 'Хичээлийн статус өөрчлөгдлөө.');
    }
}
