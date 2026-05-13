<?php

namespace App\Services\AI;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Subject;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * AI асуулт үүсгэх — нэгдсэн логик.
 *
 * Өмнө нь TeacherController-д хоёр өөр method (aiGenerateExamQuestions,
 * aiGenerateQuestions/aiSaveQuestions) ижил функцийг 2 хувилбараар хийдэг
 * байсныг нэгтгэсэн.
 */
class AIQuestionGeneratorService
{
    public function __construct(
        private readonly OpenAIService $ai
    ) {}

    /**
     * Сэдэв тус бүрээр асуулт үүсгэнэ.
     *
     * @param  string  $subject     Хичээлийн нэр (Mongolian)
     * @param  array   $topics      [['name' => 'Тэгшитгэл', 'count' => 5], ...]
     * @param  string  $difficulty  easy|medium|hard
     * @return array              Үүсгэсэн асуултын массив
     */
    public function generate(string $subject, array $topics, string $difficulty = 'medium'): array
    {
        $diffLabel = $this->difficultyLabel($difficulty);
        $all       = [];

        foreach ($topics as $topic) {
            $topicName = $topic['name'] ?? '';
            $count     = (int) ($topic['count'] ?? 5);
            if ($count <= 0 || $count > 20) continue;

            $generated = $this->generateForTopic($subject, $topicName, $count, $diffLabel);
            $all       = array_merge($all, $generated);
        }

        return $all;
    }

    /** Үүсгэсэн асуултуудыг өгөгдлийн сан руу хадгална. */
    public function save(array $questions, ?string $subjectName, string $difficulty = 'medium'): int
    {
        $subject = $subjectName
            ? Subject::where('name_mn', $subjectName)->orWhere('name', $subjectName)->first()
            : null;

        $saved    = 0;
        $labelMap = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4];

        foreach ($questions as $q) {
            try {
                $opts       = $q['options']  ?? [];
                $answerKey  = strtoupper(trim($q['answer'] ?? 'A'))[0] ?? 'A';
                $correctIdx = $labelMap[$answerKey] ?? 0;

                $question = Question::create([
                    'body'        => $q['question'] ?? '',
                    'explanation' => $q['explanation'] ?? null,
                    'subject_id'  => $subject?->id,
                    'difficulty'  => $difficulty,
                    'type'        => 'mcq',
                    'is_active'   => true,
                    'status'      => 'draft', // Багш AI-аар үүсгэхэд эхлээд draft
                    'created_by'  => Auth::id(),
                ]);

                foreach ($opts as $i => $opt) {
                    Answer::create([
                        'question_id' => $question->id,
                        'label'       => chr(65 + $i),
                        'body'        => preg_replace('/^[A-E][.)]\s*/', '', $opt),
                        'is_correct'  => $i === $correctIdx,
                    ]);
                }
                $saved++;
            } catch (\Throwable $e) {
                Log::warning('AI question save failed', ['error' => $e->getMessage(), 'q' => $q]);
            }
        }

        return $saved;
    }

    private function generateForTopic(string $subject, string $topicName, int $count, string $diffLabel): array
    {
        $prompt = "ЭЕШ шалгалтын хэлбэрт {$subject} хичээлийн \"{$topicName}\" сэдвээр "
                . "{$count} ширхэг {$diffLabel} түвшний дөрвөн сонголттой асуулт гарга. "
                . 'JSON массив форматтай буцаа: '
                . '[{"question":"...","options":["A) ...","B) ...","C) ...","D) ...","E) ..."],'
                . '"answer":"A","explanation":"...","topic":"' . $topicName . '"}]. '
                . "ЗӨВХӨН JSON массив буцаа, бусад тайлбар бичихгүй.";

        try {
            $raw = $this->ai->chat(
                [['role' => 'user', 'content' => $prompt]],
                'Та ЭЕШ-ийн мэргэжилтэн асуулт зохиогч.'
            );
            return $this->parseJson($raw);
        } catch (\Throwable $e) {
            Log::warning('AI question generation failed', [
                'subject' => $subject, 'topic' => $topicName,
                'error'   => $e->getMessage(),
            ]);
            return [];
        }
    }

    private function parseJson(string $raw): array
    {
        $cleaned = trim(preg_replace('/```json|```/i', '', $raw));
        $start   = strpos($cleaned, '[');
        $end     = strrpos($cleaned, ']');
        if ($start === false || $end === false) return [];

        $json = substr($cleaned, $start, $end - $start + 1);
        $arr  = json_decode($json, true);
        return is_array($arr) ? $arr : [];
    }

    private function difficultyLabel(string $diff): string
    {
        return match ($diff) {
            'easy'   => 'хялбар',
            'medium' => 'дунд',
            'hard'   => 'хэцүү',
            default  => 'дунд',
        };
    }
}
