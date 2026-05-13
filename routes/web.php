<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DailyChallengeController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\MockExamController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AI\AIController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\Teacher\TeacherController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn() => view('welcome'))->name('home');
require __DIR__ . '/auth.php';

Route::middleware(['auth', 'verified'])->group(function () {

    // Dashboard
    Route::get('/dashboard', function () {
        if (auth()->user()->isAdmin()) return redirect()->route('admin.dashboard');
        if (auth()->user()->isTeacher()) return redirect()->route('teacher.dashboard');
        return app(DashboardController::class)->index(request());
    })->name('dashboard');

    // Admin-д хэрэглэгчийн dashboard-г preview хийх route
    Route::get('/dashboard/preview', function () {
        if (!auth()->user()->isAdmin()) abort(403);
        return app(DashboardController::class)->index(request());
    })->name('dashboard.preview');

    // Profile
    Route::put('/password', [ProfileController::class, 'updatePassword'])->name('password.update');

    // Premium
    Route::prefix('premium')->name('premium.')->group(function () {
        Route::get('/', [SubscriptionController::class, 'index'])->name('index');
        Route::get('/checkout', [SubscriptionController::class, 'checkout'])->name('checkout');
        Route::post('/payment', [SubscriptionController::class, 'submitPayment'])->name('payment');
        Route::post('/coupon', [SubscriptionController::class, 'applyCoupon'])->name('coupon');
        Route::get('/pending', [SubscriptionController::class, 'pending'])->name('pending');
    });

    // Lessons
    Route::prefix('lessons')->name('lessons.')->group(function () {
        Route::get('/', [LessonController::class, 'index'])->name('index');
        Route::get('/{lesson}', [LessonController::class, 'show'])->name('show');
        Route::post('/{lesson}/complete', [LessonController::class, 'markComplete'])->name('complete');
        Route::post('/{lesson}/progress', [LessonController::class, 'updateProgress'])->name('progress');
    });

    // Mock шалгалт (ЭЕШ архивын асуулт дээр)
    Route::prefix('mock')->name('mock.')->group(function () {
        Route::get('/', [MockExamController::class, 'index'])->name('index');
        // Хурдан start: хичээл+жил сонгоод random mock
        Route::post('/start', [MockExamController::class, 'start'])->name('start');
        // Тодорхой mock exam (admin үүсгэсэн)
        Route::post('/exam/{exam}/start', [MockExamController::class, 'startExam'])->name('exam.start');
        Route::get('/session/{session}', [MockExamController::class, 'take'])->name('take');
        Route::post('/session/{session}/answer', [MockExamController::class, 'answer'])->name('answer');
        Route::post('/session/{session}/draft', [MockExamController::class, 'saveDraft'])->name('draft');
        Route::post('/session/{session}/submit', [MockExamController::class, 'submit'])->name('submit');
        Route::get('/session/{session}/results', [MockExamController::class, 'results'])->name('results');
    });

    // Exams
    Route::prefix('exams')->name('exams.')->group(function () {
        Route::get('/', [ExamController::class, 'index'])->name('index');
        Route::get('/subject/{subject}', fn() => redirect()->route('exams.index'))->name('subject');
        Route::get('/topic/{topic}', [ExamController::class, 'topicQuestions'])->name('topic');
        Route::post('/start-custom', [ExamController::class, 'startCustom'])->name('start.custom');
        Route::post('/{exam}/start', [ExamController::class, 'start'])->name('start');
        Route::get('/session/{session}', [ExamController::class, 'take'])->name('take');
        Route::post('/session/{session}/draft', [ExamController::class, 'saveDraft'])->name('draft');
        Route::post('/session/{session}/answer', [ExamController::class, 'answer'])->name('answer');
        Route::post('/session/{session}/submit', [ExamController::class, 'submit'])->name('submit');
        Route::get('/session/{session}/submit', [ExamController::class, 'submit'])->name('submit.get');
        Route::get('/session/{session}/results', [ExamController::class, 'results'])->name('results');
        Route::get('/history', [ExamController::class, 'history'])->name('history');
    });

    // Analytics
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');

    // AI (premium only)
    Route::prefix('ai')->name('ai.')->middleware('premium')->group(function () {
        Route::post('/explain/{question}', [AIController::class, 'explainQuestion'])->name('explain');
        Route::get('/weak-topics', [AIController::class, 'analyzeWeakTopics'])->name('weak-topics');
        Route::get('/study-plan', [AIController::class, 'studyPlan'])->name('study-plan');
        Route::post('/study-plan/generate', [AIController::class, 'generateStudyPlan'])->name('study-plan.generate');
        Route::post('/study-plan/{plan}/complete-day', [AIController::class, 'markPlanDayComplete'])->name('study-plan.complete-day');
        Route::get('/question-generator', [AIController::class, 'questionGeneratorPage'])->name('question-generator');
        Route::post('/question-generator/generate', [AIController::class, 'generateQuestions'])->name('question-generator.generate');
        Route::get('/image-solver', [AIController::class, 'imageSolverPage'])->name('image-solver');
        Route::post('/image-solver/solve', [AIController::class, 'solveProblemImage'])->name('image-solver.solve');
        Route::get('/chat', [AIController::class, 'chatPage'])->name('chat');
        Route::post('/chat', [AIController::class, 'chat'])->name('chat.send');
        Route::post('/chat/new-session', [AIController::class, 'chatNewSession'])->name('chat.new-session');
        Route::get('/chat/session/{session}', [AIController::class, 'chatSession'])->name('chat.session');
        Route::delete('/chat/session/{session}', [AIController::class, 'chatDeleteSession'])->name('chat.session.delete');
    });

    // Leaderboard & Forum (premium)

    // Achievements
    Route::prefix('achievements')->name('achievements.')->group(function () {
        Route::get('/',                      [\App\Http\Controllers\AchievementController::class, 'index'])              ->name('index');
        Route::get('/new-badges',            [\App\Http\Controllers\AchievementController::class, 'getNewBadges'])       ->name('new-badges');
        Route::post('/activate-free-trial',  [\App\Http\Controllers\AchievementController::class, 'activateFreeTrial']) ->name('activate-free-trial');
        Route::post('/claim-reward',         [\App\Http\Controllers\AchievementController::class, 'claimReward'])       ->name('claim-reward');
        Route::get('/active-multiplier',     [\App\Http\Controllers\AchievementController::class, 'getActiveMultiplier'])->name('active-multiplier');
    });

    // Notifications

    // Сурагчийн анги хуудас

    Route::get('/leaderboard', [AIController::class, 'leaderboard'])->middleware('premium')->name('leaderboard');

    Route::prefix('forum')->name('forum.')->middleware('premium')->group(function () {
        Route::get('/', [ForumController::class, 'index'])->name('index');
        Route::get('/create', [ForumController::class, 'create'])->name('create');
        Route::post('/', [ForumController::class, 'store'])->name('store');
        Route::get('/{post}', [ForumController::class, 'show'])->name('show');
        Route::get('/{post}/edit', [ForumController::class, 'edit'])->name('edit');
        Route::patch('/{post}', [ForumController::class, 'update'])->name('update');
        Route::delete('/{post}', [ForumController::class, 'destroy'])->name('destroy');
        Route::post('/{post}/reply', [ForumController::class, 'reply'])->name('reply');
        Route::delete('/replies/{reply}', [ForumController::class, 'destroyReply'])->name('reply.destroy');
    });

    // Daily Challenge
    Route::post('/daily-challenge/{challenge}/submit', [DailyChallengeController::class, 'submit'])->name('daily-challenge.submit');


    // ── Teacher dashboard ─────────────────────────────────────
    // ── Teacher (тусдаа файлд: routes/teacher.php) ─────────────
    require __DIR__ . '/teacher.php';

    // ── Student (тусдаа файлд: routes/student.php) ─────────────
    require __DIR__ . '/student.php';

    // ── Admin (тусдаа файлд: routes/admin.php) ────────────────
    require __DIR__ . '/admin.php';
});
