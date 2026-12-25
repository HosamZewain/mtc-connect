<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Tests\TestCase;

class PwaSessionTest extends TestCase
{
    use RefreshDatabase;

    private function endSession(): void
    {
        $this->flushSession();
        Auth::forgetGuards();
        Cookie::flushQueuedCookies();
    }

    public function test_remembered_member_resumes_after_inactivity_and_logout_revokes_access(): void
    {
        $user = User::factory()->create(['state' => 'active']);
        $name = Auth::guard()->getRecallerName();
        $login = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => '1']);
        $login->assertRedirect('/status')->assertCookie($name);
        $cookie = $login->getCookie($name, false);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertGreaterThan(now()->addYear()->timestamp, $cookie->getExpiresTime());
        $this->endSession();
        $this->travel(30)->days();
        $headers = ['X-Requested-With' => 'XMLHttpRequest'];
        $this->withUnencryptedCookie($name, $cookie->getValue());
        $resume = $this->get('/session/resume', $headers)->assertOk()->assertJsonPath('viewer', (string) $user->id);
        $this->assertTrue(Auth::viaRemember());
        $this->assertSame(session()->token(), $resume->json('csrf'));
        $this->assertStringContainsString('no-store', $resume->headers->get('Cache-Control'));
        $this->get('/home')->assertOk();
        $this->post('/logout')->assertRedirect('/')->assertCookieExpired($name);
        $this->endSession();
        $this->get('/session/resume', $headers)->assertJsonPath('viewer', '');
        $this->assertGuest();
        $this->get('/home')->assertRedirect('/login');
    }

    public function test_remember_is_optional_and_previous_choice_survives_validation(): void
    {
        $user = User::factory()->create(['state' => 'active']);
        $this->get('/session/resume')->assertNotFound();
        foreach (['/login', '/register'] as $page) {
            $this->get($page)->assertOk()->assertSee('data-pwa-default')->assertSee('pwa-session.js');
        }
        $this->from('/login')->post('/login', ['email' => $user->email])->assertSessionHasErrors('password');
        $this->get('/login')->assertDontSee('data-pwa-default');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/status')->assertCookieMissing(Auth::guard()->getRecallerName());
        $this->endSession();
        $this->get('/home')->assertRedirect('/login');
    }

    public function test_new_registration_can_remember_the_device(): void
    {
        $this->post('/register', [
            'email' => 'member@example.test', 'name' => 'Test Member', 'role' => 'Designer',
            'birthday' => '1991-01-20', 'whatsapp' => '01012345678', 'agree' => '1',
            'password' => 'test-password', 'password_confirmation' => 'test-password', 'remember' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect('/')->assertCookie(Auth::guard()->getRecallerName());
    }
}
