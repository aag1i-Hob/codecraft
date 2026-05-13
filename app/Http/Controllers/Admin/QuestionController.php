<?php

namespace App\Http\Controllers\Admin;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Services\Admin\AdminStatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Админы асуултын удирдлага.
 *
 * Хариуцах хэсэг:
 *   • Асуултын CRUD (eyesh_archive болон practice source-той)
 *   • Bulk үйлдэл (activate / deactivate / delete)
 *   • CSV импорт болон template татах
 *   • Review queue (pending → approved / rejected)
 */
class QuestionController extends BaseAdminController
{
    // ════════════════════════════════════════════════════════
    //  ЖАГСААЛТ + ШҮҮЛТ
    // ════════════════════════════════════════════════════════

    public function index(Request $request)
    {
        $this->requirePermission('manage_questions');

        $questions = Question::with('subject', 'topic', 'answers')
            ->when($request->subject_id, fn ($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->difficulty,  fn ($q) => $q->where('difficulty', $request->difficulty))
            ->when($request->source,      fn ($q) => $q->where('source', $request->source))
            ->when($request->year,        fn ($q) => $q->where('year', $request->year))
            ->when($request->status,      fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->when($request->review,      fn ($q) => $q->where('review_status', $request->review))
            ->when($request->search,      fn ($q) => $q->where('body', 'like', "%{$request->search}%"))
            ->latest()->paginate(30)->withQueryString();

        $subjects = Subject::withCount('questions')
            ->withCount(['questions as eyesh_count'    => fn ($q) => $q->where('source', 'eyesh_archive')])
            ->withCount(['questions as practice_count' => fn ($q) => $q->where('source', 'practice')])
            ->get();

        $years = Question::where('source', 'eyesh_archive')
            ->whereNotNull('year')
            ->distinct()->orderByDesc('year')->pluck('year');

        return view('admin.questions.index', compact('questions', 'subjects', 'years'));
    }

    // ════════════════════════════════════════════════════════
    //  ҮҮСГЭХ / ЗАСАХ
    // ════════════════════════════════════════════════════════

    public function create()
    {
        $this->requirePermission('manage_questions');
        $subjects = Subject::with('topics')->get();
        return view('admin.questions.create', compact('subjects'));
    }

    public function store(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_questions');

        $validated = $this->validateQuestion($request);

        DB::transaction(function () use ($request, $validated) {
            $videoPath = $this->resolveVideoPath($request);

            $question = Question::create([
                'subject_id'  => $validated['subject_id'],
                'topic_id'    => $validated['topic_id'] ?? null,
                'source'      => $validated['source'],
                'year'        => $request->year,
                'body'        => $validated['body'],
                'difficulty'  => $validated['difficulty'],
                'explanation' => $validated['explanation'] ?? null,
                'image_path'  => $request->hasFile('image')
                    ? $request->file('image')->store('questions', 'public') : null,
                'audio_path'  => $request->hasFile('audio')
                    ? $request->file('audio')->store('questions/audio', 'public') : null,
                'video_path'  => $videoPath,
                'is_active'   => true,
                'created_by'  => auth()->id(),
                // Админ үүсгэсэн асуулт нь шууд approved
                'review_status' => 'approved',
            ]);

            $this->saveAnswers($question, $validated['answers'], $validated['correct_answer']);

            $this->audit('question.created', $question, ['source' => $question->source]);
        });

        $stats->flush();
        return redirect()->route('admin.questions.index')->with('success', 'Асуулт нэмэгдлээ!');
    }

    public function edit(Question $question)
    {
        $this->requirePermission('manage_questions');
        $subjects = Subject::with('topics')->get();
        $question->load('answers');
        return view('admin.questions.create', compact('question', 'subjects'));
    }

    public function update(Request $request, Question $question, AdminStatsService $stats)
    {
        $this->requirePermission('manage_questions');

        $validated = $this->validateQuestion($request, isUpdate: true);

        DB::transaction(function () use ($request, $question, $validated) {
            $data = [
                'body'        => $validated['body'],
                'difficulty'  => $validated['difficulty'],
                'source'      => $validated['source'],
                'year'        => $request->year,
                'subject_id'  => $validated['subject_id'],
                'topic_id'    => $request->topic_id,
                'explanation' => $request->explanation,
            ];

            $data = array_merge($data, $this->resolveMediaUpdate($request, $question));
            $question->update($data);

            $question->answers()->delete();
            $this->saveAnswers($question, $validated['answers'], $validated['correct_answer']);

            $this->audit('question.updated', $question);
        });

        $stats->flush();
        return redirect()->route('admin.questions.index')->with('success', 'Асуулт шинэчлэгдлээ!');
    }

    public function destroy(Question $question, AdminStatsService $stats)
    {
        $this->requirePermission('manage_questions');
        $question->update(['is_active' => false]);
        $this->audit('question.deactivated', $question);
        $stats->flush();
        return back()->with('success', 'Асуулт идэвхгүй болгогдлоо.');
    }

    public function bulk(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_questions');
        $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer|exists:questions,id',
        ]);

        match ($request->action) {
            'activate'   => Question::whereIn('id', $request->ids)->update(['is_active' => true]),
            'deactivate' => Question::whereIn('id', $request->ids)->update(['is_active' => false]),
            'delete'     => Question::whereIn('id', $request->ids)->delete(),
        };

        $this->audit("question.bulk_{$request->action}", null, ['count' => count($request->ids)]);
        $stats->flush();

        $label = match ($request->action) {
            'activate'   => 'идэвхжүүлэгдлээ',
            'deactivate' => 'идэвхгүй болгогдлоо',
            'delete'     => 'устгагдлаа',
        };
        return back()->with('success', count($request->ids) . ' асуулт ' . $label . '.');
    }

    // ════════════════════════════════════════════════════════
    //  CSV ИМПОРТ
    // ════════════════════════════════════════════════════════

    public function importForm()
    {
        $this->requirePermission('manage_questions');
        return view('admin.questions.import');
    }

    public function import(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('manage_questions');
        $request->validate([
            'file'   => 'required|mimes:csv,txt|max:20480',
            'source' => 'required|in:eyesh_archive,practice',
        ]);

        $source   = $request->source;
        $handle   = fopen($request->file('file')->getPathname(), 'r');
        fgetcsv($handle); // header мөрийг алгасах
        $imported = 0;
        $errors   = [];
        $rowNum   = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (count($row) < 8) {
                    $errors[] = "{$rowNum}-р мөр: Багана дутуу (" . count($row) . "/8)";
                    continue;
                }

                [$subjectName, $topicName, $body, $ansA, $ansB, $ansC, $ansD, $ansE] = array_pad($row, 8, '');
                $correct     = $row[8] ?? '';
                $explanation = $row[9] ?? null;
                $difficulty  = isset($row[10]) && in_array(trim($row[10]), ['easy', 'medium', 'hard'])
                    ? trim($row[10]) : 'medium';
                $year = isset($row[11]) && is_numeric(trim($row[11])) ? (int) trim($row[11]) : null;

                if ($source === 'eyesh_archive' && !$year) {
                    $errors[] = "{$rowNum}-р мөр: ЭЕШ архивд жил заавал (11-р багана)";
                    continue;
                }

                $subject = Subject::where('name_mn', trim($subjectName))
                    ->orWhere('name', trim($subjectName))->first();

                if (!$subject) {
                    $errors[] = "{$rowNum}-р мөр: \"" . trim($subjectName) . "\" хичээл олдсонгүй";
                    continue;
                }

                $topic = null;
                if (!empty(trim($topicName))) {
                    $topicName = trim($topicName);
                    $topic = Topic::firstOrCreate(
                        ['subject_id' => $subject->id, 'name_mn' => $topicName],
                        ['name' => $topicName, 'slug' => Str::slug($topicName) ?: 'topic-' . Str::random(6)]
                    );
                }

                $question = Question::create([
                    'subject_id'    => $subject->id,
                    'topic_id'      => $topic?->id,
                    'source'        => $source,
                    'year'          => $year,
                    'body'          => trim($body),
                    'difficulty'    => $difficulty,
                    'explanation'   => trim($explanation ?? ''),
                    'is_active'     => true,
                    'created_by'    => auth()->id(),
                    'review_status' => 'approved',
                ]);

                $labels  = ['A', 'B', 'C', 'D'];
                $answers = [trim($ansA), trim($ansB), trim($ansC), trim($ansD)];
                $correctLabel = strtoupper(trim($correct));

                foreach ($answers as $j => $ansBody) {
                    if (empty($ansBody)) continue;
                    Answer::create([
                        'question_id' => $question->id,
                        'label'       => $labels[$j],
                        'body'        => $ansBody,
                        'is_correct'  => $labels[$j] === $correctLabel,
                    ]);
                }
                $imported++;
            }
            DB::commit();
            $this->audit('question.imported', null, ['count' => $imported, 'source' => $source]);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Импорт алдаа: ' . $e->getMessage());
        } finally {
            fclose($handle);
        }

        $stats->flush();
        $msg = "{$imported} асуулт ({$source}) амжилттай импортлогдлоо.";
        if ($errors) $msg .= ' ' . count($errors) . ' мөрт алдаа.';
        session(['import_errors' => $errors]);

        return redirect()->route('admin.questions.index')->with('success', $msg);
    }

    public function template()
    {
        $this->requirePermission('manage_questions');
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template.csv"',
        ];
        $callback = function () {
            $f = fopen('php://output', 'w');
            fprintf($f, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($f, ['хичээл', 'сэдэв', 'асуулт', 'A', 'B', 'C', 'D', 'E', 'зөв(A-E)', 'тайлбар', 'хүндрэл', 'жил(ЭЕШ-д заавал)']);
            fputcsv($f, ['Математик', 'Тэгшитгэл', '2x + 6 = 10, x = ?', '1', '2', '3', '4', '5', 'B', '2x=4 тул x=2', 'easy', '2023']);
            fputcsv($f, ['Физик', 'Механик', 'g = ?', '9.8 м/с²', '10', '8.9', '11', '', 'A', '', 'easy', '']);
            fclose($f);
        };
        return response()->stream($callback, 200, $headers);
    }

    // ════════════════════════════════════════════════════════
    //  REVIEW WORKFLOW
    // ════════════════════════════════════════════════════════

    public function reviewQueue(Request $request)
    {
        $this->requirePermission('review_questions');

        $pending = Question::with('subject', 'topic', 'answers', 'createdBy')
            ->where('review_status', 'pending')
            ->when($request->subject_id, fn ($q) => $q->where('subject_id', $request->subject_id))
            ->when($request->source,     fn ($q) => $q->where('source', $request->source))
            ->latest()->paginate(20)->withQueryString();

        $stats = [
            'pending'         => Question::where('review_status', 'pending')->count(),
            'approved'        => Question::where('review_status', 'approved')->count(),
            'rejected'        => Question::where('review_status', 'rejected')->count(),
            'ai_pending'      => Question::where('review_status', 'pending')->where('is_ai_generated', true)->count(),
            'teacher_pending' => Question::where('review_status', 'pending')->where('is_ai_generated', false)->count(),
        ];

        $subjects = Subject::all();
        return view('admin.questions.review', compact('pending', 'stats', 'subjects'));
    }

    public function approve(Request $request, Question $question, AdminStatsService $stats)
    {
        $this->requirePermission('review_questions');
        $question->update([
            'review_status' => 'approved',
            'review_notes'  => $request->notes,
            'reviewed_by'   => auth()->id(),
            'reviewed_at'   => now(),
            'is_active'     => true,
        ]);
        $this->audit('question.approved', $question);
        $stats->flush();
        return back()->with('success', 'Асуулт баталгаажлаа!');
    }

    public function reject(Request $request, Question $question, AdminStatsService $stats)
    {
        $this->requirePermission('review_questions');
        $request->validate(['notes' => 'required|string|max:500']);
        $question->update([
            'review_status' => 'rejected',
            'review_notes'  => $request->notes,
            'reviewed_by'   => auth()->id(),
            'reviewed_at'   => now(),
            'is_active'     => false,
        ]);
        $this->audit('question.rejected', $question, ['reason' => $request->notes], 'warning');
        $stats->flush();
        return back()->with('success', 'Асуулт татгалзагдлаа.');
    }

    public function bulkReview(Request $request, AdminStatsService $stats)
    {
        $this->requirePermission('review_questions');
        $request->validate([
            'action' => 'required|in:approve,reject',
            'ids'    => 'required|array|min:1',
            'ids.*'  => 'integer|exists:questions,id',
        ]);

        $update = [
            'review_status' => $request->action === 'approve' ? 'approved' : 'rejected',
            'reviewed_by'   => auth()->id(),
            'reviewed_at'   => now(),
            'is_active'     => $request->action === 'approve',
        ];
        Question::whereIn('id', $request->ids)->update($update);
        $this->audit("question.bulk_{$request->action}", null, ['count' => count($request->ids)]);
        $stats->flush();

        $label = $request->action === 'approve' ? 'баталгаажлаа' : 'татгалзагдлаа';
        return back()->with('success', count($request->ids) . ' асуулт ' . $label . '.');
    }

    // ════════════════════════════════════════════════════════
    //  PRIVATE HELPERS
    // ════════════════════════════════════════════════════════

    private function validateQuestion(Request $request, bool $isUpdate = false): array
    {
        $rules = [
            'subject_id'     => 'required|exists:subjects,id',
            'topic_id'       => 'nullable|exists:topics,id',
            'source'         => 'required|in:eyesh_archive,practice',
            'body'           => 'required|string|min:5',
            'difficulty'     => 'required|in:easy,medium,hard',
            'explanation'    => 'nullable|string',
            'image'          => 'nullable|image|max:5120',
            'audio'          => 'nullable|mimes:mp3,wav,ogg,m4a|max:20480',
            'video'          => 'nullable|mimes:mp4,mov,avi,webm|max:51200',
            'video_url'      => 'nullable|url|max:500',
            'correct_answer' => 'required|in:A,B,C,D,E',
            'answers'        => 'required|array|min:2|max:5',
            'answers.*.body' => 'required|string|max:1000',
            'year'           => 'nullable|integer|min:2000|max:2030',
        ];
        $validated = $request->validate($rules);

        if ($validated['source'] === 'eyesh_archive') {
            $request->validate(['year' => 'required|integer|min:2000|max:2030']);
        }
        return $validated;
    }

    private function resolveVideoPath(Request $request): ?string
    {
        if ($request->hasFile('video')) {
            return $request->file('video')->store('questions/videos', 'public');
        }
        if ($request->filled('video_url')) {
            return $request->video_url;
        }
        return null;
    }

    private function resolveMediaUpdate(Request $request, Question $question): array
    {
        $data = [];

        // Зураг
        if ($request->hasFile('image')) {
            if ($question->image_path) Storage::disk('public')->delete($question->image_path);
            $data['image_path'] = $request->file('image')->store('questions', 'public');
        } elseif ($request->remove_image) {
            if ($question->image_path) Storage::disk('public')->delete($question->image_path);
            $data['image_path'] = null;
        }

        // Аудио
        if ($request->hasFile('audio')) {
            if ($question->audio_path) Storage::disk('public')->delete($question->audio_path);
            $data['audio_path'] = $request->file('audio')->store('questions/audio', 'public');
        } elseif ($request->remove_audio) {
            if ($question->audio_path) Storage::disk('public')->delete($question->audio_path);
            $data['audio_path'] = null;
        }

        // Видео
        if ($request->hasFile('video')) {
            if ($question->video_path && !str_starts_with($question->video_path, 'http')) {
                Storage::disk('public')->delete($question->video_path);
            }
            $data['video_path'] = $request->file('video')->store('questions/videos', 'public');
        } elseif ($request->filled('video_url')) {
            $data['video_path'] = $request->video_url;
        } elseif ($request->remove_video) {
            if ($question->video_path && !str_starts_with($question->video_path, 'http')) {
                Storage::disk('public')->delete($question->video_path);
            }
            $data['video_path'] = null;
        }
        return $data;
    }

    private function saveAnswers(Question $question, array $answers, string $correctLabel): void
    {
        $labels = ['A', 'B', 'C', 'D', 'E'];
        foreach ($answers as $i => $a) {
            Answer::create([
                'question_id' => $question->id,
                'label'       => $labels[$i],
                'body'        => $a['body'],
                'is_correct'  => $labels[$i] === $correctLabel,
            ]);
        }
    }
}
