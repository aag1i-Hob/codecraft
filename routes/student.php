<?php

/*
|--------------------------------------------------------------------------
| Сурагчийн маршрут (student routes)
|--------------------------------------------------------------------------
|
| web.php-аас require хийгдэх ёстой:
|
|   require __DIR__ . '/student.php';
|
| Бүх route нь 'auth', 'verified' middleware-аар хамгаалагдсан
| (гадаад group-аас удамшина). Сурагчийн middleware шаардлагагүй —
| бүх хэрэглэгч (student/teacher/admin)-д profile/notifications хэрэгтэй.
|
| Refactor өөрчлөлтүүд:
|   1. ProfileController нь 4 tab болж задарсан (show/edit/security/preferences)
|   2. Notification-ыг student namespace-руу шилжүүлсэн
|   3. Classroom join logic-ыг student/ClassroomController руу шилжүүлсэн
*/

use App\Http\Controllers\Student\ClassroomController;
use App\Http\Controllers\Student\NotificationController;
use App\Http\Controllers\Student\ProfileController;
use Illuminate\Support\Facades\Route;

// ─────── PROFILE ───────────────────────────────────────────
Route::controller(ProfileController::class)->group(function () {
    Route::get('/profile',             'show')->name('profile.show');
    Route::get('/profile/history',     'history')->name('profile.history');
    Route::get('/profile/wrong',       'wrongQuestions')->name('profile.wrong');
    Route::get('/profile/edit',        'edit')->name('profile.edit');
    Route::patch('/profile',           'update')->name('profile.update');
    Route::delete('/profile',          'destroy')->name('profile.destroy');
    Route::get('/profile/security',    'security')->name('profile.security');
    Route::patch('/profile/password',  'updatePassword')->name('profile.password');
    Route::get('/profile/preferences', 'preferences')->name('profile.preferences');
    Route::patch('/profile/preferences', 'updatePreferences')->name('profile.preferences.update');
});

// ─────── NOTIFICATIONS ─────────────────────────────────────
Route::controller(NotificationController::class)->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/',           'index')->name('index');
    Route::get('/recent',     'recent')->name('recent');
    Route::post('/read-all',  'markAllRead')->name('read-all');
    Route::post('/{id}/read', 'markRead')->name('read');
    Route::delete('/{id}',    'destroy')->name('destroy');
});

// ─────── CLASSROOMS ────────────────────────────────────────
Route::controller(ClassroomController::class)->group(function () {
    Route::get('/classrooms',       'index')->name('student.classrooms');
    Route::post('/classrooms/join', 'join')->name('classroom.join');
});
