<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\Auth\ProfileController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\HomeController;
use App\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes publiques d'authentification
|--------------------------------------------------------------------------
*/

// Inscription : maximum 3 tentatives par minute.
Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware('throttle:3,1')
    ->name('register');

// Connexion : maximum 5 tentatives par minute.
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('login');

// Demande de réinitialisation du mot de passe.
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('throttle:3,1')
    ->name('password.email');

// Réinitialisation du mot de passe.
Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('password.store');


/*
|--------------------------------------------------------------------------
| Routes réservées aux utilisateurs authentifiés
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth:sanctum',
    EnsureAccountIsActive::class,
    'throttle:60,1',
    'cache.headers:private;no_store',
])->group(function () {

    // Informations de l'utilisateur connecté.
    Route::get('/me', function (Request $request) {
        return response()->json([
            'user' => $request->user()
        ]);
    });

    // Modification du profil.
    Route::post('/update-profile', [ProfileController::class, 'update'])
        ->middleware('throttle:10,1');

    // Modification du mot de passe.
    Route::post('/profile/password/update', [PasswordController::class, 'update'])
        ->middleware('throttle:5,1');

    // Déconnexion.
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('throttle:10,1')
        ->name('logout');

    // Renvoi de l'e-mail de vérification.
    Route::post('/email/verification-notification', [
        EmailVerificationNotificationController::class,
        'store'
    ])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Données de la page d'accueil.
    Route::get('/home', [HomeController::class, 'getHomeData']);
});


/*
|--------------------------------------------------------------------------
| Vérification de l'adresse e-mail
|--------------------------------------------------------------------------
*/

Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)
    ->middleware([
        'signed',
        'throttle:6,1',
    ])
    ->name('verification.verify');
