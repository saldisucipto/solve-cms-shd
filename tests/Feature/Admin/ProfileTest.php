<?php

namespace Tests\Feature\Admin;

use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_profile_can_be_updated(): void
    {
        $user = $this->editor();

        $response = $this->actingAs($user)->put('/admin/profile', [
            'name' => 'Renamed User',
            'email' => 'renamed@example.com',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Profile updated.');

        $user->refresh();

        $this->assertSame('Renamed User', $user->name);
        $this->assertSame('renamed@example.com', $user->email);
    }

    public function test_profile_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = $this->editor();

        $response = $this->actingAs($user)->put('/admin/profile', [
            'name' => $user->name,
            'email' => 'taken@example.com',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_password_can_be_updated(): void
    {
        $user = $this->editor();

        $response = $this->actingAs($user)->put('/admin/profile/password', [
            'current_password' => 'password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Password updated.');

        $this->assertTrue(Hash::check('new-secret-password', $user->refresh()->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = $this->editor();

        $response = $this->actingAs($user)->put('/admin/profile/password', [
            'current_password' => 'not-the-password',
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}
