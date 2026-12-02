<?php

namespace Tests\Feature;

use App\Models\AcademicCalendar;
use App\Models\AcademicYear;
use App\Models\Archive;
use App\Models\Course;
use App\Models\Schedule;
use App\Models\User;
use App\Services\PrivateDocuments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrivateDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        Storage::fake('public');
        Storage::fake(PrivateDocuments::DISK);
    }

    public function test_document_lists_return_authenticated_urls_with_the_existing_file_url_field(): void
    {
        $year = AcademicYear::create([
            'name' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-07-31',
        ]);
        $faculty = DB::table('faculties')->insertGetId(['name' => 'Informatique', 'code' => 'FSI']);
        $promotion = DB::table('promotions')->insertGetId([
            'name' => 'L1', 'level' => 'L1', 'faculty_id' => $faculty, 'academic_year_id' => $year->id,
        ]);
        $otherPromotion = DB::table('promotions')->insertGetId([
            'name' => 'L2', 'level' => 'L2', 'faculty_id' => $faculty, 'academic_year_id' => $year->id,
        ]);
        $student = User::create([
            'email' => 'student@example.test', 'password' => 'password', 'role' => 'student',
            'faculty_id' => $faculty, 'promotion_id' => $promotion, 'academic_year_id' => $year->id, 'is_active' => true,
        ]);
        $otherStudent = User::create([
            'email' => 'other@example.test', 'password' => 'password', 'role' => 'student',
            'faculty_id' => $faculty, 'promotion_id' => $otherPromotion, 'academic_year_id' => $year->id, 'is_active' => true,
        ]);
        $teacher = User::create([
            'email' => 'teacher@example.test', 'password' => 'password', 'role' => 'teacher',
        ]);
        $course = Course::create([
            'title' => 'Cours', 'file_path' => 'courses/cours.pdf', 'file_type' => 'pdf',
            'teacher_id' => $teacher->id, 'promotion_id' => $promotion, 'academic_year_id' => $year->id,
        ]);
        $schedule = Schedule::create([
            'title' => 'Horaire', 'file_path' => 'schedules/courses/horaire.pdf', 'type' => 'course',
            'faculty_id' => $faculty, 'promotion_id' => $promotion,
            'academic_year_id' => $year->id, 'is_active' => true, 'uploaded_by' => $teacher->id,
        ]);
        $archive = Archive::create([
            'name' => 'Archive', 'file_path' => 'archives/archive.pdf', 'type' => 'exam',
            'promotion_id' => $promotion, 'semester' => 'S1', 'year' => '2026',
        ]);
        $calendar = AcademicCalendar::create([
            'file_path' => 'academic-calendars/calendrier.pdf', 'academic_year_id' => $year->id,
        ]);

        $documents = [
            ['/api/courses', 'api.courses.download', $course],
            ['/api/course-schedules', 'api.schedules.download', $schedule],
            ['/api/archives', 'api.archives.download', $archive],
            ['/api/academic-calendars', 'api.academic-calendars.download', $calendar],
        ];
        foreach ($documents as [, $route, $document]) {
            Storage::disk(PrivateDocuments::DISK)->put($document->file_path, '%PDF-1.4');
            $this->get(route($route, $document))
                ->assertUnauthorized()->assertHeader('Content-Type', 'application/json');
            Storage::disk('public')->assertMissing($document->file_path);
        }

        $this->withToken($student->createToken('document-test')->plainTextToken);

        foreach ($documents as [$list, $route, $document]) {
            $url = route($route, $document);
            $this->getJson($list)->assertOk()->assertJsonPath('data.0.file_url', $url)
                ->assertJsonMissingPath('data.0.file_path');
            $response = $this->get($url)->assertOk()->assertDownload(basename($document->file_path));
            $this->assertSame('%PDF-1.4', $response->streamedContent());
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }

        $image = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aK1sAAAAASUVORK5CYII='
        );
        $disk = Storage::disk(PrivateDocuments::DISK);
        foreach ([
            [$archive, 'api.archives.download', 'archives/legacy.png', '/api/archives/'],
            [$schedule, 'api.schedules.download', 'schedules/courses/legacy.png', '/api/schedules/'],
        ] as [$document, $route, $path, $detail]) {
            $document->update(['file_path' => 'legacy.png']);
            $disk->put($path, $image);
            $url = route($route, $document);
            $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
            $this->assertSame($image, $response->streamedContent());
            $this->getJson($detail.$document->id)->assertOk()->assertJsonPath('data.file_url', $url);

            $disk->delete($path);
            $this->get($url)->assertNotFound()->assertHeader('Content-Type', 'application/json');
            $this->getJson($detail.$document->id)->assertOk()->assertJsonPath('data.file_url', null);
        }

        $this->withoutHeader('Authorization');
        $this->actingAs($otherStudent, 'sanctum');
        $this->getJson(route('api.courses.download', $course))->assertForbidden();
        $this->getJson(route('api.schedules.download', $schedule))->assertForbidden();

        $this->options(route('api.courses.download', $course), [], [
            'Origin' => 'https://fsiucc.com',
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'authorization',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'https://fsiucc.com');
    }

    public function test_panel_preview_requires_an_admin_session_with_two_factor_verified(): void
    {
        $path = 'proofs/relevé.png';
        Storage::disk(PrivateDocuments::DISK)->put($path, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aK1sAAAAASUVORK5CYII='
        ));
        $url = PrivateDocuments::panelUrl($path);

        $this->get($url)->assertRedirect(route('filament.admin.auth.login'));
        $student = User::create(['email' => 'student@example.test', 'password' => 'password', 'role' => 'student']);
        $this->actingAs($student)->get($url)->assertForbidden();

        $admin = User::create([
            'email' => 'admin@example.test', 'password' => 'password', 'role' => 'super_admin', 'is_active' => true,
        ]);
        $admin->forceFill(['google2fa_secret' => 'test', 'google2fa_enabled_at' => now()])->save();

        $this->actingAs($admin)->get($url)
            ->assertRedirect(route('filament.admin.pages.two-factor-authentication'));
        $this->withSession(['filament_2fa_verified_'.$admin->id => true])->get($url)
            ->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_migration_moves_existing_files_and_is_safe_to_repeat(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk(PrivateDocuments::DISK);
        foreach (PrivateDocuments::DIRECTORIES as $directory) {
            $public->put($directory.'/nested/file.pdf', 'original');
        }
        $public->put('actualites/news.jpg', 'public');
        $private->put('courses/nested/file.pdf', 'original');

        $this->artisan('documents:privatize')->assertSuccessful();
        $this->artisan('documents:privatize')->assertSuccessful();

        foreach (PrivateDocuments::DIRECTORIES as $directory) {
            $public->assertMissing($directory.'/nested/file.pdf');
            $this->assertSame('original', $private->get($directory.'/nested/file.pdf'));
        }
        $public->assertExists('actualites/news.jpg');

        $public->put('proofs/conflict.pdf', 'public copy');
        $private->put('proofs/conflict.pdf', 'private copy');
        $this->artisan('documents:privatize')->assertFailed();
        $this->assertSame('public copy', $public->get('proofs/conflict.pdf'));
        $this->assertSame('private copy', $private->get('proofs/conflict.pdf'));
    }
}
