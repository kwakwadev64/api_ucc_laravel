<?php

namespace Tests\Feature\Auth;

use App\Filament\Pages\TwoFactorAuthentication;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PanelTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_initial_enrollment_cannot_replace_an_active_factor(): void
    {
        $admin = $this->createAdmin();
        $google2fa = app('pragmarx.google2fa');
        $pendingKey = 'google2fa_pending_'.$admin->id;
        $secret = $google2fa->generateSecretKey();

        $this->actingAs($admin)->withSession([$pendingKey => $secret]);
        $challenge = route('filament.admin.pages.two-factor-authentication');
        $this->get(route('filament.admin.pages.dashboard'))->assertRedirect($challenge);
        $page = $this->get($challenge)->assertOk();

        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches));
        $this->postJson(app('livewire')->getUpdateUri(), [
            'components' => [[
                'snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5),
                'updates' => ['code' => $google2fa->getCurrentOtp($secret)],
                'calls' => [['path' => '', 'method' => 'enableTwoFactor', 'params' => []]],
            ]],
        ], ['X-Livewire' => 'true'])->assertOk();

        $this->assertSame($secret, $admin->refresh()->google2fa_secret);
        $originalRecoveryCodes = $admin->google2fa_recovery_codes;
        $this->assertCount(10, $originalRecoveryCodes);

        $anotherSecret = $google2fa->generateSecretKey();
        $this->withSession([$pendingKey => $anotherSecret]);
        Livewire::test(TwoFactorAuthentication::class)
            ->set('code', $google2fa->getCurrentOtp($anotherSecret))
            ->call('enableTwoFactor')
            ->assertHasErrors('code');

        $this->assertSame($secret, $admin->refresh()->google2fa_secret);
        $this->assertSame($originalRecoveryCodes, $admin->google2fa_recovery_codes);
    }

    public function test_totp_and_recovery_share_the_attempt_limit_and_recovery_is_single_use(): void
    {
        $admin = $this->createAdmin();
        $google2fa = app('pragmarx.google2fa');
        $secret = $google2fa->generateSecretKey();
        $admin->forceFill([
            'google2fa_secret' => $secret,
            'google2fa_enabled_at' => now(),
            'google2fa_recovery_codes' => [Hash::make('TESTCODE42')],
        ])->save();
        $this->actingAs($admin);

        $mock = $this->partialMock(get_class($google2fa), function ($mock) {
            $mock->shouldReceive('verifyKey')->times(5)->andReturn(false);
        });
        $this->app->instance('pragmarx.google2fa', $mock);
        $component = Livewire::test(TwoFactorAuthentication::class)->set('code', '000000');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $component->call('verifyTwoFactor')->assertHasErrors('code');
        }

        $component->set('recoveryCode', 'TESTC-ODE42')
            ->call('verifyRecoveryCode')
            ->assertHasErrors('recoveryCode')
            ->assertSee('Trop de tentatives');
        $this->assertCount(1, $admin->refresh()->google2fa_recovery_codes);

        $this->travel(301)->seconds();
        $component->call('verifyRecoveryCode')->assertRedirect(route('filament.admin.pages.dashboard'));
        $this->assertSame([], $admin->refresh()->google2fa_recovery_codes);

        Livewire::test(TwoFactorAuthentication::class)->set('recoveryCode', 'TESTC-ODE42')
            ->call('verifyRecoveryCode')->assertHasErrors('recoveryCode');
    }

    private function createAdmin(): User
    {
        return User::create([
            'first_name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'test-password',
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }
}
