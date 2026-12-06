<?php

namespace Tests\Feature;

use App\Filament\Resources\AuditLogResource\Pages\ListAuditLogs;
use App\Models\AuditLog;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_login_logout_and_model_changes_are_correlated_without_secrets(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['login' => $user->email, 'password' => 'audit-wrong-secret'])
            ->assertUnauthorized();

        $token = $this->postJson('/api/login', ['login' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->json('token');

        Route::middleware('auth:sanctum')->patch('/api/audit-test/{user}', function (User $user) {
            $user->update(['first_name' => 'audit-private-name']);

            return response()->noContent();
        })->middleware(SubstituteBindings::class)->name('audit-test.update');

        $this->withToken($token)->patchJson('/api/audit-test/'.$user->id.'?secret=audit-query-secret')
            ->assertNoContent();

        $request = AuditLog::query()->where('route', 'audit-test.update')->where('event', 'http.request')->sole();
        $change = AuditLog::query()->where('request_id', $request->request_id)->where('event', 'model.updated')->sole();

        $this->assertSame($user->id, $change->actor_id);
        $this->assertSame('api', $change->source);
        $this->assertSame((string) $user->id, $request->subject_id);
        $this->assertSame(['fields' => ['first_name']], $change->details);

        $this->postJson('/api/logout')->assertOk();
        foreach (['auth.login' => 200, 'auth.logout' => 200] as $event => $status) {
            $this->assertDatabaseHas('audit_logs', [
                'actor_id' => $user->id,
                'source' => 'api',
                'event' => $event,
                'outcome' => 'success',
                'http_status' => $status,
            ]);
        }

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => null,
            'event' => 'auth.login',
            'outcome' => 'failed',
            'http_status' => 401,
        ]);

        $journal = AuditLog::all()->toJson();
        foreach ([$token, 'audit-wrong-secret', 'audit-private-name', 'audit-query-secret'] as $secret) {
            $this->assertStringNotContainsString($secret, $journal);
        }
    }

    public function test_a_rolled_back_change_leaves_only_the_failed_http_request(): void
    {
        $user = User::factory()->create();
        Route::post('/audit-rollback', function () use ($user) {
            DB::transaction(function () use ($user) {
                $user->update(['first_name' => 'rolled back']);

                throw new RuntimeException('rollback fixture');
            });
        })->name('audit-rollback');

        $this->postJson('/audit-rollback')->assertServerError();

        $this->assertDatabaseHas('audit_logs', ['route' => 'audit-rollback', 'outcome' => 'failed', 'http_status' => 500]);
        $this->assertDatabaseMissing('audit_logs', ['route' => 'audit-rollback', 'event' => 'model.updated']);
    }

    public function test_filament_logs_login_attempts_and_restricts_the_audit_page(): void
    {
        $url = route('filament.admin.resources.journal-audit.index');
        $login = route('filament.admin.auth.login');

        $this->get($url)->assertRedirect($login);

        $admin = User::factory()->create(['role' => 'super_admin']);
        $snapshot = $this->componentSnapshot($login, '.login');

        $authenticate = function (string $snapshot, string $password) use ($admin) {
            return $this->postJson(app('livewire')->getUpdateUri(), ['components' => [[
                'snapshot' => $snapshot,
                'updates' => ['data.email' => $admin->email, 'data.password' => $password],
                'calls' => [['path' => '', 'method' => 'authenticate', 'params' => []]],
            ]]], ['X-Livewire' => 'true'])->assertOk();
        };

        $failed = $authenticate($snapshot, 'audit-filament-wrong-password');
        $authenticate($failed->json('components.0.snapshot'), 'password');

        $this->assertDatabaseHas('audit_logs', [
            'source' => 'filament', 'event' => 'auth.login', 'outcome' => 'failed', 'operation' => 'Login::authenticate',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'source' => 'filament', 'event' => 'auth.login', 'outcome' => 'incomplete', 'actor_id' => $admin->id,
        ]);

        $google2fa = app('pragmarx.google2fa');
        $secret = $google2fa->generateSecretKey();
        $admin->forceFill(['google2fa_secret' => $secret, 'google2fa_enabled_at' => now()])->save();
        $this->actingAs($admin);

        $twoFactor = route('filament.admin.pages.two-factor-authentication');
        $this->get($url)->assertRedirect($twoFactor);
        $this->postJson(app('livewire')->getUpdateUri(), ['components' => [[
            'snapshot' => $this->componentSnapshot($twoFactor, '.two-factor-authentication'),
            'updates' => ['code' => (string) $google2fa->getCurrentOtp($secret)],
            'calls' => [['path' => '', 'method' => 'verifyTwoFactor', 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertOk()->assertSessionHas('filament_2fa_verified_'.$admin->id, true);

        $this->assertDatabaseHas('audit_logs', [
            'source' => 'filament', 'event' => 'auth.2fa', 'outcome' => 'success', 'actor_id' => $admin->id,
        ]);
        $this->get($url)->assertOk()->assertSee('Journal d’audit');

        $failedLogin = AuditLog::query()->where('source', 'filament')->where('event', 'auth.login')
            ->where('outcome', 'failed')->sole();
        $acceptedLogin = AuditLog::query()->where('source', 'filament')->where('event', 'auth.login')
            ->where('outcome', 'incomplete')->sole();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(ListAuditLogs::class)
            ->filterTable('source', 'filament')
            ->filterTable('event', 'auth.login')
            ->filterTable('outcome', 'failed')
            ->assertCanSeeTableRecords([$failedLogin])
            ->assertCanNotSeeTableRecords([$acceptedLogin])
            ->mountTableAction('details', $failedLogin)
            ->assertSee($failedLogin->request_id);

        $this->actingAs(User::factory()->create(['role' => 'student']))->get($url)->assertForbidden();
    }

    private function componentSnapshot(string $url, string $componentSuffix): string
    {
        $page = $this->get($url)->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $page, $snapshots);

        $snapshot = collect($snapshots[1])->map(fn (string $value) => html_entity_decode($value))
            ->first(fn (string $value) => str_ends_with(json_decode($value, true)['memo']['name'], $componentSuffix));

        $this->assertNotNull($snapshot);

        return $snapshot;
    }
}
