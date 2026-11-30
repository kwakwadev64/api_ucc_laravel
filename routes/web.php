<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\FacebookAuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Page d'accueil
|--------------------------------------------------------------------------
*/

Route::redirect('/', 'https://fsiucc.com/');


/*
|--------------------------------------------------------------------------
| Routes d'authentification
|--------------------------------------------------------------------------
*/

require __DIR__ . '/auth.php';


/*
|--------------------------------------------------------------------------
| Pages publiques
|--------------------------------------------------------------------------
*/

Route::view('/politique-confidentialite', 'politique-confidentialite')
    ->name('politique.confidentialite');

Route::view('/suppression-donnees', 'suppression-donnees')
    ->name('suppression.donnees');

Route::view('/conditions-utilisation', 'conditions-utilisation')
    ->name('conditions.utilisation');


/*
|--------------------------------------------------------------------------
| Authentification Google
|--------------------------------------------------------------------------
*/

// Redirection vers Google.
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])
    ->middleware('throttle:10,1')
    ->name('google.redirect');

// Retour de Google après authentification.
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('google.callback');


/*
|--------------------------------------------------------------------------
| Authentification Facebook
|--------------------------------------------------------------------------
*/

// Redirection vers Facebook.
Route::get('/auth/facebook', [FacebookAuthController::class, 'redirect'])
    ->middleware('throttle:10,1')
    ->name('facebook.redirect');

// Retour de Facebook après authentification.
Route::get('/auth/facebook/callback', [FacebookAuthController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('facebook.callback');


/*
|--------------------------------------------------------------------------
| Réinitialisation du mot de passe
|--------------------------------------------------------------------------
*/

Route::get('/password-reset', function () {

    $token = request()->query('token');
    $email = request()->query('email');

    abort_unless(
        is_string($token) &&
        $token !== '' &&
        is_string($email) &&
        filter_var($email, FILTER_VALIDATE_EMAIL),
        400
    );

    return view('auth.password-reset', [
        'token' => $token,
        'email' => $email,
    ]);

})
    ->middleware('throttle:10,1')
    ->name('password.reset.page');
