<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\AuditTrail;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TwoFactorAuthentication extends Page
{
    // Utiliser le layout simple pour masquer la sidebar du panel.
    protected static string $layout = 'filament-panels::components.layout.simple';

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $title = 'Authentification à deux facteurs';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.two-factor-authentication';

    public string $code = '';

    public string $recoveryCode = '';

    public ?string $qrCodeDataUri = null;

    public bool $isEnabled = false;

    public array $recoveryCodes = [];

    /**
     * Vérifier l'autorisation d'accès à cette page.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user
            && $user->is_active
            && $user->role === 'super_admin';
    }

    /**
     * Initialiser la page.
     */
    public function mount(): void
    {
        $user = auth()->user();

        $this->isEnabled = !empty($user->google2fa_secret)
            && !empty($user->google2fa_enabled_at);

        if (!$user->google2fa_secret && !$user->google2fa_enabled_at) {
            $this->prepareSetup();
        }
    }

    /**
     * Préparer le secret et le QR code.
     */
    protected function prepareSetup(): void
    {
        $user = auth()->user();

        $sessionKey = 'google2fa_pending_' . $user->id;

        $secret = session()->get($sessionKey);

        if (!$secret) {
            $google2fa = app('pragmarx.google2fa');

            $secret = $google2fa->generateSecretKey();

            session()->put($sessionKey, $secret);
        }

        $google2fa = app('pragmarx.google2fa');

        $this->qrCodeDataUri = $google2fa->getQRCodeInline(
            config('app.name', 'FSI Hub'),
            $user->email,
            $secret,
            250
        );
    }

    /**
     * Activer la 2FA après validation du premier code.
     */
    public function enableTwoFactor(): void
    {
        abort_unless(static::canAccess(), 403);

        $audit = app(AuditTrail::class);
        $audit->authentication('auth.2fa', 'failed');

        $this->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = auth()->user();
        $pendingKey = 'google2fa_pending_' . $user->id;
        $secret = session()->get($pendingKey);

        $this->ensureCanEnroll($user);

        if (!$secret) {
            $this->prepareSetup();

            Notification::make()
                ->title('Configuration expirée')
                ->body('Scannez à nouveau le QR code.')
                ->warning()
                ->send();

            return;
        }

        $this->limitAttempts($user, 'code');

        if (!app('pragmarx.google2fa')->verifyKey($secret, $this->code, 1)) {
            $this->addError('code', 'Code incorrect. Réessayez.');

            return;
        }

        // Générer 10 codes de récupération.
        $plainCodes = [];
        $hashedCodes = [];

        for ($i = 0; $i < 10; $i++) {
            $recoveryCode = Str::upper(Str::random(10));

            $plainCodes[] = substr($recoveryCode, 0, 5)
                . '-'
                . substr($recoveryCode, 5, 5);

            $hashedCodes[] = Hash::make($recoveryCode);
        }

        $user->getConnection()->transaction(function () use ($user, $secret, $hashedCodes) {
            $currentUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->ensureCanEnroll($currentUser);

            $currentUser->google2fa_secret = $secret;
            $currentUser->google2fa_recovery_codes = $hashedCodes;
            $currentUser->google2fa_enabled_at = now();
            $currentUser->save();
        });

        $this->markSessionVerified($user);
        $audit->authentication('auth.2fa', 'success');
        session()->forget($pendingKey);

        // Afficher les codes une seule fois.
        $this->recoveryCodes = $plainCodes;

        $this->isEnabled = true;
        $this->qrCodeDataUri = null;
        $this->code = '';

        Notification::make()
            ->title('Authentification à deux facteurs activée')
            ->success()
            ->send();
    }

    /**
     * Vérifier le code lors d'une connexion ultérieure.
     */
    public function verifyTwoFactor(): void
    {
        abort_unless(static::canAccess(), 403);

        $audit = app(AuditTrail::class);
        $audit->authentication('auth.2fa', 'failed');

        $this->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = auth()->user();
        $this->limitAttempts($user, 'code');

        $google2fa = app('pragmarx.google2fa');

        if (!$user->google2fa_enabled_at || !$user->google2fa_secret || !$google2fa->verifyKey(
            $user->google2fa_secret,
            $this->code,
            1
        )) {
            $this->addError('code', 'Code incorrect. Réessayez.');

            return;
        }

        $this->markSessionVerified($user);
        $audit->authentication('auth.2fa', 'success');

        $this->redirect(
            route('filament.admin.pages.dashboard')
        );
    }

    /**
     * Vérifier et consommer un code de récupération.
     */
    public function verifyRecoveryCode(): void
    {
        abort_unless(static::canAccess(), 403);

        $audit = app(AuditTrail::class);
        $audit->authentication('auth.2fa', 'failed');

        $this->validate([
            'recoveryCode' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $user = auth()->user();
        $this->limitAttempts($user, 'recoveryCode');

        $submittedCode = Str::upper(
            str_replace('-', '', trim($this->recoveryCode))
        );

        $accepted = $user->getConnection()->transaction(function () use ($user, $submittedCode) {
            $currentUser = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($currentUser->is_active && $currentUser->role === 'super_admin', 403);

            if (!$currentUser->google2fa_enabled_at || !$currentUser->google2fa_secret) {
                return false;
            }

            $codes = $currentUser->google2fa_recovery_codes ?? [];

            foreach ($codes as $index => $hashedCode) {
                if (Hash::check($submittedCode, $hashedCode)) {
                    unset($codes[$index]);
                    $currentUser->google2fa_recovery_codes = array_values($codes);
                    $currentUser->save();

                    return true;
                }
            }

            return false;
        });

        if ($accepted) {
            $this->markSessionVerified($user);
            $audit->authentication('auth.2fa', 'success');
            $this->redirect(route('filament.admin.pages.dashboard'));

            return;
        }

        $this->addError(
            'recoveryCode',
            'Code de récupération invalide ou déjà utilisé.'
        );
    }

    protected function ensureCanEnroll(User $user): void
    {
        abort_unless($user->is_active && $user->role === 'super_admin', 403);

        if ($user->google2fa_secret || $user->google2fa_enabled_at) {
            throw ValidationException::withMessages([
                'code' => 'Utilisez votre authentification à deux facteurs déjà configurée.',
            ]);
        }
    }

    protected function limitAttempts(User $user, string $field): void
    {
        $key = 'filament-2fa:' . $user->id;

        if (RateLimiter::hit($key, 300) > 5) {
            throw ValidationException::withMessages([
                $field => 'Trop de tentatives. Réessayez dans ' . RateLimiter::availableIn($key) . ' secondes.',
            ]);
        }
    }

    protected function markSessionVerified(User $user): void
    {
        RateLimiter::clear('filament-2fa:' . $user->id);
        session()->put('filament_2fa_verified_' . $user->id, true);
    }
}
