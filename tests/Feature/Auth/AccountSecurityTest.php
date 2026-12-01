<?php

namespace Tests\Feature\Auth;

use App\Models\Identifiant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }

    public function test_public_registration_can_only_create_students_with_a_ucc_code(): void
    {
        Identifiant::create(['code' => 'test-ucc-code']);
        $year = DB::table('academic_years')->insertGetId([
            'name' => '2026-2027', 'start_date' => '2026-09-01',
            'end_date' => '2027-07-31', 'status' => 'active',
        ]);
        $faculty = DB::table('faculties')->insertGetId(['name' => 'Informatique', 'code' => 'FSI']);
        $promotion = DB::table('promotions')->insertGetId([
            'name' => 'L1', 'level' => 'L1', 'faculty_id' => $faculty, 'academic_year_id' => $year,
        ]);
        $payload = [
            'identifiant' => 'test-ucc-code',
            'first_name' => 'Étudiant',
            'last_name' => 'Test',
            'email' => 'student@example.test',
            'matricule' => 'UCC-123',
            'password' => 'registration-password',
            'password_confirmation' => 'registration-password',
            'faculty_id' => $faculty,
            'promotion_id' => $promotion,
            'academic_year_id' => $year,
        ];

        $this->postJson('/api/register', $payload + ['role' => 'super_admin'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->postJson('/api/register', array_replace($payload, ['identifiant' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors('identifiant');
        $this->assertDatabaseCount('users', 0);

        $this->postJson('/api/register', $payload)->assertCreated()->assertJsonPath('user.role', 'student');
        $this->assertDatabaseHas('users', ['email' => $payload['email'], 'role' => 'student']);
    }

    public function test_inactive_account_cannot_sign_in_or_use_an_existing_token(): void
    {
        $user = User::create([
            'email' => 'inactive@example.test', 'password' => 'test-password', 'is_active' => true,
        ]);
        $token = $user->createToken('existing')->plainTextToken;
        $user->update(['is_active' => false]);

        $this->postJson('/api/login-site', ['email' => $user->email, 'password' => 'test-password'])
            ->assertUnprocessable()->assertJsonMissingPath('token');
        $this->assertDatabaseCount('personal_access_tokens', 1);

        foreach (['/api/me', '/api/photos/1/download', '/api/promotion-requests/current'] as $path) {
            Auth::forgetGuards();
            $this->getJson($path, ['Authorization' => 'Bearer '.$token])->assertForbidden();
        }
    }

    public function test_sanctum_expires_existing_tokens_after_thirty_days(): void
    {
        $user = User::create([
            'email' => 'active@example.test', 'password' => 'test-password', 'is_active' => true,
        ]);
        $response = $this->postJson('/api/login-site', [
            'email' => $user->email, 'password' => 'test-password',
        ])->assertOk()->assertJsonStructure(['token']);
        $headers = ['Authorization' => 'Bearer '.$response->json('token')];
        $issuedAt = now();

        $this->flushSession();
        Auth::forgetGuards();
        $this->travelTo($issuedAt->copy()->addDays(29));
        $this->getJson('/api/me', $headers)->assertOk();

        Auth::forgetGuards();
        $this->travelTo($issuedAt->copy()->addDays(31));
        $this->getJson('/api/me', $headers)->assertUnauthorized();
    }

    public function test_password_reset_revokes_all_of_the_accounts_tokens(): void
    {
        $user = User::create([
            'email' => 'reset@example.test', 'password' => 'old-password', 'is_active' => true,
        ]);
        $user->createToken('first device');
        $user->createToken('second device');

        $this->postJson('/api/reset-password', [
            'email' => $user->email,
            'token' => Password::createToken($user),
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
