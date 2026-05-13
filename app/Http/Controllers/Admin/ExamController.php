<?php

namespace App\Http\Controllers\Admin;

use App\Models\Exam;
use App\Models\Question;
use App\Models\Subject;
use App\Services\Admin\AdminStatsService;
use Illuminate\Http\Request;

/**
 * Админы шалгалтын удирдлага.
 *
 * Хариуцах хэсэг:
 *   • Шалгалтын CRUD (mock, practice, daily_challenge, topic төрлүүд)
 *   • Mock шалгалтад тодорхой асуулт хавсаргах (use_fixed_questions)
 *   • Идэвх toggle
 */
class ExamController extends BaseAdminController
{
    public function index(Request $request)
    {
        $this->requirePermission('manage_exams');

        $exams = Exam::with('subject')
            ->withCount('sessions')
            ->when($request->subject_id, fn ($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->type,       fn ($q) => $q->where('type', $request->type))
            ->when($request->year,       fn ($q) => $q->where('eyesh_year', $request->year))
            ->when($request->status,     fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->when($request->search,     fn ($q) => $q->where('title_mn', 'like', "%{$request->search}%"))
            ->latest()->paginate(15)->withQueryString();

        $subjects = Subject::all();
        $years    = Exam::where('type', 'mock')->whereNotNull('eyesh_year')
            ->distinct()->orderByDesc('eyesh_year')->pluck('eyesh_year');

        return view('admin.exams.index', compact('exams', 'subjects', 'years'));
    }

    public function create()
    {
        $this->requirePermission('manage_exams');
        $subjects = Subject::with('topics')->get();
        return view('admin.exams.create', compact('subjects'));
    }

    public function store(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_exams');

        $rules = [
            'title_mn'         => 'required|string|max:200',
            'subject_id'       => 'nullable|exists:subjects,id',
            'type'             => 'required|in:mock,practice,daily_challenge,topic',
            'duration_minutes' => 'required|integer|min:5|max:300',
            'total_questions'  => 'required|integer|min:1|max:100',
            'passing_score'    => 'required|integer|min:0|max:100',
            'cover_image'      => 'nullable|image|max:5120',
        ];

        if ($request->type === 'mock') {
            $rules['eyesh_year'] = 'required|integer|min:2000|max:2030';
            $rules['subject_id'] = 'required|exists:subjects,id';
        }
        $request->validate($rules);

        $coverPath = $request->hasFile('cover_image')
            ? $request->file('cover_image')->store('exam-covers', 'public')
            : null;

        $exam = Exam::create([
            'title'               => $request->title ?? $request->title_mn,
            'title_mn'            => $request->title_mn,
            'description'         => $request->description,
            'cover_image'         => $coverPath,
            'subject_id'          => $request->subject_id,
            'type'                => $request->type,
            'eyesh_year'          => $request->type === 'mock' ? $request->eyesh_year : null,
            'use_fixed_questions' => $request->boolean('use_fixed_questions'),
            'difficulty'          => $request->difficulty ?? 'mixed',
            'duration_minutes'    => $request->duration_minutes,
            'total_questions'     => $request->total_questions,
            'passing_score'       => $request->passing_score,
            'tags'                => $request->tags,
            'available_from'      => $request->available_from,
            'available_until'     => $request->available_until,
            'is_free'             => $request->boolean('is_free', $request->type !== 'mock'),
            'free_attempts'       => $request->free_attempts ?: null,
            'is_random'           => $request->boolean('is_random', true),
            'show_answers_after'  => $request->boolean('show_answers_after', true),
            'is_active'           => $request->boolean('is_active', true),
        ]);

        $this->audit('exam.created', $exam, ['type' => $exam->type]);
        $stats->flush();

        if ($exam->type === 'mock' && $exam->use_fixed_questions) {
            return redirect()->route('admin.exams.mock-questions', $exam)
                ->with('success', 'Mock шалгалт үүсгэгдлээ. Одоо асуулт нэмнэ үү.');
        }
        return redirect()->route('admin.exams.index')->with('success', 'Шалгалт үүсгэгдлээ!');
    }

    public function edit(Exam $exam)
    {
        $this->requirePermission('manage_exams');
        $subjects = Subject::all();
        return view('admin.exams.create', compact('exam', 'subjects'));
    }

    public function update(Request $request, Exam $exam, AdminStatsService $stats)
    {
        $this->requirePermission('manage_exams');

        $data = $request->only([
            'title_mn', 'title', 'description', 'subject_id', 'type',
            'difficulty', 'duration_minutes', 'total_questions',
            'passing_score', 'tags', 'free_attempts',
            'available_from', 'available_until',
        ]);

        if ($exam->type === 'mock') {
            $data['eyesh_year']          = $request->eyesh_year;
            $data['use_fixed_questions'] = $request->boolean('use_fixed_questions');
        }
        $data['is_free']            = $request->boolean('is_free');
        $data['is_random']          = $request->boolean('is_random');
        $data['show_answers_after'] = $request->boolean('show_answers_after');
        $data['is_active']          = $request->boolean('is_active');
        $data['title']              = $data['title_mn'];

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('exam-covers', 'public');
        }

        $exam->update($data);
        $this->audit('exam.updated', $exam);
        $stats->flush();

        return redirect()->route('admin.exams.index')->with('success', 'Шалгалт шинэчлэгдлээ!');
    }

    public function toggle(Exam $exam, AdminStatsService $stats)
    {
        $this->requirePermission('manage_exams');
        $exam->update(['is_active' => !$exam->is_active]);
        $this->audit($exam->is_active ? 'exam.activated' : 'exam.deactivated', $exam);
        $stats->flush();
        return back()->with('success', 'Шалгалтын статус өөрчлөгдлөө.');
    }

    /** Шалгалт устгах (sessions байхгүй үед). */
    public function destroy(Exam $exam, AdminStatsService $stats)
    {
        $this->requirePermission('manage_exams');
        if ($exam->sessions()->exists()) {
            return back()->with('error', 'Энэ шалгалт сесстэй учир устгах боломжгүй. Идэвхгүй болго.');
        }
        $exam->delete();
        $this->audit('exam.deleted', null, ['exam_id' => $exam->id, 'title' => $exam->title_mn], 'warning');
        $stats->flush();
        return redirect()->route('admin.exams.index')->with('success', 'Шалгалт устгагдлаа.');
    }

    // ════════════════════════════════════════════════════════
    //  MOCK ШАЛГАЛТЫН АСУУЛТ
    // ════════════════════════════════════════════════════════

    public function mockQuestions(Exam $exam)
    {
        $this->requirePermission('manage_exams');
        abort_if($exam->type !== 'mock', 404);

        $exam->load('questions.answers', 'subject');

        $available = Question::where('source', 'eyesh_archive')
            ->where('subject_id', $exam->subject_id)
            ->where('is_active', true)
            ->where('review_status', 'approved')
            ->when($exam->eyesh_year, fn ($q) => $q->where('year', $exam->eyesh_year))
            ->whereNotIn('id', $exam->questions->pluck('id'))
            ->with('answers')
            ->get();

        return view('admin.mock.questions', compact('exam', 'available'));
    }

    public function attachMockQuestion(Request $request, Exam $exam)
    {
        $this->requirePermission('manage_exams');
        abort_if($exam->type !== 'mock', 404);

        $request->validate([
            'question_ids'   => 'required|array',
            'question_ids.*' => 'integer|exists:questions,id',
        ]);

        $maxOrder = $exam->questions()->max('exam_questions.order') ?? 0;
        foreach ($request->question_ids as $i => $qid) {
            $exam->questions()->syncWithoutDetaching([
                $qid => ['order' => $maxOrder + $i + 1],
            ]);
        }

        $exam->update(['total_questions' => $exam->questions()->count()]);
        $this->audit('exam.mock_questions_attached', $exam, ['count' => count($request->question_ids)]);

        return back()->with('success', count($request->question_ids) . ' асуулт нэмэгдлээ.');
    }

    public function detachMockQuestion(Exam $exam, Question $question)
    {
        $this->requirePermission('manage_exams');
        abort_if($exam->type !== 'mock', 404);

        $exam->questions()->detach($question->id);
        $exam->update(['total_questions' => $exam->questions()->count()]);

        return back()->with('success', 'Асуулт хасагдлаа.');
    }
}
