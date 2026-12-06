<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use Laravel\Pulse\Facades\Pulse;

use App\Models\Schedule;
use App\Observers\ScheduleObserver;

use App\Models\Actualite;
use App\Observers\ActualiteObserver;

use App\Models\AcademicYear;
use App\Models\Faculty;
use App\Models\Promotion;
use App\Observers\AcademicReferenceObserver;
use App\Models\AppealReason;
use App\Observers\AppealReasonObserver;

use App\Models\Archive;
use App\Observers\ArchiveObserver;

use App\Models\Course;
use App\Observers\CourseObserver;
use App\Policies\CoursePolicy;

use App\Models\Recours;
use App\Observers\RecoursObserver;

use App\Models\Book;
use App\Observers\BookObserver;
use App\Models\Tutorial;
use App\Observers\TutorialObserver;

use App\Models\Membre;
use App\Models\SectionEquipe;
use App\Observers\PublicTeamObserver;
use App\Models\PhotoFamille;
use App\Observers\PhotoFamilleObserver;

use App\Models\PromotionRequest;
use App\Observers\PromotionRequestObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Observer des actualités
        Actualite::observe(ActualiteObserver::class);

        // Observer des horaires
        Schedule::observe(ScheduleObserver::class);

        // Observer des archives
        Archive::observe(ArchiveObserver::class);

        // Observer des cours
        Course::observe(CourseObserver::class);

        // Observer des photos de famille
PhotoFamille::observe(PhotoFamilleObserver::class);

PromotionRequest::observe(PromotionRequestObserver::class);

        // Observer des recours
        Recours::observe(RecoursObserver::class);


        // Seul un super administrateur actif peut ouvrir /pulse
        // (même règle que canAccessPanel() dans le modèle User)
        Gate::define('viewPulse', function (User $user) {
            return $user->role === 'super_admin'
                && $user->is_active === true;
        });

        // Ton modèle n'a pas de colonne "name" : on indique à Pulse
        // comment afficher les utilisateurs dans ses cartes
        Pulse::user(fn ($user) => [
            'name'   => $user->getFilamentName(),
            'extra'  => $user->email,
            'avatar' => null,
        ]);
        // Observer des tutoriels
        Tutorial::observe(TutorialObserver::class);
        Book::observe(BookObserver::class);
        AppealReason::observe(AppealReasonObserver::class);
        Membre::observe(PublicTeamObserver::class);
        SectionEquipe::observe(PublicTeamObserver::class);
        AcademicYear::observe(AcademicReferenceObserver::class);
        Faculty::observe(AcademicReferenceObserver::class);
        Promotion::observe(AcademicReferenceObserver::class);

        // Forcer HTTPS en production
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        /*
        |--------------------------------------------------------------------------
        | Reset Password URL
        |--------------------------------------------------------------------------
        */

        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return 'fsihub:///password-reset?'
                . http_build_query([
                    'token' => $token,
                    'email' => $notifiable->getEmailForPasswordReset(),
                ]);
        });

        /*
        |--------------------------------------------------------------------------
        | Email Verification URL
        |--------------------------------------------------------------------------
        */

        VerifyEmail::createUrlUsing(function (object $notifiable) {
            $verificationUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ]
            );

            return config('app.frontend_url')
                . '/verify-email?url='
                . urlencode($verificationUrl);
        });

        /*
        |--------------------------------------------------------------------------
        | Policies
        |--------------------------------------------------------------------------
        */

        Gate::policy(
            Course::class,
            CoursePolicy::class
        );
    }
}
