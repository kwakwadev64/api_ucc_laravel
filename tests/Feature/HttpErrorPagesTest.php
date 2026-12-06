<?php

namespace Tests\Feature;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class HttpErrorPagesTest extends TestCase
{
    #[DataProvider('browserErrors')]
    public function test_browser_errors_have_a_safe_local_page(int $status, string $title, string $illustration): void
    {
        config(['app.debug' => true, 'database.default' => 'unavailable', 'cache.default' => 'unavailable']);

        Route::get('/test-http-error', static function () use ($status) {
            if ($status === 419) {
                throw new TokenMismatchException('TRACE-INTERNE-FIXTURE');
            }

            if ($status === 500) {
                throw new RuntimeException('TRACE-INTERNE-FIXTURE');
            }

            abort($status, 'TRACE-INTERNE-FIXTURE', $status === 429 ? ['Retry-After' => 45] : []);
        });

        $response = $this->get('/test-http-error', ['Accept' => 'text/html'])
            ->assertStatus($status)
            ->assertSee('lang="fr"', false)
            ->assertSee($title)
            ->assertSee('illustration--'.$illustration, false)
            ->assertSee('images/logoucc.png', false)
            ->assertSee('css/errors/ucc.css', false)
            ->assertDontSee('TRACE-INTERNE-FIXTURE')
            ->assertDontSee('RuntimeException');

        if ($status === 429) {
            $response->assertHeader('Retry-After', '45');
        }
    }

    public static function browserErrors(): array
    {
        return [
            [400, 'La demande est incorrecte', 'document'],
            [401, 'Identifiez-vous pour continuer', 'key'],
            [403, 'Cet accès est réservé', 'lock'],
            [404, 'Cette page semble introuvable', 'folder'],
            [405, 'Cette action est indisponible', 'direction'],
            [419, 'Votre session a expiré', 'hourglass'],
            [422, 'Certaines informations sont à corriger', 'checklist'],
            [429, 'Patientez un instant', 'clock'],
            [500, 'Un incident est survenu', 'signal'],
            [502, 'Un service ne répond pas', 'bridge'],
            [503, 'Le service est temporairement indisponible', 'maintenance'],
            [504, 'La réponse prend trop de temps', 'delay'],
            [418, 'Cette page est indisponible', 'document'],
        ];
    }

    public function test_real_missing_routes_and_method_errors_keep_their_status_and_headers(): void
    {
        $this->get('/page-inexistante')->assertNotFound()->assertSee('illustration--folder', false);
        $this->put('/politique-confidentialite')->assertStatus(405)
            ->assertHeader('Allow', 'GET, HEAD')->assertSee('illustration--direction', false);
        $this->get('/api/route-inexistante', ['Accept' => 'text/html'])
            ->assertNotFound()->assertHeader('Content-Type', 'application/json')->assertJsonStructure(['message']);
        $this->getJson('/page-inexistante')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_api_authentication_and_limits_still_return_json(): void
    {
        config(['app.debug' => false]);

        Route::get('/api/test-auth-error', static function () {
            throw new AuthenticationException;
        });
        Route::get('/api/test-limit-error', static fn () => abort(429, 'Limite atteinte.', ['Retry-After' => 30]));

        $this->get('/api/test-auth-error')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);
        $this->get('/api/test-limit-error')->assertStatus(429)->assertHeader('Retry-After', '30')
            ->assertExactJson(['message' => 'Limite atteinte.']);
    }

    public function test_browser_authentication_and_validation_can_still_redirect(): void
    {
        Route::get('/test-web-auth', static function () {
            throw new AuthenticationException('Unauthenticated.', [], '/admin/login');
        });
        Route::post('/test-web-form', static function (Request $request) {
            throw ValidationException::withMessages(['name' => ['Le nom est obligatoire.']]);
        })->middleware('web');

        $this->get('/test-web-auth')->assertRedirect('/admin/login');
        $this->from('/test-form')->post('/test-web-form')
            ->assertRedirect('/test-form')->assertSessionHasErrors('name');
    }
}
