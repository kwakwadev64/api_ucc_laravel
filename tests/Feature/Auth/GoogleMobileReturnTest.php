<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Cache;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User;
use Mockery;
use Tests\TestCase;

class GoogleMobileReturnTest extends TestCase
{
    private const ANDROID = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/131.0 Mobile Safari/537.36';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.google.mobile_redirect' => 'fsihub://auth/callback',
            'services.google.android_package' => 'cd.ucc.cd.ucc.fsihub',
            'services.facebook.mobile_redirect' => 'fsihub://auth/callback',
        ]);
    }

    private function mockGoogleUser(): void
    {
        $user = (new User)->setRaw([
            'verified_email' => true,
            'given_name' => 'Jean',
            'family_name' => 'Etudiant',
        ])->map([
            'id' => 'test-google-id',
            'email' => 'student@example.org',
            'avatar' => null,
        ]);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($user);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }

    private function buttonUrl(string $html): string
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $link = (new \DOMXPath($document))->query('//a[@class="btn"]')->item(0);
        $this->assertNotNull($link);

        return $link->getAttribute('href');
    }

    private function automaticUrl(string $html): string
    {
        $this->assertSame(1, preg_match('/window\.location\.replace\((.+)\);/', $html, $matches));

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_android_button_targets_the_app_and_keeps_the_one_time_google_code(): void
    {
        $this->mockGoogleUser();
        $response = $this->withHeader('User-Agent', self::ANDROID)->get('/auth/google/callback');
        $response->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $html = $response->getContent();
        $url = $this->automaticUrl($html);
        $this->assertStringStartsWith('fsihub://auth/callback?', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->assertSame('google', $params['provider']);
        $this->assertSame(64, strlen($params['code']));
        $this->assertSame(
            'test-google-id',
            Cache::get('google_oauth_code:' . hash('sha256', $params['code']))['google_id']
        );
        $this->assertSame(
            'intent://' . substr($url, strlen('fsihub://'))
                . '#Intent;scheme=fsihub;package=cd.ucc.cd.ucc.fsihub;end',
            $this->buttonUrl($html)
        );
        $this->assertArrayNotHasKey('token', $params);
    }

    public function test_ios_keeps_the_custom_scheme_and_identifies_google_for_a_cold_start(): void
    {
        $this->mockGoogleUser();
        $response = $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)')
            ->get('/auth/google/callback');
        $response->assertOk();
        $url = $this->buttonUrl($response->getContent());
        $this->assertSame($url, $this->automaticUrl($response->getContent()));
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->assertSame('google', $params['provider']);
        $this->assertArrayHasKey('code', $params);
    }

    public function test_a_google_cancellation_returns_the_error_to_the_same_android_app(): void
    {
        $response = $this->withHeader('User-Agent', self::ANDROID)
            ->get('/auth/google/callback?error=access_denied');
        $response->assertOk();
        $this->assertSame(
            'intent://auth/callback?provider=google&error=cancelled#Intent;scheme=fsihub;package=cd.ucc.cd.ucc.fsihub;end',
            $this->buttonUrl($response->getContent())
        );
    }

    public function test_the_android_package_can_be_configured_for_the_installed_build(): void
    {
        config(['services.google.android_package' => 'org.example.fsihub']);
        $response = $this->withHeader('User-Agent', self::ANDROID)
            ->get('/auth/google/callback?error=access_denied');
        $this->assertStringEndsWith(
            ';package=org.example.fsihub;end',
            $this->buttonUrl($response->getContent())
        );
    }

    public function test_the_facebook_return_is_unchanged(): void
    {
        $response = $this->withHeader('User-Agent', self::ANDROID)
            ->get('/auth/facebook/callback?error=access_denied');
        $response->assertOk();
        $this->assertSame('fsihub://auth/callback?error=cancelled', $this->buttonUrl($response->getContent()));
    }
}
