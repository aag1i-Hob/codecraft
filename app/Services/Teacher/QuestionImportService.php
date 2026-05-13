<?php

namespace App\Services\Teacher;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * CSV-ээс асуулт импортлох логик.
 *
 * Энэ нь өмнө TeacherController-д 100+ мөр код байсан.
 * Багш болон админ хоёулаа дуудаж болно.
 *
 * Хүлээж буй CSV форма (header мөртэй):
 *   subject, topic, body, A, B, C, D, E, correct(A-E), explanation, difficulty, year
 *
 * Эхний 8 багана заавал. Жил нь `eyesh_archive` source-д заавал, бусдад optional.
 */
class QuestionImportService
{
    /** @var string[] */
    private array $errors = [];

    private int $imported = 0;

    /**
     * Импорт хийнэ.
     *
     * @param  UploadedFile  $file
     * @param  string        $source  'eyesh_archive' | 'practice'
     * @param  int|null      $userId  Эзэмшигч (default: auth())
     * @return array{imported: int, errors: array<string>}
     */
    public function import(UploadedFile $file, string $source, ?int $userId = null): array
    {
        $userId        ??= Auth::id();
        $this->errors    = [];
        $this->imported  = 0;

        $handle = fopen($file->getPathname(), 'r');
        if (!$handle) {
            return ['imported' => 0, 'errors' => ['Файл нээгдсэнгүй.']];
        }

        // Header skip
        fgetcsv($handle);
        $rowNum = 1;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                $this->processRow($row, $rowNum, $source, $userId);
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->errors[] = "Импорт зогссон: " . $e->getMessage();
        } finally {
            fclose($handle);
        }

        return ['imported' => $this->imported, 'errors' => $this->errors];
    }

    private function processRow(array $row, int $rowNum, string $source, int $userId): void
    {
        if (count($row) < 8) {
            $this->errors[] = "{$rowNum}-р мөр: багана дутуу (" . count($row) . "/8)";
            return;
        }

        [$subjectName, $topicName, $body, $ansA, $ansB, $ansC, $ansD, $ansE] = array_pad($row, 8, '');
        $correct     = $row[8]  ?? '';
        $explanation = $row[9]  ?? null;
        $difficulty  = isset($row[10]) && in_array(trim($row[10]), ['easy', 'medium', 'hard'])
                       ? trim($row[10]) : 'medium';
        $year        = isset($row[11]) && is_numeric(trim($row[11]))
                       ? (int) trim($row[11]) : null;

        if ($source === 'eyesh_archive' && !$year) {
            $this->errors[] = "{$rowNum}-р мөр: ЭЕШ архивд жил (12-р багана) заавал байна";
            return;
        }

        $subject = Subject::where('name_mn', trim($subjectName))
            ->orWhere('name', trim($subjectName))->first();

        if (!$subject) {
            $this->errors[] = "{$rowNum}-р мөр: \"" . trim($subjectName) . "\" хичээл олдсонгүй";
            return;
        }

        $topic = !empty(trim($topicName))
            ? $this->findOrCreateTopic($subject->id, trim($topicName))
            : null;

        $question = Question::create([
            'subject_id'   => $subject->id,
            'topic_id'     => $topic?->id,
            'source'       => $source,
            'year'         => $year,
            'body'         => trim($body),
            'difficulty'   => $difficulty,
            'explanation'  => trim($explanation ?? ''),
            'is_active'    => true,
            'status'       => 'published',
            'published_at' => now(),
            'created_by'   => $userId,
        ]);

        $this->saveAnswers($question, [$ansA, $ansB, $ansC, $ansD, $ansE], strtoupper(trim($correct)));
        $this->imported++;
    }

    private function findOrCreateTopic(int $subjectId, string $topicName): Topic
    {
        return Topic::firstOrCreate(
            ['subject_id' => $subjectId, 'name_mn' => $topicName],
            [
                'name' => $topicName,
                'slug' => Str::slug($topicName) ?: 'topic-' . Str::random(6),
            ]
        );
    }

    private function saveAnswers(Question $question, array $bodies, string $correctLabel): void
    {
        $labels = ['A', 'B', 'C', 'D', 'E'];
        foreach ($bodies as $j => $body) {
            $body = trim($body ?? '');
            if ($body === '') continue;
            Answer::create([
                'question_id' => $question->id,
                'label'       => $labels[$j],
                'body'        => $body,
                'is_correct'  => $labels[$j] === $correctLabel,
            ]);
        }
    }
}
