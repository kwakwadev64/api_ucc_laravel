<?php

namespace App\Filament\Pages\Auth;

use App\Services\AuditTrail;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        $audit = app(AuditTrail::class);

        try {
            $response = parent::authenticate();
        } catch (ValidationException $exception) {
            $audit->authentication('auth.login', 'failed');

            throw $exception;
        }

        $audit->authentication('auth.login', $response ? 'incomplete' : 'failed');

        return $response;
    }
}
