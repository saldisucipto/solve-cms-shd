<?php

namespace Tests\Feature\Admin;

use App\Modules\Access\Models\Role;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/users')->assertRedirect('/admin/login');
    }

    public function test_editor_cannot_view_users(): void
    {
        $this->actingAs($this->editor())
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_administrator_can_view_users(): void
    {
        $target = User::factory()->create(['email' => 'member@example.com']);

        $this->actingAs($this->administrator())
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('member@example.com');
    }

    public function test_users_can_be_searched(): void
    {
        User::factory()->create(['name' => 'Alice Example', 'email' => 'alice@example.com']);
        User::factory()->create(['name' => 'Bob Example', 'email' => 'bob@example.com']);

        $this->actingAs($this->administrator())
            ->get('/admin/users?search=alice')
            ->assertOk()
            ->assertSee('alice@example.com')
            ->assertDontSee('bob@example.com');
    }

    public function test_user_can_be_created_with_roles(): void
    {
        $editorRole = Role::query()->where('slug', Role::EDITOR)->firstOrFail();

        $response = $this->actingAs($this->administrator())->post('/admin/users', [
            'name' => 'New Member',
            'email' => 'new@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'is_active' => '1',
            'role_ids' => [$editorRole->id],
        ]);

        $response->assertRedirect('/admin/users');

        $user = User::query()->where('email', 'new@example.com')->firstOrFail();

        $this->assertSame('New Member', $user->name);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole(Role::EDITOR));
        $this->assertTrue(Hash::check('secret-password', $user->password));
    }

    public function test_user_creation_validates_input(): void
    {
        $response = $this->actingAs($this->administrator())->post('/admin/users', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_user_can_be_updated_and_password_is_kept_when_blank(): void
    {
        $target = User::factory()->create([
            'email' => 'target@example.com',
            'password' => 'original-password',
        ]);
        $authorRole = Role::query()->where('slug', Role::AUTHOR)->firstOrFail();

        $response = $this->actingAs($this->administrator())->put('/admin/users/'.$target->id, [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
            'password' => '',
            'password_confirmation' => '',
            'is_active' => '1',
            'role_ids' => [$authorRole->id],
        ]);

        $response->assertRedirect('/admin/users');

        $target->refresh();

        $this->assertSame('Updated Name', $target->name);
        $this->assertSame('updated@example.com', $target->email);
        $this->assertTrue($target->hasRole(Role::AUTHOR));
        $this->assertTrue(Hash::check('original-password', $target->password));
    }

    public function test_user_can_be_deactivated(): void
    {
        $target = User::factory()->create(['is_active' => true]);

        $this->actingAs($this->administrator())->put('/admin/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'is_active' => '0',
            'role_ids' => $target->roles()->pluck('roles.id')->all(),
        ])->assertRedirect('/admin/users');

        $this->assertFalse($target->refresh()->is_active);
    }

    public function test_deactivated_user_is_logged_out_of_the_admin(): void
    {
        $user = $this->administrator(['is_active' => false]);

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertRedirect('/admin/login');

        $this->assertGuest();
    }

    public function test_user_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->superAdmin();

        $response = $this->actingAs($admin)->put('/admin/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_active' => '0',
            'role_ids' => $admin->roles()->pluck('roles.id')->all(),
        ]);

        $response->assertSessionHasErrors('is_active');
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_user_cannot_change_their_own_roles(): void
    {
        $admin = $this->superAdmin();

        $response = $this->actingAs($admin)->put('/admin/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'is_active' => '1',
            'role_ids' => [],
        ]);

        $response->assertSessionHasErrors('role_ids');
        $this->assertTrue($admin->refresh()->hasRole(Role::SUPER_ADMIN));
    }

    public function test_last_super_admin_role_cannot_be_removed(): void
    {
        $superAdmin = $this->superAdmin();
        $actor = $this->administrator();
        $editorRole = Role::query()->where('slug', Role::EDITOR)->firstOrFail();

        $response = $this->actingAs($actor)->put('/admin/users/'.$superAdmin->id, [
            'name' => $superAdmin->name,
            'email' => $superAdmin->email,
            'is_active' => '1',
            'role_ids' => [$editorRole->id],
        ]);

        $response->assertSessionHasErrors('role_ids');
        $this->assertTrue($superAdmin->refresh()->hasRole(Role::SUPER_ADMIN));
    }

    public function test_user_can_be_deleted(): void
    {
        $target = User::factory()->create();

        $this->actingAs($this->superAdmin())
            ->delete('/admin/users/'.$target->id)
            ->assertRedirect('/admin/users');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_user_cannot_delete_their_own_account(): void
    {
        $admin = $this->superAdmin();

        $response = $this->actingAs($admin)->delete('/admin/users/'.$admin->id);

        $response->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_last_super_admin_cannot_be_deleted(): void
    {
        $superAdmin = $this->superAdmin();
        $actor = $this->administrator();

        $response = $this->actingAs($actor)->delete('/admin/users/'.$superAdmin->id);

        $response->assertSessionHasErrors('user');
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }
}
