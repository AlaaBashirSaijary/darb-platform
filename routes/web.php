<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CafeController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PeopleController;
use App\Http\Controllers\TrainerController;
use App\Http\Controllers\TrainerCourseController;
use App\Http\Controllers\TrainerMaterialsController;
use App\Http\Controllers\TrainingController;
use Illuminate\Support\Facades\Route;

// Public pages exist in Arabic (no prefix) and English (/en/...). English copies are named "en.*"; links to the
// plain names are prefixed automatically while the English locale is active (see LocaleLinks).
foreach (['' => '', 'en' => 'en.'] as $prefix => $namePrefix) {
    Route::prefix($prefix)->name($namePrefix)->group(function () {
        Route::get('/', [HomeController::class, 'index'])->name('home');
        Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
        Route::get('/blog/{article}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
        Route::get('/guide', [\App\Http\Controllers\SeoController::class, 'guide'])->name('guide');
        Route::get('/terms', [\App\Http\Controllers\SeoController::class, 'legal'])->defaults('page', 'terms')->name('terms');
        Route::get('/privacy', [\App\Http\Controllers\SeoController::class, 'legal'])->defaults('page', 'privacy')->name('privacy');
        Route::get('/refunds', [\App\Http\Controllers\SeoController::class, 'legal'])->defaults('page', 'refunds')->name('refunds');
        Route::get('/faq', [\App\Http\Controllers\SeoController::class, 'faq'])->name('faq');
        Route::get('/for-trainers', [\App\Http\Controllers\SeoController::class, 'forTrainers'])->name('for-trainers');
        Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
        Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');
        Route::get('/cafe', [CafeController::class, 'index'])->name('cafe.index');
        Route::get('/cafe/{post}', [CafeController::class, 'show'])->name('cafe.show');
        Route::get('/people', [PeopleController::class, 'index'])->name('people.index');
        Route::get('/u/{user}', [PeopleController::class, 'show'])->name('people.show');
        Route::get('/trainings/{training}', [TrainingController::class, 'show'])->name('trainings.show');
        Route::get('/tracks', [\App\Http\Controllers\TrackController::class, 'index'])->name('tracks.index');
        Route::get('/tracks/{track}', [\App\Http\Controllers\TrackController::class, 'show'])->name('tracks.show');
    });
}
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots']);
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap']);
Route::get('/verify', [FeedbackController::class, 'verify'])->name('certificates.verify');
Route::get('/certificates/{code}', [FeedbackController::class, 'show'])->name('certificates.show');
// Trigger from a free external cron (e.g. cron-job.org) every 10 minutes; needs CRON_TOKEN in the environment.
Route::match(['GET', 'POST'], '/cron/reminders', function (\Illuminate\Http\Request $request) {
    $token = (string) config('app.cron_token');
    $given = (string) ($request->header('X-Cron-Token') ?: $request->query('token'));
    abort_if($token === '' || ! hash_equals($token, $given), 404);

    return response()->json(['sent' => \App\Console\Commands\SendTrainingReminders::dispatchReminders()]);
})->middleware('throttle:30,1');
Route::get('/lang/{locale}', function (\Illuminate\Http\Request $request, string $locale) {
    abort_unless(array_key_exists($locale, config('app.locales')), 404);
    $request->session()->put('locale', $locale);
    $request->user()?->update(['locale' => $locale]);

    return redirect()->to(\App\Support\LocaleLinks::translatePrevious($request, $locale));
})->name('lang');
Route::get('/media/{key}', [\App\Http\Controllers\MediaController::class, 'show'])->whereUuid('key')->name('media');
Route::get('/messages/unsubscribe/{user}', [\App\Http\Controllers\MessageController::class, 'unsubscribe'])->name('messages.unsubscribe');
// Open to guests: the first lessons of a course are a free preview; the controller asks for login/enrolment for the rest.
Route::get('/courses/{course}/lessons/{lesson}', [CourseController::class, 'lesson'])->name('courses.lesson');
Route::get('/offline', fn () => view('offline'))->name('offline');
Route::get('/trainings/{training}/calendar.ics', [TrainingController::class, 'calendar'])->name('trainings.calendar');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    Route::get('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\PasswordResetController::class, 'form'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
    Route::get('/two-factor-challenge', [\App\Http\Controllers\TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [\App\Http\Controllers\TwoFactorController::class, 'verify'])->middleware('throttle:two-factor');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/trainings/{training}/resources/{resource}/file', \App\Http\Controllers\ResourceDownloadController::class)->name('resources.download');
    Route::get('/security', [\App\Http\Controllers\TwoFactorController::class, 'show'])->name('security');
    Route::post('/security/two-factor', [\App\Http\Controllers\TwoFactorController::class, 'start'])->middleware('throttle:10,1')->name('two-factor.start');
    Route::post('/security/two-factor/confirm', [\App\Http\Controllers\TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
    Route::post('/security/two-factor/recovery', [\App\Http\Controllers\TwoFactorController::class, 'regenerate'])->middleware('throttle:5,1')->name('two-factor.recovery');
    Route::delete('/security/two-factor', [\App\Http\Controllers\TwoFactorController::class, 'disable'])->middleware('throttle:5,1')->name('two-factor.disable');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware(['signed', 'throttle:10,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:3,10')->name('verification.send');
    Route::get('/my', [TrainingController::class, 'mine'])->name('mine');
    Route::get('/registrations/{registration}/proof', [\App\Http\Controllers\PaymentController::class, 'proof'])->name('registrations.proof');
    Route::get('/enrollments/{enrollment}/proof', [\App\Http\Controllers\PaymentController::class, 'enrollmentProof'])->name('enrollments.proof');
    Route::post('/tracks/{track}/enroll', [\App\Http\Controllers\TrackController::class, 'enroll'])->name('tracks.enroll');
    Route::delete('/tracks/{track}/enroll', [\App\Http\Controllers\TrackController::class, 'cancel'])->name('tracks.cancel');
    Route::post('/tracks/{track}/posts', [\App\Http\Controllers\TrackController::class, 'post'])->middleware('throttle:20,1')->name('tracks.post');
    Route::delete('/tracks/{track}/posts/{post}', [\App\Http\Controllers\TrackController::class, 'destroyPost'])->name('tracks.post.destroy');
    Route::get('/tracks/{track}/certificate', [\App\Http\Controllers\TrackController::class, 'certificate'])->name('tracks.certificate');
    Route::post('/trainings/{training}/register', [TrainingController::class, 'register'])->name('trainings.register');
    Route::delete('/trainings/{training}/register', [TrainingController::class, 'cancel'])->name('trainings.cancel');

    Route::post('/courses/{course}/enroll', [CourseController::class, 'enroll'])->name('courses.enroll');
    Route::delete('/courses/{course}/enroll', [CourseController::class, 'leave'])->name('courses.leave');
    Route::post('/courses/{course}/lessons/{lesson}/complete', [CourseController::class, 'toggleComplete'])->name('courses.complete');

    Route::post('/trainings/{training}/reviews', [FeedbackController::class, 'review'])->name('trainings.review');
    Route::get('/trainings/{training}/certificate', [FeedbackController::class, 'trainingCertificate'])->name('trainings.certificate');
    Route::get('/courses/{course}/certificate', [FeedbackController::class, 'courseCertificate'])->name('courses.certificate');

    Route::post('/cafe', [CafeController::class, 'store'])->name('cafe.store')->middleware('throttle:10,1');
    Route::post('/cafe/{post}/replies', [CafeController::class, 'reply'])->name('cafe.reply')->middleware('throttle:20,1');
    Route::delete('/cafe/{post}', [CafeController::class, 'destroy'])->name('cafe.destroy');
    Route::delete('/cafe/{post}/replies/{reply}', [CafeController::class, 'destroyReply'])->name('cafe.reply.destroy');
    Route::post('/cafe/{post}/report', [CafeController::class, 'report'])->name('cafe.report')->middleware('throttle:10,1');
    Route::post('/u/{user}/follow', [PeopleController::class, 'follow'])->name('people.follow');
    Route::delete('/u/{user}/follow', [PeopleController::class, 'unfollow'])->name('people.unfollow');
    Route::get('/messages', [\App\Http\Controllers\MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{user}', [\App\Http\Controllers\MessageController::class, 'show'])->name('messages.show');
    Route::get('/messages/{user}/poll', [\App\Http\Controllers\MessageController::class, 'poll'])->middleware('throttle:120,1')->name('messages.poll');
    Route::post('/messages/{user}', [\App\Http\Controllers\MessageController::class, 'store'])->middleware('throttle:30,1')->name('messages.store');
    Route::post('/messages/{user}/block', [\App\Http\Controllers\MessageController::class, 'block'])->name('messages.block');
    Route::delete('/messages/{user}/block', [\App\Http\Controllers\MessageController::class, 'unblock'])->name('messages.unblock');
    Route::get('/profile', [PeopleController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [PeopleController::class, 'updateProfile'])->name('profile.update');

    Route::prefix('live/{training}')->group(function () {
        Route::get('/', [\App\Http\Controllers\LiveController::class, 'room'])->name('live.room');
        Route::middleware('throttle:1500,1')->group(function () {
            Route::get('/poll', [\App\Http\Controllers\LiveController::class, 'poll'])->name('live.poll');
            Route::post('/signal', [\App\Http\Controllers\LiveController::class, 'signal'])->name('live.signal');
        });
        Route::middleware('throttle:40,1')->post('/message', [\App\Http\Controllers\LiveController::class, 'message'])->name('live.message');
        Route::post('/hand', [\App\Http\Controllers\LiveController::class, 'hand'])->name('live.hand');
        Route::post('/speaker', [\App\Http\Controllers\LiveController::class, 'speaker'])->name('live.speaker');
        Route::post('/recording', [\App\Http\Controllers\LiveController::class, 'recording'])->name('live.recording');
        Route::post('/start', [\App\Http\Controllers\LiveController::class, 'start'])->name('live.start');
        Route::post('/end', [\App\Http\Controllers\LiveController::class, 'end'])->name('live.end');
    });
    Route::middleware('admin')->prefix('admin')->group(function () {
        Route::get('/blog', [\App\Http\Controllers\AdminBlogController::class, 'index'])->name('admin.blog.index');
        Route::get('/blog/create', [\App\Http\Controllers\AdminBlogController::class, 'create'])->name('admin.blog.create');
        Route::post('/blog', [\App\Http\Controllers\AdminBlogController::class, 'store'])->name('admin.blog.store');
        Route::get('/blog/{article}/edit', [\App\Http\Controllers\AdminBlogController::class, 'edit'])->name('admin.blog.edit');
        Route::put('/blog/{article}', [\App\Http\Controllers\AdminBlogController::class, 'update'])->name('admin.blog.update');
        Route::delete('/blog/{article}', [\App\Http\Controllers\AdminBlogController::class, 'destroy'])->name('admin.blog.destroy');
        Route::get('/earnings', [\App\Http\Controllers\AdminEarningsController::class, 'index'])->name('admin.earnings');
        Route::post('/earnings/settle', [\App\Http\Controllers\AdminEarningsController::class, 'settle'])->name('admin.earnings.settle');
        Route::get('/moderation', [\App\Http\Controllers\AdminModerationController::class, 'index'])->name('admin.moderation');
        Route::post('/moderation/posts/{post}/dismiss', [\App\Http\Controllers\AdminModerationController::class, 'dismiss'])->name('admin.posts.dismiss');
        Route::delete('/moderation/posts/{post}', [\App\Http\Controllers\AdminModerationController::class, 'destroy'])->name('admin.posts.destroy');
        Route::delete('/moderation/replies/{reply}', [\App\Http\Controllers\AdminModerationController::class, 'destroyReply'])->name('admin.replies.destroy');
    });
    Route::middleware('trainer')->prefix('trainer')->group(function () {
        Route::get('/', [TrainerController::class, 'index'])->name('trainer.index');
        Route::get('/tracks', [\App\Http\Controllers\TrainerTrackController::class, 'index'])->name('trainer.tracks.index');
        Route::get('/tracks/create', [\App\Http\Controllers\TrainerTrackController::class, 'create'])->name('trainer.tracks.create');
        Route::post('/tracks', [\App\Http\Controllers\TrainerTrackController::class, 'store'])->name('trainer.tracks.store');
        Route::get('/tracks/{track}/edit', [\App\Http\Controllers\TrainerTrackController::class, 'edit'])->name('trainer.tracks.edit');
        Route::put('/tracks/{track}', [\App\Http\Controllers\TrainerTrackController::class, 'update'])->name('trainer.tracks.update');
        Route::delete('/tracks/{track}', [\App\Http\Controllers\TrainerTrackController::class, 'destroy'])->name('trainer.tracks.destroy');
        Route::post('/enrollments/{enrollment}/confirm', [\App\Http\Controllers\PaymentController::class, 'confirmEnrollment'])->name('trainer.enrollments.confirm');
        Route::post('/enrollments/{enrollment}/reject', [\App\Http\Controllers\PaymentController::class, 'rejectEnrollment'])->name('trainer.enrollments.reject');
        Route::get('/courses', [TrainerCourseController::class, 'index'])->name('trainer.courses');
        Route::post('/courses', [TrainerCourseController::class, 'store'])->name('trainer.courses.store');
        Route::get('/courses/{course}/edit', [TrainerCourseController::class, 'edit'])->name('trainer.courses.edit');
        Route::put('/courses/{course}', [TrainerCourseController::class, 'update'])->name('trainer.courses.update');
        Route::delete('/courses/{course}', [TrainerCourseController::class, 'destroy'])->name('trainer.courses.destroy');
        Route::post('/courses/{course}/lessons', [TrainerCourseController::class, 'storeLesson'])->name('trainer.lessons.store');
        Route::put('/courses/{course}/lessons/{lesson}', [TrainerCourseController::class, 'updateLesson'])->name('trainer.lessons.update');
        Route::delete('/courses/{course}/lessons/{lesson}', [TrainerCourseController::class, 'destroyLesson'])->name('trainer.lessons.destroy');
        Route::get('/trainings/create', [TrainerController::class, 'create'])->name('trainer.create');
        Route::post('/trainings', [TrainerController::class, 'store'])->name('trainer.store');
        Route::delete('/trainings/{training}', [TrainerController::class, 'destroy'])->name('trainer.destroy');
        Route::get('/trainings/{training}/edit', [TrainerController::class, 'edit'])->name('trainer.edit');
        Route::put('/trainings/{training}', [TrainerController::class, 'update'])->name('trainer.update');
        Route::get('/trainings/{training}/attendees', [TrainerController::class, 'attendees'])->name('trainer.attendees');
        Route::get('/trainings/{training}/attendees.csv', [TrainerController::class, 'attendeesCsv'])->name('trainer.attendees.csv');

        Route::get('/earnings', [\App\Http\Controllers\PaymentController::class, 'earnings'])->name('trainer.earnings');
        Route::post('/registrations/{registration}/confirm', [\App\Http\Controllers\PaymentController::class, 'confirm'])->name('trainer.payments.confirm');
        Route::post('/registrations/{registration}/reject', [\App\Http\Controllers\PaymentController::class, 'reject'])->name('trainer.payments.reject');

        Route::get('/articles', [\App\Http\Controllers\TrainerArticleController::class, 'index'])->name('trainer.articles.index');
        Route::get('/articles/create', [\App\Http\Controllers\TrainerArticleController::class, 'create'])->name('trainer.articles.create');
        Route::post('/articles', [\App\Http\Controllers\TrainerArticleController::class, 'store'])->middleware('throttle:20,1')->name('trainer.articles.store');
        Route::get('/articles/{article}/edit', [\App\Http\Controllers\TrainerArticleController::class, 'edit'])->name('trainer.articles.edit');
        Route::put('/articles/{article}', [\App\Http\Controllers\TrainerArticleController::class, 'update'])->name('trainer.articles.update');
        Route::delete('/articles/{article}', [\App\Http\Controllers\TrainerArticleController::class, 'destroy'])->name('trainer.articles.destroy');

        Route::get('/trainings/{training}/materials', [TrainerMaterialsController::class, 'edit'])->name('trainer.materials');
        Route::put('/trainings/{training}/summary', [TrainerMaterialsController::class, 'updateSummary'])->name('trainer.summary');
        Route::post('/trainings/{training}/qa', [TrainerMaterialsController::class, 'storeQa'])->name('trainer.qa.store');
        Route::post('/trainings/{training}/qa/import', [TrainerMaterialsController::class, 'importQa'])->name('trainer.qa.import');
        Route::put('/trainings/{training}/qa/{qa}', [TrainerMaterialsController::class, 'updateQa'])->name('trainer.qa.update');
        Route::delete('/trainings/{training}/qa/{qa}', [TrainerMaterialsController::class, 'destroyQa'])->name('trainer.qa.destroy');
        Route::post('/trainings/{training}/recap', [TrainerMaterialsController::class, 'sendRecap'])->name('trainer.recap');
        Route::post('/trainings/{training}/resources', [TrainerMaterialsController::class, 'storeResource'])->name('trainer.resources.store');
        Route::delete('/trainings/{training}/resources/{resource}', [TrainerMaterialsController::class, 'destroyResource'])->name('trainer.resources.destroy');
    });
});
