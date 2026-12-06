<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_can_register_with_a_matricule(): void
    {
        Notification::fake();
        DB::table('identifiants')->insert(['code' => 'test-registration']);
        $year = DB::table('academic_years')->insertGetId([
            'name' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31', 'status' => 'active',
        ]);
        $faculty = DB::table('faculties')->insertGetId(['name' => 'Informatique', 'code' => 'FSI']);
        $promotion = DB::table('promotions')->insertGetId([
            'name' => 'L1', 'level' => 'L1', 'faculty_id' => $faculty, 'academic_year_id' => $year,
        ]);

        $this->postJson('/register', [
            'identifiant' => 'test-registration',
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'faculty_id' => $faculty,
            'promotion_id' => $promotion,
            'matricule' => 'DECLARED-1',
        ])->assertCreated()->assertJsonPath('user.matricule', 'DECLARED-1');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'test@example.test',
            'matricule' => 'DECLARED-1',
        ]);
    }
}
