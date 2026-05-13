<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Requests\Teacher\StoreQuestionRequest;
use App\Models\Question;
use App\Models\Subject;
use App\Services\Teacher\QuestionImportService;
use Illuminate\Http\Request;

/**
 * Багшийн асуултын удирдлага.
 *
 *   • Багш өөрийн нэмсэн асуултыг л харж засна (Policy ашиглана).
 *   • Draft статус нэмэгдсэн — багш бичээд хадгалсаар л байж, нийтлэхгүй байж болно.
 *   • CSV импорт нь Service-д хувирлсан.
 */
class QuestionController extends BaseTeacherController
{
    public function index(Request $request)
    {
        $questions = Question::with('subject', 'topic')
            ->where('created_by', $this->uid())
            ->when($request->subject_id, fn ($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->status,     fn ($q) => $q->where('status', $request->status))
            ->when($request->difficulty, fn ($q) => $q->where('difficulty', $request->difficulty))
            ->when($request->q, fn ($q) => $q->where('body', 'like', "%{$request->q}%"))
            ->latest()->paginate(20)->withQueryString();

        $subjects = Subject::orderBy('name_mn')->get();
        $counts   = [
            'all'       => Question::where('created_by', $this->uid())->count(),
            'draft'     => Question::where('created_by', $this->uid())->where('status', 'draft')->count(),
            'published' => Question::where('created_by', $this->uid())->where('status', 'published')->count(),
            'archived'  => Question::where('created_by', $this->uid())->where('status', 'archived')->count(),
        ];

        return view('teacher.content.questions-index', compact('questions', 'subjects', 'counts'));
    }

    public function create()
    {
        $subjects = Subject::with('topics')->orderBy('name_mn')->get();
        return view('teacher.content.questions-create', compact('subjects'));
    }

    public function store(StoreQuestionRequest $request)
    {
        $question = Question::create([
            'body'         => $request->body,
            'subject_id'   => $request->subject_id,
            'topic_id'     => $request->topic_id,
            'difficulty'   => $request->difficulty,
            'explanation'  => $request->explanation,
            'is_active'    => true,
            'status'       => $request->status,
            'published_at' => $request->status === 'published' ? now() : null,
            'created_by'   => $this->uid(),
        ]);

        foreach ($request->answers as $ans) {
            $question->answers()->create([
                'label'      => $ans['label'],
                'body'       => $ans['body'],
                'is_correct' => !empty($ans['is_correct']),
            ]);
        }

        $this->flushStats();

        $msg = $request->status === 'draft'
            ? 'Асуулт ноорог болж хадгалагдлаа.'
            : 'Асуулт нэмэгдэж нийтлэгдлээ!';
        return redirect()->route('teacher.questions.index')->with('success', $msg);
    }

    public function edit(Question $question)
    {
        $this->authorize('update', $question);
        $subjects = Subject::with('topics')->orderBy('name_mn')->get();
        $question->load('answers');
        return view('teacher.content.questions-create', compact('question', 'subjects'));
    }

    public function update(StoreQuestionRequest $request, Question $question)
    {
        $this->authorize('update', $question);

        $wasPublished = $question->status === 'published';

        $question->update([
            'body'         => $request->body,
            'subject_id'   => $request->subject_id,
            'topic_id'     => $request->topic_id,
            'difficulty'   => $request->difficulty,
            'explanation'  => $request->explanation,
            'status'       => $request->status,
            'published_at' => $request->status === 'published'
                              ? ($question->published_at ?? now())
                              : null,
        ]);

        // Хариултыг шинэчлэх
        $question->answers()->delete();
        foreach ($request->answers as $ans) {
            $question->answers()->create([
                'label'      => $ans['label'],
                'body'       => $ans['body'],
                'is_correct' => !empty($ans['is_correct']),
            ]);
        }

        return redirect()->route('teacher.questions.index')->with('success', 'Асуулт шинэчлэгдлээ.');
    }

    public function destroy(Question $question)
    {
        $this->authorize('delete', $question);
        $question->delete();
        $this->flushStats();
        return back()->with('success', 'Асуулт устгагдлаа.');
    }

    /** Draft → Published болгох. */
    public function publish(Question $question)
    {
        $this->authorize('update', $question);
        $question->update([
            'status'       => 'published',
            'published_at' => now(),
        ]);
        return back()->with('success', 'Асуулт нийтлэгдлээ.');
    }

    /** Published → Archived болгох. */
    public function archive(Question $question)
    {
        $this->authorize('update', $question);
        $question->update(['status' => 'archived']);
        return back()->with('success', 'Асуулт архивлагдлаа.');
    }

    // ═══════════════════════════════════════════════════════════
    //  CSV IMPORT — Service-д хувирлсан
    // ═══════════════════════════════════════════════════════════

    public function importForm()
    {
        return view('teacher.content.questions-import');
    }

    public function import(Request $request, QuestionImportService $importer)
    {
        $request->validate([
            'file'   => 'required|mimes:csv,txt|max:20480',
            'source' => 'required|in:eyesh_archive,practice',
        ]);

        $result = $importer->import($request->file('file'), $request->source);

        $this->flushStats();

        $msg = "{$result['imported']} асуулт амжилттай импортлогдлоо.";
        if (!empty($result['errors'])) {
            $msg .= ' ' . count($result['errors']) . ' мөрт алдаа гарлаа.';
            session(['import_errors' => $result['errors']]);
        }

        return redirect()->route('teacher.questions.index')->with('success', $msg);
    }

    public function downloadTemplate()
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="question_template.csv"',
        ];
        $callback = function () {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, [
                'хичээл', 'сэдэв', 'асуулт',
                'A', 'B', 'C', 'D', 'E',
                'зөв(A-E)', 'тайлбар', 'хүндрэл', 'жил(ЭЕШ-д заавал)',
            ]);
            fputcsv($f, [
                'Математик', 'Тэгшитгэл', '2x + 6 = 10, x = ?',
                '1', '2', '3', '4', '5',
                'B', '2x=4 тул x=2', 'easy', '2023',
            ]);
            fputcsv($f, [
                'Физик', 'Механик', 'g = ?',
                '9.8 м/с²', '10', '8.9', '11', '',
                'A', '', 'easy', '',
            ]);
            fclose($f);
        };
        return response()->stream($callback, 200, $headers);
    }
}
