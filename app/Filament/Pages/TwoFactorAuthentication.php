<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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

        if (!$this->isEnabled) {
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
        $this->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = auth()->user();

        $secret = session()->get(
            'google2fa_pending_' . $user->id
        );

        if (!$secret) {
            $this->prepareSetup();

            Notification::make()
                ->title('Configuration expirée')
                ->body('Scannez à nouveau le QR code.')
                ->warning()
                ->send();

            return;
        }

        $google2fa = app('pragmarx.google2fa');

        if (!$google2fa->verifyKey($secret, $this->code, 1)) {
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

        // Enregistrer définitivement la configuration.
        $user->google2fa_secret = $secret;
        $user->google2fa_recovery_codes = $hashedCodes;
        $user->google2fa_enabled_at = now();

        $user->save();

        // Marquer cette session comme vérifiée.
        session()->put(
            'filament_2fa_verified_' . $user->id,
            true
        );

        session()->forget('google2fa_pending_' . $user->id);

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
        $this->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $user = auth()->user();

        $google2fa = app('pragmarx.google2fa');

        if (!$google2fa->verifyKey(
            $user->google2fa_secret,
            $this->code,
            1
        )) {
            $this->addError('code', 'Code incorrect. Réessayez.');

            return;
        }

        session()->put(
            'filament_2fa_verified_' . $user->id,
            true
        );

        $this->redirect(
            route('filament.admin.pages.dashboard')
        );
    }

    /**
     * Vérifier et consommer un code de récupération.
     */
    public function verifyRecoveryCode(): void
    {
        $this->validate([
            'recoveryCode' => ['required', 'string', 'min:8', 'max:20'],
        ]);

        $user = auth()->user();

        $submittedCode = Str::upper(
            str_replace('-', '', trim($this->recoveryCode))
        );

        $codes = $user->google2fa_recovery_codes ?? [];

        foreach ($codes as $index => $hashedCode) {
            if (Hash::check($submittedCode, $hashedCode)) {
                // Supprimer le code utilisé.
                unset($codes[$index]);

                $user->google2fa_recovery_codes = array_values($codes);
                $user->save();

                session()->put(
                    'filament_2fa_verified_' . $user->id,
                    true
                );

                $this->redirect(
                    route('filament.admin.pages.dashboard')
                );

                return;
            }
        }

        $this->addError(
            'recoveryCode',
            'Code de récupération invalide ou déjà utilisé.'
        );
    }
}
