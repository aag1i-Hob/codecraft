<?php

/*
|--------------------------------------------------------------------------
| Админы маршрут (admin routes)
|--------------------------------------------------------------------------
|
| Энэ файл нь web.php-аас require хийгдэх ёстой. Жишээ:
|
|   require __DIR__ . '/admin.php';
|
| Бүх route нь 'auth' + 'admin' middleware-ээр хамгаалагдсан, 'admin.' нэрийн
| прификс ашигладаг (ингэснээр route() helper нь route('admin.users.index')
| шиг ажиллана).
|
| Refactor-ын гол өөрчлөлтүүд:
|   1. Нэг том AdminController-ийг 8 controller болгож хуваасан.
|   2. Бүх resource нь RESTful (index/create/store/edit/update/destroy).
|   3. Зам бүртгэлд "questions/import" нь "{question}" хувьсагчийн өмнө
|      бүртгэгдэх ёстой — өмнө нь давхардсан байсан, route order-ийн алдаатай.
|   4. notifications + targeted-notification → нэг л NotificationController.
|   5. Activity Log + monitor → SystemController дотор төвлөрсөн.
*/

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExamController;
use App\Http\Controllers\Admin\LessonController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

// 'auth' middleware нь web.php-ийн гадаад group-аас удамшина.
// Хэрэв энэ файлыг бие даан require хийх бол ['auth', 'admin']-ыг хүчээр зааж өгнө.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['admin'])
    ->group(function () {

        // ══════════════════════════════════════════════════
        //  DASHBOARD
        // ══════════════════════════════════════════════════
        Route::get('/',                  [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/cache/refresh',    [DashboardController::class, 'refreshCache'])->name('cache.refresh');

        // ══════════════════════════════════════════════════
        //  АСУУЛТ — RESTful + import + review
        // ══════════════════════════════════════════════════
        Route::prefix('questions')->name('questions.')->controller(QuestionController::class)->group(function () {
            // ⚠️ Тогтмол замууд эхэлж бүртгэгдэх ёстой ({question} placeholder-аас урд)
            Route::get('/import',         'importForm')->name('import');
            Route::post('/import',        'import')->name('import.process');
            Route::get('/template',       'template')->name('template');
            Route::post('/bulk',          'bulk')->name('bulk');

            // Review queue
            Route::get('/review',                 'reviewQueue')->name('review');
            Route::post('/review/bulk',           'bulkReview')->name('review.bulk');
            Route::post('/review/{question}/approve', 'approve')->name('review.approve');
            Route::post('/review/{question}/reject',  'reject')->name('review.reject');

            // CRUD
            Route::get('/',                       'index')->name('index');
            Route::get('/create',                 'create')->name('create');
            Route::post('/',                      'store')->name('store');
            Route::get('/{question}/edit',        'edit')->name('edit');
            Route::patch('/{question}',           'update')->name('update');
            Route::delete('/{question}',          'destroy')->name('destroy');
        });

        // ══════════════════════════════════════════════════
        //  ШАЛГАЛТ
        // ══════════════════════════════════════════════════
        Route::prefix('exams')->name('exams.')->controller(ExamController::class)->group(function () {
            Route::get('/',                   'index')->name('index');
            Route::get('/create',             'create')->name('create');
            Route::post('/',                  'store')->name('store');
            Route::get('/{exam}/edit',        'edit')->name('edit');
            Route::patch('/{exam}',           'update')->name('update');
            Route::delete('/{exam}',          'destroy')->name('destroy');
            Route::post('/{exam}/toggle',     'toggle')->name('toggle');

            // Mock асуултын удирдлага
            Route::get('/{exam}/mock-questions',                       'mockQuestions')->name('mock-questions');
            Route::post('/{exam}/mock-questions',                      'attachMockQuestion')->name('mock-questions.attach');
            Route::delete('/{exam}/mock-questions/{question}',         'detachMockQuestion')->name('mock-questions.detach');
        });

        // ══════════════════════════════════════════════════
        //  ХИЧЭЭЛ
        // ══════════════════════════════════════════════════
        Route::prefix('lessons')->name('lessons.')->controller(LessonController::class)->group(function () {
            Route::get('/',                  'index')->name('index');
            Route::get('/create',            'create')->name('create');
            Route::post('/',                 'store')->name('store');
            Route::get('/{lesson}/edit',     'edit')->name('edit');
            Route::patch('/{lesson}',        'update')->name('update');
            Route::delete('/{lesson}',       'destroy')->name('destroy');
            Route::post('/{lesson}/toggle',  'toggle')->name('toggle');
        });

        // ══════════════════════════════════════════════════
        //  ХИЧЭЭЛИЙН СЭДЭВ
        // ══════════════════════════════════════════════════
        Route::prefix('subjects')->name('subjects.')->controller(SubjectController::class)->group(function () {
            Route::get('/',                    'index')->name('index');
            Route::post('/',                   'store')->name('store');
            Route::patch('/{subject}',         'update')->name('update');
            Route::post('/{subject}/toggle',   'toggle')->name('toggle');
        });

        // ══════════════════════════════════════════════════
        //  ХЭРЭГЛЭГЧ — RESTful + bulk + impersonate
        // ══════════════════════════════════════════════════
        Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
            // Тогтмол замууд
            Route::get('/export',                   'export')->name('export');
            Route::post('/bulk',                    'bulk')->name('bulk');
            Route::get('/leave-impersonation',      'leaveImpersonation')->name('leave-impersonation');

            // CRUD
            Route::get('/',                         'index')->name('index');
            Route::get('/create',                   'create')->name('create');
            Route::post('/',                        'store')->name('store');
            Route::get('/{user}',                   'show')->name('show');
            Route::get('/{user}/edit',              'edit')->name('edit');
            Route::patch('/{user}',                 'update')->name('update');
            Route::post('/{user}/toggle',           'toggle')->name('toggle');
            Route::post('/{user}/reset-password',   'resetPassword')->name('reset-password');
            Route::post('/{user}/impersonate',      'impersonate')->name('impersonate');
        });

        // ══════════════════════════════════════════════════
        //  ТАЙЛАН (analytics + financial + export)
        // ══════════════════════════════════════════════════
        Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
            Route::get('/analytics',  'analytics')->name('analytics');
            Route::get('/financial',  'financial')->name('financial');
            Route::get('/export',     'export')->name('export');
        });

        // Back-compat нэрс — өмнө нь admin.analytics, admin.financial байсан учир хадгалъя
        Route::redirect('/analytics', '/admin/reports/analytics')->name('analytics');
        Route::redirect('/financial', '/admin/reports/financial')->name('financial');

        // ══════════════════════════════════════════════════
        //  МЭДЭГДЭЛ — нэгдсэн (өмнөх хоёрыг нэг болгосон)
        // ══════════════════════════════════════════════════
        Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function () {
            Route::get('/',                'index')->name('index');
            Route::post('/send',           'send')->name('send');
            Route::delete('/{id}',         'destroy')->name('destroy');
        });

        // Back-compat — старе нэр (sidebar дотор хэрэглэгдсэн)
        Route::redirect('/targeted-notification', '/admin/notifications')
            ->name('targeted-notification');

        // ══════════════════════════════════════════════════
        //  СИСТЕМ — settings + monitor + activity log + guide
        // ══════════════════════════════════════════════════
        Route::prefix('system')->name('system.')->controller(SystemController::class)->group(function () {
            Route::get('/settings',        'settings')->name('settings');
            Route::post('/settings',       'updateSettings')->name('settings.update');

            Route::get('/monitor',         'monitor')->name('monitor');
            Route::get('/monitor/api',     'monitorApi')->name('monitor.api');

            Route::get('/activity-log',           'activityLog')->name('activity-log');
            Route::get('/activity-log/export',    'activityLogExport')->name('activity-log.export');

            Route::get('/guide',           'guide')->name('guide');
        });

        // Back-compat зам нэрс
        Route::redirect('/settings', '/admin/system/settings')->name('settings');
        Route::redirect('/monitor',  '/admin/system/monitor')->name('monitor');
        Route::redirect('/guide',    '/admin/system/guide')->name('guide');

        // ══════════════════════════════════════════════════
        //  ЗАХИАЛГА (subscription) — өмнөх SubscriptionController-ийн админ method-ыг ашиглана
        // ══════════════════════════════════════════════════
        Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
            Route::get('/',                                        [SubscriptionController::class, 'adminIndex'])->name('index');
            Route::post('/{subscription}/approve',                 [SubscriptionController::class, 'approve'])->name('approve');
            Route::post('/{subscription}/reject',                  [SubscriptionController::class, 'reject'])->name('reject');
            Route::post('/coupons',                                [SubscriptionController::class, 'createCoupon'])->name('coupons.store');
        });
    });
