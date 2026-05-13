<?php

namespace App\Http\Controllers\Teacher;

use App\Models\Classroom;
use App\Models\Subject;
use App\Models\User;
use App\Services\AI\AIQuestionGeneratorService;
use App\Services\AI\AIReportService;
use Illuminate\Http\Request;

/**
 * Багшийн AI-аар ажиллах хэсэг (premium).
 *
 *   • Асуулт үүсгэгч (AI question generator)
 *   • Сурагчийн AI тайлан
 *   • Ангийн AI тайлан
 *
 * Бүх AI логик нь Service-д шилжсэн. Энэ controller нь зөвхөн HTTP layer.
 */
class AIController extends BaseTeacherController
{
    // ─── ASUULT ÜÜSGEKH ────────────────────────────────────────

    public function questionGeneratorPage()
    {
        $this->requirePremium();
        $subjects = Subject::with('topics')->orderBy('name_mn')->get();
        return view('teacher.ai.question-generator', compact('subjects'));
    }

    public function generateQuestions(Request $request, AIQuestionGeneratorService $generator)
    {
        $this->requirePremium();
        $request->validate([
            'subject'         => 'required|string',
            'difficulty'      => 'required|in:easy,medium,hard',
            'topics'          => 'required|array|min:1|max:10',
            'topics.*.name'   => 'required|string|max:100',
            'topics.*.count'  => 'required|integer|min:1|max:20',
        ]);

        $questions = $generator->generate(
            $request->subject,
            $request->topics,
            $request->difficulty
        );

        if (empty($questions)) {
            return response()->json([
                'success' => false,
                'message' => 'Асуулт үүсгэж чадсангүй. Дахин оролдоно уу.',
            ]);
        }

        return response()->json(['success' => true, 'questions' => $questions]);
    }

    public function saveQuestions(Request $request, AIQuestionGeneratorService $generator)
    {
        $this->requirePremium();
        $request->validate([
            'questions'    => 'required|array|min:1',
            'subject_name' => 'nullable|string',
            'difficulty'   => 'nullable|in:easy,medium,hard',
        ]);

        $saved = $generator->save(
            $request->questions,
            $request->subject_name,
            $request->difficulty ?? 'medium'
        );

        $this->flushStats();

        return response()->json([
            'success' => true,
            'saved'   => $saved,
            'message' => "{$saved} асуулт ноорог болж нэмэгдлээ! Хянаад нийтлэх боломжтой.",
        ]);
    }

    // ─── ТАЙЛАН ───────────────────────────────────────────────

    public function reportPage()
    {
        $this->requirePremium();
        $classrooms = Classroom::where('teacher_id', $this->uid())
            ->where('is_active', true)->get();
        return view('teacher.ai.report', compact('classrooms'));
    }

    public function studentReport(User $user, AIReportService $reportService)
    {
        $this->requirePremium();
        abort_unless($user->role === 'student', 404);

        // Тус сурагч багшийн ангид байгаа эсэхийг шалгах
        $classroomIds = $this->stats->classroomIds();
        $exists = \DB::table('classroom_students')
            ->whereIn('classroom_id', $classroomIds)
            ->where('user_id', $user->id)
            ->exists();
        abort_unless($exists, 403);

        $report = $reportService->studentReport($user);

        return response()->json(['success' => true, 'report' => $report]);
    }

    public function classroomReport(Request $request, AIReportService $reportService)
    {
        $this->requirePremium();
        $request->validate(['classroom_id' => 'required|exists:classrooms,id']);

        $classroom = Classroom::where('id', $request->classroom_id)
            ->where('teacher_id', $this->uid())->firstOrFail();

        $report = $reportService->classroomReport($classroom);

        if (isset($report['error'])) {
            return response()->json(['success' => false, 'message' => $report['error']]);
        }

        return response()->json(array_merge(['success' => true], $report));
    }
}
