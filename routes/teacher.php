<?php

/*
|--------------------------------------------------------------------------
| Багшийн маршрут (teacher routes)
|--------------------------------------------------------------------------
|
| web.php-аас require хийгдэх ёстой:
|
|   require __DIR__ . '/teacher.php';
|
| Бүх route нь 'auth' + 'teacher' middleware-ээр хамгаалагдсан,
| 'teacher.' нэрийн префикс ашигладаг.
|
| Refactor өөрчлөлтүүд:
|   1. Нэг том TeacherController-ийг 9 controller болгож хуваасан.
|   2. Бүх resource нь RESTful (.index/.create/.store/.show/.edit/.update/.destroy).
|   3. Profile-ийн edit, password, preferences route-уудыг нэмсэн.
|   4. Шинэ хэсгүүд: attendance, announcements, manual grading.
*/

use App\Http\Controllers\Teacher\AIController;
use App\Http\Controllers\Teacher\AnalyticsController;
use App\Http\Controllers\Teacher\AnnouncementController;
use App\Http\Controllers\Teacher\AttendanceController;
use App\Http\Controllers\Teacher\ClassroomController;
use App\Http\Controllers\Teacher\DashboardController;
use App\Http\Controllers\Teacher\ExamController;
use App\Http\Controllers\Teacher\ProfileController;
use App\Http\Controllers\Teacher\QuestionController;
use App\Http\Controllers\Teacher\StudentController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('teacher')
    ->name('teacher.')
    ->middleware(['teacher'])  // 'auth' нь web.php-ийн гадаад group-аас удамшина
    ->group(function () {

        // ══════════════════════════════════════════════════
        //  DASHBOARD
        // ══════════════════════════════════════════════════
        Route::get('/',                  [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/cache/refresh',    [DashboardController::class, 'refreshCache'])->name('cache.refresh');

        // ══════════════════════════════════════════════════
        //  ХЭРЭГЛЭГЧДИЙН ИРИЛГА (token-аар сурагч accept/decline)
        //  Энэ нь багш биш хэрэглэгчид зориулсан тул /teacher/invitations
        //  ─ middleware нь 'auth' хангалттай (teacher middleware-аас гадагш)
        // ══════════════════════════════════════════════════
        Route::withoutMiddleware('teacher')->group(function () {
            Route::get('/invitations/accept',  [ClassroomController::class, 'accept'])->name('classrooms.accept');
            Route::get('/invitations/decline', [ClassroomController::class, 'decline'])->name('classrooms.decline');
        });

        // ══════════════════════════════════════════════════
        //  АСУУЛТ — RESTful + import + status manage
        // ══════════════════════════════════════════════════
        Route::prefix('questions')->name('questions.')->controller(QuestionController::class)->group(function () {
            // Тогтмол замууд эхэлж бүртгэгдэнэ
            Route::get('/import',         'importForm')->name('import');
            Route::post('/import',        'import')->name('import.process');
            Route::get('/template',       'downloadTemplate')->name('template');

            // CRUD
            Route::get('/',                       'index')->name('index');
            Route::get('/create',                 'create')->name('create');
            Route::post('/',                      'store')->name('store');
            Route::get('/{question}/edit',        'edit')->name('edit');
            Route::patch('/{question}',           'update')->name('update');
            Route::delete('/{question}',          'destroy')->name('destroy');

            // Status changes
            Route::post('/{question}/publish',    'publish')->name('publish');
            Route::post('/{question}/archive',    'archive')->name('archive');
        });

        // ══════════════════════════════════════════════════
        //  ШАЛГАЛТ — RESTful + grading
        // ══════════════════════════════════════════════════
        Route::prefix('exams')->name('exams.')->controller(ExamController::class)->group(function () {
            Route::get('/',                   'index')->name('index');
            Route::get('/create',             'create')->name('create');
            Route::post('/',                  'store')->name('store');
            Route::get('/{exam}',             'show')->name('show');
            Route::get('/{exam}/edit',        'edit')->name('edit');
            Route::patch('/{exam}',           'update')->name('update');
            Route::delete('/{exam}',          'destroy')->name('destroy');
            Route::post('/{exam}/toggle',     'toggle')->name('toggle');

            // Гар үнэлгээ — багш оноог өөрчлөх, comment нэмэх
            Route::post('/sessions/{session}/grade', 'gradeSession')->name('grade');
        });

        // ══════════════════════════════════════════════════
        //  СУРАГЧИД
        // ══════════════════════════════════════════════════
        Route::prefix('students')->name('students.')->controller(StudentController::class)->group(function () {
            Route::get('/',                          'index')->name('index');
            Route::get('/{user}',                    'show')->name('show');
            Route::get('/{user}/progress',           'progress')->name('progress');
            Route::post('/{user}/parent-report',     'sendParentReport')->name('parent-report');
        });

        // ══════════════════════════════════════════════════
        //  АНГИ
        // ══════════════════════════════════════════════════
        Route::prefix('classrooms')->name('classrooms.')->controller(ClassroomController::class)->group(function () {
            Route::get('/',                                   'index')->name('index');
            Route::get('/create',                             'create')->name('create');
            Route::post('/',                                  'store')->name('store');
            Route::get('/{classroom}',                        'show')->name('show');
            Route::patch('/{classroom}',                      'update')->name('update');
            Route::delete('/{classroom}',                     'destroy')->name('destroy');

            // Сурагч урих/удирдах
            Route::post('/{classroom}/invite',                'invite')->name('invite');
            Route::delete('/{classroom}/students/{user}',     'removeStudent')->name('students.remove');

            // Аналитик
            Route::get('/{classroom}/analytics',              'analytics')->name('analytics');
            Route::get('/{classroom}/progress',               'progress')->name('progress');
            Route::post('/{classroom}/ai-report',             'aiReport')->name('ai-report');
        });

        // ══════════════════════════════════════════════════
        //  ИРЦ
        // ══════════════════════════════════════════════════
        Route::prefix('classrooms/{classroom}/attendance')->name('classrooms.attendance.')
            ->controller(AttendanceController::class)->group(function () {
                Route::get('/',  'index')->name('index');
                Route::post('/', 'store')->name('store');
            });

        // ══════════════════════════════════════════════════
        //  ЗАРЛАЛ
        // ══════════════════════════════════════════════════
        Route::prefix('announcements')->name('announcements.')->controller(AnnouncementController::class)->group(function () {
            Route::get('/',                     'index')->name('index');
            Route::post('/',                    'store')->name('store');
            Route::delete('/{announcement}',    'destroy')->name('destroy');
        });

        // ══════════════════════════════════════════════════
        //  АНАЛИТИК
        // ══════════════════════════════════════════════════
        Route::prefix('analytics')->name('analytics.')->controller(AnalyticsController::class)->group(function () {
            Route::get('/subjects', 'subjects')->name('subjects');
            Route::get('/learning', 'learning')->name('learning');
        });
        // Back-compat
        Route::redirect('/analytics-old',         '/teacher/analytics/subjects')->name('analytics');
        Route::redirect('/learning-analytics',    '/teacher/analytics/learning')->name('learning-analytics');

        // ══════════════════════════════════════════════════
        //  AI (premium)
        // ══════════════════════════════════════════════════
        Route::prefix('ai')->name('ai.')->controller(AIController::class)->group(function () {
            Route::get('/question-generator',           'questionGeneratorPage')->name('question-generator');
            Route::post('/generate-questions',          'generateQuestions')->name('generate');
            Route::post('/save-questions',              'saveQuestions')->name('save-questions');
            Route::get('/report',                       'reportPage')->name('report');
            Route::post('/student-report/{user}',       'studentReport')->name('student-report');
            Route::post('/classroom-report',            'classroomReport')->name('classroom-report');
        });

        // ══════════════════════════════════════════════════
        //  PROFILE
        // ══════════════════════════════════════════════════
        Route::prefix('profile')->name('profile.')->controller(ProfileController::class)->group(function () {
            Route::get('/',                    'show')->name('show');
            Route::get('/edit',                'edit')->name('edit');
            Route::patch('/',                  'update')->name('update');

            Route::get('/security',            'security')->name('security');
            Route::patch('/password',          'updatePassword')->name('password');
            Route::post('/two-factor/toggle',  'toggleTwoFactor')->name('two-factor');

            Route::get('/preferences',         'preferences')->name('preferences');
            Route::patch('/preferences',       'updatePreferences')->name('preferences.update');
        });
        // back-compat бараг шууд show хуудсанд хүргэнэ
        Route::get('/profile-old', fn() => redirect()->route('teacher.profile.show'));

        // ══════════════════════════════════════════════════
        //  PREMIUM
        // ══════════════════════════════════════════════════
        Route::get('/premium', [SubscriptionController::class, 'teacherPremium'])->name('premium');
    });
