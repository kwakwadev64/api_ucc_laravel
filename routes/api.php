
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
use App\Http\Controllers\Api\HubNotificationController;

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
use App\Http\Controllers\Api\DeviceTokenController;
use App\Http\Controllers\Api\NotificationPreferenceController;
use App\Http\Middleware\EnsureAccountIsActive;

/*
|--------------------------------------------------------------------------
| Routes d'authentification
|--------------------------------------------------------------------------
*/

Route::name('api.')->group(__DIR__ . '/auth.php');


/*
|--------------------------------------------------------------------------
| Informations publiques de l'application
|--------------------------------------------------------------------------
*/

Route::get('/app-version', [AppVersionController::class, 'show'])
    ->middleware('throttle:30,1');

Route::get('/register-options', [RegisterOptionController::class, 'index'])
    ->middleware('throttle:30,1');


/*
|--------------------------------------------------------------------------
| Authentification Google
|--------------------------------------------------------------------------
*/

Route::post('/auth/google/exchange', [GoogleAuthController::class, 'exchange'])
    ->middleware('throttle:10,1');

Route::post('/auth/google/complete-registration', [
    GoogleAuthController::class,
    'completeRegistration'
])->middleware('throttle:5,1');


/*
|--------------------------------------------------------------------------
| Vérification de l'identifiant
|--------------------------------------------------------------------------
*/

Route::post('/verifier-identifiant', [
    IdentifiantController::class,
    'verifier'
])->middleware('throttle:5,1');


/*
|--------------------------------------------------------------------------
| Authentification Facebook
|--------------------------------------------------------------------------
*/

Route::prefix('auth/facebook')->group(function () {

    Route::post('/exchange', [FacebookAuthController::class, 'exchange'])
        ->middleware('throttle:10,1');

    Route::post('/complete-registration', [
        FacebookAuthController::class,
        'completeRegistration'
    ])->middleware('throttle:5,1');

});


/*
|--------------------------------------------------------------------------
| Authentification du site web
|--------------------------------------------------------------------------
*/

Route::post('/login-site', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');


/*
|--------------------------------------------------------------------------
| Tutoriels publics
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:60,1')->group(function () {

    Route::get('/tutorials', [TutorialController::class, 'index']);

    Route::get('/tutorials/{tutorial}', [TutorialController::class, 'show']);

});


/*
|--------------------------------------------------------------------------
| Téléchargement des photos
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    EnsureAccountIsActive::class,
    'throttle:60,1',
])->group(function () {

    Route::get('/photos/{id}/download', [
        PhotoController::class,
        'download'
    ])->middleware('throttle:20,1');

});


/*
|--------------------------------------------------------------------------
| Routes publiques du site
|--------------------------------------------------------------------------
*/

Route::middleware('throttle:60,1')->group(function () {

    Route::get('/accueil-site', [
        \App\Http\Controllers\site\HomeController::class,
        'getHomeData'
    ]);

    Route::get('/galerie-site', [
        PhotoFamilleController::class,
        'index'
    ]);

    Route::get('/actualites', [
        ActualiteController::class,
        'index'
    ]);

    Route::get('/actualites/{id}', [
        NewsController::class,
        'show'
    ]);

    Route::get('/equipes-site', [
        \App\Http\Controllers\site\EquipeController::class,
        'index'
    ]);

});

// Formulaire de contact : limitation plus stricte.
Route::post('/contact-site', [
    \App\Http\Controllers\site\MailController::class,
    'sendMail'
])->middleware('throttle:3,1');


/*
|--------------------------------------------------------------------------
| Chatbot public
|--------------------------------------------------------------------------
*/

// Informations publiques de l'UCC uniquement.
Route::post('/public/chatbot/message', [
    ChatbotController::class,
    'publicMessage'
])->middleware('throttle:5,1');


/*
|--------------------------------------------------------------------------
| Routes réservées aux utilisateurs authentifiés
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    EnsureAccountIsActive::class,
    'throttle:120,1',
    'cache.headers:private;no_store',
])->group(function () {


    /*
    |--------------------------------------------------------------------------
    | Demandes de changement de promotion
    |--------------------------------------------------------------------------
    */

    Route::get('/promotion-requests/current', [
        PromotionRequestController::class,
        'current'
    ]);

    Route::post('/promotion-requests', [
        PromotionRequestController::class,
        'store'
    ])->middleware('throttle:5,1,promotion-requests:');


    /*
    |--------------------------------------------------------------------------
    | Notifications FSI Hub
    |--------------------------------------------------------------------------
    */

    Route::prefix('notifications')->group(function () {

        // Liste des notifications de l'utilisateur connecté
        Route::get('/', [
            HubNotificationController::class,
            'index'
        ]);

        // Nombre de notifications non lues
        Route::get('/unread-count', [
            HubNotificationController::class,
            'unreadCount'
        ]);

        // Marquer toutes les notifications comme lues
        Route::patch('/read-all', [
            HubNotificationController::class,
            'markAllAsRead'
        ]);

        // Consulter une notification précise
        Route::get('/{recipientId}', [
            HubNotificationController::class,
            'show'
        ]);

        // Marquer une notification comme lue
        Route::patch('/{recipientId}/read', [
            HubNotificationController::class,
            'markAsRead'
        ]);

    });


    /*
    |--------------------------------------------------------------------------
    | Cours
    |--------------------------------------------------------------------------
    */

    Route::get('/courses', [
        CourseController::class,
        'index'
    ]);

    Route::get('/courses/{course}', [
        CourseController::class,
        'show'
    ]);

    Route::post('/courses', [
        CourseController::class,
        'store'
    ])->middleware('throttle:10,1');

    Route::put('/courses/{course}', [
        CourseController::class,
        'update'
    ])->middleware('throttle:10,1');

    Route::delete('/courses/{course}', [
        CourseController::class,
        'destroy'
    ])->middleware('throttle:10,1');

    Route::get('/courses/{course}/download', [
        CourseController::class,
        'download'
    ])->middleware('throttle:30,1')->name('api.courses.download');


    /*
    |--------------------------------------------------------------------------
    | Horaires des cours
    |--------------------------------------------------------------------------
    */

    Route::prefix('course-schedules')->group(function () {

        Route::get('/', [
            ScheduleController::class,
            'indexCourses'
        ]);

        Route::post('/', [
            ScheduleController::class,
            'storeCourse'
        ])->middleware('throttle:10,1');

    });


    /*
    |--------------------------------------------------------------------------
    | Horaires des examens
    |--------------------------------------------------------------------------
    */

    Route::prefix('exam-schedules')->group(function () {

        Route::get('/', [
            ScheduleController::class,
            'indexExams'
        ]);

        Route::post('/', [
            ScheduleController::class,
            'storeExam'
        ])->middleware('throttle:10,1');

    });


    /*
    |--------------------------------------------------------------------------
    | Gestion commune des horaires
    |--------------------------------------------------------------------------
    */

    Route::get('/schedules/{schedule}', [
        ScheduleController::class,
        'show'
    ]);

    Route::get('/schedules/{schedule}/download', [
        ScheduleController::class,
        'download'
    ])->middleware('throttle:30,1')->name('api.schedules.download');

    Route::put('/schedules/{schedule}', [
        ScheduleController::class,
        'update'
    ])->middleware('throttle:10,1');

    Route::delete('/schedules/{schedule}', [
        ScheduleController::class,
        'destroy'
    ])->middleware('throttle:10,1');


    /*
    |--------------------------------------------------------------------------
    | Archives
    |--------------------------------------------------------------------------
    */

    Route::prefix('archives')->group(function () {

        Route::get('/', [
            ArchiveController::class,
            'index'
        ]);

        Route::get('/{archive}', [
            ArchiveController::class,
            'show'
        ]);

        Route::get('/{archive}/download', [
            ArchiveController::class,
            'download'
        ])->middleware('throttle:30,1')->name('api.archives.download');

    });


    /*
    |--------------------------------------------------------------------------
    | Vérification des résultats académiques
    |--------------------------------------------------------------------------
    */

    Route::post('/academic-results/check', [
        AcademicResultController::class,
        'check'
    ])->middleware('throttle:10,1,academic-results:');


    /*
    |--------------------------------------------------------------------------
    | Motifs de recours
    |--------------------------------------------------------------------------
    */

    Route::get('/appeal-reasons', [
        AppealReasonController::class,
        'index'
    ]);


    /*
    |--------------------------------------------------------------------------
    | Recours académiques
    |--------------------------------------------------------------------------
    */

    Route::get('/recours/options', [
        RecoursController::class,
        'options'
    ]);

    Route::get('/recours/{recours}/attachments/{attachment}', [
        RecoursController::class,
        'download'
    ])->middleware('throttle:20,1');

    Route::get('/recours', [
        RecoursController::class,
        'index'
    ]);

    Route::post('/recours', [
        RecoursController::class,
        'store'
    ])->middleware('throttle:5,1,recours:');

    Route::get('/recours/{recours}', [
        RecoursController::class,
        'show'
    ]);


    /*
    |--------------------------------------------------------------------------
    | Calendrier académique
    |--------------------------------------------------------------------------
    */

    Route::prefix('academic-calendars')->group(function () {

        Route::get('/', [
            AcademicCalendarController::class,
            'index'
        ]);

        Route::get('/{academicCalendar}', [
            AcademicCalendarController::class,
            'show'
        ]);

        Route::get('/{academicCalendar}/download', [
            AcademicCalendarController::class,
            'download'
        ])->middleware('throttle:30,1')->name('api.academic-calendars.download');

    });


    /*
|--------------------------------------------------------------------------
| Appareils et tokens Expo
|--------------------------------------------------------------------------
*/

Route::prefix('device-tokens')->group(function () {

    // Enregistrer ou actualiser un appareil
    Route::post('/', [
        DeviceTokenController::class,
        'store'
    ])->middleware('throttle:10,1');

    // Supprimer un appareil enregistré
    Route::delete('/{id}', [
        DeviceTokenController::class,
        'destroy'
    ])->middleware('throttle:10,1');

});

Route::prefix('notification-preferences')->group(function () {
    Route::get('/', [NotificationPreferenceController::class, 'index']);

    Route::put('/', [NotificationPreferenceController::class, 'update'])
        ->middleware('throttle:30,1');
});




    /*
    |--------------------------------------------------------------------------
    | Chatbot étudiant
    |--------------------------------------------------------------------------
    */

    Route::post('/chatbot/message', [
        ChatbotController::class,
        'studentMessage'
    ])->middleware('throttle:10,1');

});
