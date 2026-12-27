<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Administration')
            ->assertSee('Sign in');
    }

    public function test_active_user_can_login(): void
    {
        $user = $this->superAdmin(['email' => 'admin@example.com']);

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->superAdmin(['email' => 'admin@example.com']);

        $response = $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_cannot_login(): void
    {
        $this->superAdmin([
            'email' => 'disabled@example.com',
            'is_active' => false,
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'disabled@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors(['email' => 'This account has been deactivated.']);
        $this->assertGuest();
    }

    public function test_login_regenerates_the_session(): void
    {
        $this->superAdmin(['email' => 'admin@example.com']);

        $this->get('/admin/login');
        $before = session()->getId();

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $this->assertNotSame($before, session()->getId());
    }

    public function test_user_can_logout(): void
    {
        $user = $this->superAdmin();

        $response = $this->actingAs($user)->post('/admin/logout');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $this->superAdmin(['email' => 'throttled@example.com']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/login', [
                'email' => 'throttled@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/admin/login', [
            'email' => 'throttled@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Too many login attempts',
            (string) session('errors')->first('email'),
        );
        $this->assertGuest();
    }

    public function test_authenticated_user_is_redirected_away_from_login(): void
    {
        $user = $this->superAdmin();

        $this->actingAs($user)
            ->get('/admin/login')
            ->assertRedirect('/admin/dashboard');
    }
}
