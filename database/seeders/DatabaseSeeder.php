<?php

namespace Database\Seeders;

use App\Models\{Subject, Topic, Question, Answer, Exam, Badge, User, DailyChallenge};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSubjectsAndTopics();
        $this->seedQuestions();
        $this->seedExams();
        $this->seedBadges();
        $this->seedAdminUser();
        $this->call(DailyChallengeSeeder::class);
    }

    private function seedSubjectsAndTopics(): void
    {
        $subjects = [
            [
                'name' => 'Mathematics', 'name_mn' => 'Математик', 'slug' => 'mathematics',
                'icon' => '📐', 'color' => '#6366f1', 'sort_order' => 1,
                'topics' => [
                    ['name' => 'Algebra', 'name_mn' => 'Алгебр'],
                    ['name' => 'Geometry', 'name_mn' => 'Геометр'],
                    ['name' => 'Trigonometry', 'name_mn' => 'Тригонометр'],
                    ['name' => 'Functions', 'name_mn' => 'Функц'],
                    ['name' => 'Logarithms', 'name_mn' => 'Логарифм'],
                    ['name' => 'Statistics & Probability', 'name_mn' => 'Статистик, Магадлал'],
                    ['name' => 'Sequences & Series', 'name_mn' => 'Дараалал, Цуваа'],
                    ['name' => 'Equations', 'name_mn' => 'Тэгшитгэл'],
                    ['name' => 'Derivatives & Integrals', 'name_mn' => 'Дифференциал, Интеграл'],
                ],
            ],
            [
                'name' => 'Mongolian Language', 'name_mn' => 'Монгол хэл', 'slug' => 'mongolian',
                'icon' => '📖', 'color' => '#10b981', 'sort_order' => 2,
                'topics' => [
                    ['name' => 'Grammar', 'name_mn' => 'Дүрэм'],
                    ['name' => 'Spelling', 'name_mn' => 'Зөв бичих'],
                    ['name' => 'Punctuation', 'name_mn' => 'Цэглэл'],
                    ['name' => 'Literature', 'name_mn' => 'Уран зохиол'],
                    ['name' => 'Comprehension', 'name_mn' => 'Унших ойлголт'],
                    ['name' => 'Writing', 'name_mn' => 'Эссэ бичих'],
                ],
            ],
            [
                'name' => 'English', 'name_mn' => 'Англи хэл', 'slug' => 'english',
                'icon' => '🇬🇧', 'color' => '#3b82f6', 'sort_order' => 3,
                'topics' => [
                    ['name' => 'Grammar', 'name_mn' => 'Дүрэм'],
                    ['name' => 'Vocabulary', 'name_mn' => 'Үгийн сан'],
                    ['name' => 'Reading Comprehension', 'name_mn' => 'Унших ойлголт'],
                    ['name' => 'Writing', 'name_mn' => 'Бичих дадлага'],
                    ['name' => 'Tenses', 'name_mn' => 'Цаг үе'],
                ],
            ],
            [
                'name' => 'Physics', 'name_mn' => 'Физик', 'slug' => 'physics',
                'icon' => '⚛️', 'color' => '#f59e0b', 'sort_order' => 4,
                'topics' => [
                    ['name' => 'Mechanics', 'name_mn' => 'Механик'],
                    ['name' => 'Electromagnetism', 'name_mn' => 'Цахилгаан соронзон'],
                    ['name' => 'Thermodynamics', 'name_mn' => 'Дулааны физик'],
                    ['name' => 'Optics', 'name_mn' => 'Оптик'],
                    ['name' => 'Nuclear Physics', 'name_mn' => 'Цөмийн физик'],
                    ['name' => 'Waves', 'name_mn' => 'Долгион, чичиргаа'],
                ],
            ],
            [
                'name' => 'Chemistry', 'name_mn' => 'Хими', 'slug' => 'chemistry',
                'icon' => '🧪', 'color' => '#ef4444', 'sort_order' => 5,
                'topics' => [
                    ['name' => 'Atomic Structure', 'name_mn' => 'Атомын бүтэц'],
                    ['name' => 'Chemical Reactions', 'name_mn' => 'Химийн урвал'],
                    ['name' => 'Organic Chemistry', 'name_mn' => 'Органик хими'],
                    ['name' => 'Acids & Bases', 'name_mn' => 'Хүчил, Суурь'],
                    ['name' => 'Periodic Table', 'name_mn' => 'Үелэх систем'],
                ],
            ],
            [
                'name' => 'Biology', 'name_mn' => 'Биологи', 'slug' => 'biology',
                'icon' => '🧬', 'color' => '#22c55e', 'sort_order' => 6,
                'topics' => [
                    ['name' => 'Cell Biology', 'name_mn' => 'Эсийн биологи'],
                    ['name' => 'Genetics', 'name_mn' => 'Генетик'],
                    ['name' => 'Evolution', 'name_mn' => 'Хувьсал'],
                    ['name' => 'Ecology', 'name_mn' => 'Экологи'],
                    ['name' => 'Human Body', 'name_mn' => 'Хүний бие'],
                    ['name' => 'Plants', 'name_mn' => 'Ургамал'],
                ],
            ],
            [
                'name' => 'History', 'name_mn' => 'Түүх', 'slug' => 'history',
                'icon' => '🏛️', 'color' => '#a855f7', 'sort_order' => 7,
                'topics' => [
                    ['name' => 'Mongolian History', 'name_mn' => 'Монголын түүх'],
                    ['name' => 'World History', 'name_mn' => 'Дэлхийн түүх'],
                    ['name' => 'Modern History', 'name_mn' => 'Орчин үеийн түүх'],
                    ['name' => 'Ancient Civilizations', 'name_mn' => 'Эртний соёл иргэншил'],
                ],
            ],
            [
                'name' => 'Geography', 'name_mn' => 'Газарзүй', 'slug' => 'geography',
                'icon' => '🌍', 'color' => '#06b6d4', 'sort_order' => 8,
                'topics' => [
                    ['name' => 'Physical Geography', 'name_mn' => 'Физик газарзүй'],
                    ['name' => 'Mongolia Geography', 'name_mn' => 'Монголын газарзүй'],
                    ['name' => 'World Geography', 'name_mn' => 'Дэлхийн газарзүй'],
                    ['name' => 'Climate & Environment', 'name_mn' => 'Уур амьсгал, Байгаль'],
                    ['name' => 'Maps & Coordinates', 'name_mn' => 'Газрын зураг, Координат'],
                ],
            ],
        ];

        foreach ($subjects as $subjectData) {
            $topics = $subjectData['topics'];
            unset($subjectData['topics']);

            $subject = Subject::create(array_merge($subjectData, ['is_active' => true]));

            foreach ($topics as $i => $topic) {
                Topic::create(array_merge($topic, [
                    'subject_id' => $subject->id,
                    'slug'       => \Illuminate\Support\Str::slug($topic['name']),
                    'sort_order' => $i,
                    'is_active'  => true,
                ]));
            }
        }

        $this->command->info('✅ 8 subjects and topics seeded');
    }

    private function seedQuestions(): void
    {
        $mathSubject = Subject::where('slug', 'mathematics')->first();
        $engSubject  = Subject::where('slug', 'english')->first();
        $physSubject = Subject::where('slug', 'physics')->first();

        // Mathematics sample questions
        $mathQuestions = [
            [
                'topic' => 'Algebra',
                'body' => '2x + 6 = 10 тэгшитгэлийн шийд нь:',
                'difficulty' => 'easy',
                'explanation' => 'Хоёр талаас 6-г хасахад 2x = 4, тэгш хуваахад x = 2 гарна.',
                'answers' => [
                    ['label' => 'A', 'body' => 'x = 2', 'is_correct' => true],
                    ['label' => 'B', 'body' => 'x = 4', 'is_correct' => false],
                    ['label' => 'C', 'body' => 'x = 8', 'is_correct' => false],
                    ['label' => 'D', 'body' => 'x = -2', 'is_correct' => false],
                ],
            ],
            [
                'topic' => 'Trigonometry',
                'body' => 'sin(30°) утга нь:',
                'difficulty' => 'easy',
                'explanation' => 'sin(30°) = 1/2. Энэ бол тригонометрийн үндсэн утга.',
                'answers' => [
                    ['label' => 'A', 'body' => '√3/2', 'is_correct' => false],
                    ['label' => 'B', 'body' => '1/2', 'is_correct' => true],
                    ['label' => 'C', 'body' => '√2/2', 'is_correct' => false],
                    ['label' => 'D', 'body' => '1', 'is_correct' => false],
                ],
            ],
            [
                'topic' => 'Functions',
                'body' => 'f(x) = x² - 4x + 4 функцийн оргил нь аль цэгт байна вэ?',
                'difficulty' => 'medium',
                'explanation' => 'f(x) = (x-2)² тул оргил цэг нь x=2, f(2)=0, буюу (2,0).',
                'answers' => [
                    ['label' => 'A', 'body' => '(2, 0)', 'is_correct' => true],
                    ['label' => 'B', 'body' => '(-2, 0)', 'is_correct' => false],
                    ['label' => 'C', 'body' => '(0, 4)', 'is_correct' => false],
                    ['label' => 'D', 'body' => '(4, 0)', 'is_correct' => false],
                ],
            ],
            [
                'topic' => 'Logarithms',
                'body' => 'log₂(8) = ?',
                'difficulty' => 'easy',
                'explanation' => '2³ = 8 тул log₂(8) = 3.',
                'answers' => [
                    ['label' => 'A', 'body' => '2', 'is_correct' => false],
                    ['label' => 'B', 'body' => '3', 'is_correct' => true],
                    ['label' => 'C', 'body' => '4', 'is_correct' => false],
                    ['label' => 'D', 'body' => '8', 'is_correct' => false],
                ],
            ],
            [
                'topic' => 'Geometry',
                'body' => 'Тойргийн радиус r = 5 бол талбай нь:',
                'difficulty' => 'easy',
                'explanation' => 'Тойргийн талбайн томьёо: S = πr² = π·25 = 25π',
                'answers' => [
                    ['label' => 'A', 'body' => '10π', 'is_correct' => false],
                    ['label' => 'B', 'body' => '25π', 'is_correct' => true],
                    ['label' => 'C', 'body' => '5π', 'is_correct' => false],
                    ['label' => 'D', 'body' => '50π', 'is_correct' => false],
                ],
            ],
        ];

        foreach ($mathQuestions as $qData) {
            $topicName = $qData['topic'];
            unset($qData['topic']);
            $answers = $qData['answers'];
            unset($qData['answers']);

            $topic    = Topic::where('subject_id', $mathSubject->id)->where('name', $topicName)->first();
            $question = Question::create(array_merge($qData, [
                'subject_id' => $mathSubject->id,
                'topic_id'   => $topic?->id,
                'is_active'  => true,
            ]));

            foreach ($answers as $ans) {
                Answer::create(array_merge($ans, ['question_id' => $question->id]));
            }
        }

        // English sample questions
        $engTopicGrammar = Topic::where('subject_id', $engSubject->id)->where('name', 'Grammar')->first();

        $engQuestions = [
            ['body' => 'Choose the correct sentence:', 'correct' => 'B', 'answers' => [
                'A' => 'She don\'t like coffee.',
                'B' => 'She doesn\'t like coffee.',
                'C' => 'She not like coffee.',
                'D' => 'She isn\'t like coffee.',
            ], 'explanation' => 'Third person singular uses "doesn\'t" in negative form.'],
            ['body' => 'The synonym of "happy" is:', 'correct' => 'C', 'answers' => [
                'A' => 'Sad', 'B' => 'Tired', 'C' => 'Joyful', 'D' => 'Angry',
            ], 'explanation' => '"Joyful" means feeling or expressing great happiness.'],
        ];

        foreach ($engQuestions as $q) {
            $question = Question::create([
                'subject_id'  => $engSubject->id,
                'topic_id'    => $engTopicGrammar?->id,
                'body'        => $q['body'],
                'difficulty'  => 'medium',
                'explanation' => $q['explanation'],
                'is_active'   => true,
            ]);
            foreach ($q['answers'] as $label => $body) {
                Answer::create([
                    'question_id' => $question->id,
                    'label'       => $label,
                    'body'        => $body,
                    'is_correct'  => $label === $q['correct'],
                ]);
            }
        }

        $this->command->info('✅ Sample questions seeded');
    }

    private function seedExams(): void
    {
        $subjects = Subject::all()->keyBy('slug');

        $exams = [
            [
                'title' => 'Mathematics Mock Exam 1', 'title_mn' => 'Математикийн Дадлага Шалгалт 1',
                'type' => 'mock', 'duration_minutes' => 90, 'total_questions' => 30,
                'subject_id' => $subjects['mathematics']?->id, 'passing_score' => 60,
            ],
            [
                'title' => 'English Practice Test', 'title_mn' => 'Англи хэлний Дадлага',
                'type' => 'practice', 'duration_minutes' => 45, 'total_questions' => 20,
                'subject_id' => $subjects['english']?->id, 'passing_score' => 55,
            ],
            [
                'title' => 'EYESH Full Mock Test 2024', 'title_mn' => 'codecraft Бүрэн Дадлага Шалгалт 2024',
                'type' => 'mock', 'duration_minutes' => 120, 'total_questions' => 50,
                'subject_id' => null, 'passing_score' => 70,
            ],
        ];

        foreach ($exams as $exam) {
            Exam::create(array_merge($exam, ['is_active' => true, 'is_random' => true]));
        }

        $this->command->info('✅ Sample exams seeded');
    }

    private function seedBadges(): void
    {
        $badges = [
            ['name' => 'First Exam', 'name_mn' => 'Анхны шалгалт', 'icon' => '🎯', 'color' => '#6366f1', 'type' => 'exam', 'description' => 'Complete your first exam', 'requirement_value' => 1],
            ['name' => 'Exam Master', 'name_mn' => 'Шалгалтын мастер', 'icon' => '🏆', 'color' => '#f59e0b', 'type' => 'exam', 'description' => 'Complete 50 exams', 'requirement_value' => 50],
            ['name' => 'Perfect Score', 'name_mn' => 'Төгс дүн', 'icon' => '⭐', 'color' => '#10b981', 'type' => 'score', 'description' => 'Score 100% on any exam', 'requirement_value' => 100],
            ['name' => 'Week Streak', 'name_mn' => '7 өдрийн дараалал', 'icon' => '🔥', 'color' => '#ef4444', 'type' => 'streak', 'description' => '7 day study streak', 'requirement_value' => 7],
            ['name' => 'Math Wizard', 'name_mn' => 'Математикийн ид шид', 'icon' => '🧮', 'color' => '#a855f7', 'type' => 'subject', 'description' => 'Complete 20 math exams', 'requirement_value' => 20],
        ];

        foreach ($badges as $badge) {
            Badge::create($badge);
        }

        $this->command->info('✅ Badges seeded');
    }

    private function seedAdminUser(): void
    {
        User::create([
            'name'              => 'Admin',
            'email'             => 'admin@eyesh.mn',
            'password'          => Hash::make('password'),
            'role'              => 'admin',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name'              => 'Болд Батбаяр',
            'email'             => 'student@eyesh.mn',
            'password'          => Hash::make('password'),
            'role'              => 'student',
            'email_verified_at' => now(),
            'school'            => 'Улаанбаатар хот 23-р сургууль',
            'grade'             => 12,
            'xp_points'         => 250,
            'level'             => 1,
        ]);

        $this->command->info('✅ Admin and demo users seeded');
        $this->command->info('   admin@eyesh.mn / password');
        $this->command->info('   student@eyesh.mn / password');
    }
}

class DailyChallengeSeeder extends Seeder
{
    public function run(): void
    {
        $question = Question::first();
        if ($question) {
            DailyChallenge::updateOrCreate(
                ['challenge_date' => today()],
                ['question_id' => $question->id]
            );
            $this->command->info('✅ Daily challenge seeded for today');
        }
    }
}
