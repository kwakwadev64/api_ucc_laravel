<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\RegisterOptionController;
use App\Http\Controllers\Api\ChatbotController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\ArchiveController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\AcademicCalendarController;
use App\Http\Controllers\Api\AcademicResultController;
use App\Http\Controllers\Api\AppealReasonController;
use App\Http\Controllers\Api\RecoursController;
use App\Http\Controllers\Api\TutorialController;

use App\Http\Controllers\site\PhotoFamilleController;
use App\Http\Controllers\site\AuthController;
use App\Http\Controllers\site\PhotoController;
use App\Http\Controllers\site\NewsController;
use App\Http\Controllers\ActualiteController;

use App\Http\Controllers\Auth\IdentifiantController;
use App\Http\Controllers\Api\PromotionRequestController;
use App\Http\Controllers\Api\GoogleAuthController;
use App\Http\Controllers\Api\FacebookAuthController;
use App\Http\Controllers\Api\AppVersionController;

require __DIR__.'/auth.php';



Route::get('/app-version', [AppVersionController::class, 'show'])
    ->middleware('throttle:30,1');
//Options inscription

Route::get(
    '/register-options',
    [RegisterOptionController::class, 'index']
);


Route::post('/auth/google/exchange', [GoogleAuthController::class, 'exchange'])
    ->middleware('throttle:10,1');

//verifier l'identifiant
Route::post('/verifier-identifiant', [IdentifiantController::class, 'verifier'])
    ->middleware('throttle:10,1');

Route::post('/auth/google/complete-registration', [
    GoogleAuthController::class,
    'completeRegistration'
])->middleware('throttle:5,1');




Route::prefix('auth/facebook')->group(function () {
    Route::post('/exchange', [FacebookAuthController::class, 'exchange'])
        ->middleware('throttle:10,1');

    Route::post('/complete-registration', [FacebookAuthController::class, 'completeRegistration'])
        ->middleware('throttle:5,1');
});

//Route pour le site web
// Route publique pour se connecter
Route::post('/login-site', [AuthController::class, 'login']);


Route::get('/tutorials', [TutorialController::class, 'index']);
Route::get('/tutorials/{tutorial}', [TutorialController::class, 'show']);
// Routes protégées par Sanctum

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/photos/{id}/download', [PhotoController::class, 'download']);
});
Route::get('/accueil-site', [\App\Http\Controllers\site\HomeController::class, 'getHomeData']);
Route::post('/contact-site', [\App\Http\Controllers\site\MailController::class, 'sendMail']);
Route::get('/galerie-site', [PhotoFamilleController::class, 'index']);
Route::get('/actualites', [ActualiteController::class, 'index']);
Route::get('/actualites/{id}', [NewsController::class, 'show']);
Route::get('/equipes-site', [\App\Http\Controllers\site\EquipeController::class, 'index']);

// Chatbot public : informations UCC publiées uniquement.
Route::post(
    '/public/chatbot/message',
    [ChatbotController::class, 'publicMessage']
)->middleware('throttle:5,1');

//Routes protégées

Route::middleware(['auth:sanctum'])->group(function () {

    Route::get('/promotion-requests/current', [PromotionRequestController::class, 'current']);
    Route::post('/promotion-requests', [PromotionRequestController::class, 'store']);

    /*
    |--------------------------------------------------------------------------
    | Cours
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/courses',
        [CourseController::class, 'index']
    );

    Route::get(
        '/courses/{course}',
        [CourseController::class, 'show']
    );

    Route::post(
        '/courses',
        [CourseController::class, 'store']
    );

    Route::put(
        '/courses/{course}',
        [CourseController::class, 'update']
    );

    Route::delete(
        '/courses/{course}',
        [CourseController::class, 'destroy']
    );

    Route::get(
        '/courses/{course}/download',
        [CourseController::class, 'download']
    );

    /*
    |--------------------------------------------------------------------------
    | Horaires des cours
    |--------------------------------------------------------------------------
    */

    Route::prefix('course-schedules')->group(function () {

        Route::get(
            '/',
            [ScheduleController::class, 'indexCourses']
        );

        Route::post(
            '/',
            [ScheduleController::class, 'storeCourse']
        );

    });

    /*
    |--------------------------------------------------------------------------
    | Horaires des examens
    |--------------------------------------------------------------------------
    */

    Route::prefix('exam-schedules')->group(function () {

        Route::get(
            '/',
            [ScheduleController::class, 'indexExams']
        );

        Route::post(
            '/',
            [ScheduleController::class, 'storeExam']
        );

    });

    /*
    |--------------------------------------------------------------------------
    | Gestion commune des horaires
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/schedules/{schedule}',
        [ScheduleController::class, 'show']
    );

    Route::put(
        '/schedules/{schedule}',
        [ScheduleController::class, 'update']
    );

    Route::delete(
        '/schedules/{schedule}',
        [ScheduleController::class, 'destroy']
    );


     /*
    |--------------------------------------------------------------------------
     Archives
    |--------------------------------------------------------------------------
    */


    Route::prefix('archives')->group(function () {
    Route::get('/', [ArchiveController::class, 'index']);
    Route::get('/{archive}', [ArchiveController::class, 'show']);


});


Route::post('/academic-results/check', [AcademicResultController::class, 'check']);

Route::get('/appeal-reasons', [AppealReasonController::class, 'index']);



 Route::get('/recours/options', [RecoursController::class, 'options']);
Route::get('/recours/{recours}/attachments/{attachment}', [RecoursController::class, 'download']);
Route::get('/recours', [RecoursController::class, 'index']);
Route::post('/recours', [RecoursController::class, 'store']);

Route::get('/recours/{recours}', [RecoursController::class, 'show']);


 /*
    |--------------------------------------------------------------------------
     Calendrier academique
    |--------------------------------------------------------------------------
    */

Route::prefix('academic-calendars')->group(function () {
    Route::get('/', [AcademicCalendarController::class, 'index']);
    Route::get('/{academicCalendar}', [AcademicCalendarController::class, 'show']);
});





    // Chatbot étudiant : contexte limité aux données accessibles à l'étudiant connecté.
    Route::post(
    '/chatbot/message',
    [ChatbotController::class, 'studentMessage']
)->middleware('throttle:10,1');
});
