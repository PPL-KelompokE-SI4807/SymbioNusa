<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * SYM-25: token CSRF basi di form tamu tidak berakhir di halaman 419.
 *
 * Laravel mematikan pemeriksaan CSRF saat tes, jadi middleware-nya diganti versi yang tetap memeriksa.
 * Permintaan tanpa header Sec-Fetch-Site meniru browser di http://<IP> (header itu hanya dikirim di HTTPS/localhost).
 */
#[Group('SYM-25')]
class StaleCsrfTokenTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(PreventRequestForgery::class, new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    private function makeUser(): User
    {
        return User::create([
            'nama' => 'Pengguna Uji Token',
            'email' => 'csrf_test_seller@symbionusa.test',
            'role' => 'SELLER',
            'password_hash' => 'rahasia-123',
            'status' => 'AKTIF',
        ]);
    }

    public function test_stale_token_on_login_returns_to_login_with_message_and_keeps_email(): void
    {
        $this->get('/login')->assertOk();

        $response = $this->post('/login', [
            '_token' => 'token-dari-tab-lama',
            'email' => 'seller@symbionusa.test',
            'password' => 'rahasia-123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('session_expired', true);
        $response->assertSessionHasInput('email', 'seller@symbionusa.test');
        $this->assertArrayNotHasKey('password', session()->getOldInput());
        $this->assertGuest();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sesi halaman ini sudah berakhir.')
            ->assertSee('silakan masuk sekali lagi', false)
            ->assertSee('value="seller@symbionusa.test"', false);
    }

    public function test_login_succeeds_after_returning_with_fresh_token(): void
    {
        $user = $this->makeUser();

        $this->post('/login', ['_token' => 'basi', 'email' => $user->email, 'password' => 'rahasia-123'])
            ->assertRedirect('/login');

        $this->get('/login');

        $this->post('/login', ['_token' => session()->token(), 'email' => $user->email, 'password' => 'rahasia-123'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_stale_token_on_demo_login_returns_to_login(): void
    {
        config(['app.demo_login' => true]);

        $this->post('/login/demo/seller', ['_token' => 'basi'])
            ->assertRedirect('/login')
            ->assertSessionHas('session_expired', true);
        $this->assertGuest();
    }

    public function test_stale_token_on_logout_returns_to_login_instead_of_419(): void
    {
        $this->actingAs($this->makeUser());

        $this->post('/logout', ['_token' => 'basi'])
            ->assertRedirect('/login');
    }

    public function test_stale_token_on_forgot_password_returns_to_its_form(): void
    {
        $this->post('/forgot-password', ['_token' => 'basi', 'email' => 'seller@symbionusa.test'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('session_expired', true)
            ->assertSessionHasInput('email', 'seller@symbionusa.test');
    }

    public function test_json_requests_still_get_419(): void
    {
        $this->postJson('/login', ['_token' => 'basi', 'email' => 'seller@symbionusa.test'])
            ->assertStatus(419);
    }

    public function test_guest_form_pages_are_not_stored_by_browser_cache(): void
    {
        foreach (['/login', '/forgot-password', '/reset-password/contoh-token'] as $url) {
            $cacheControl = (string) $this->get($url)->headers->get('Cache-Control');

            $this->assertStringContainsString('no-store', $cacheControl, $url);
            $this->assertStringContainsString('private', $cacheControl, $url);
        }
    }

    public function test_guest_form_pages_carry_the_token_refresh_script_once(): void
    {
        config(['app.demo_login' => true]);

        $html = $this->get('/login')->getContent();

        $this->assertSame(1, substr_count((string) $html, "addEventListener('pageshow'"));
        $this->assertStringContainsString("document.addEventListener('submit'", (string) $html);
    }
}
