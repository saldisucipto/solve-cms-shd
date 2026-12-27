<?php

namespace Tests\Feature\Admin;

use App\Modules\Access\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedAccess();
    }

    public function test_default_roles_are_seeded(): void
    {
        $this->assertEqualsCanonicalizing(
            [Role::SUPER_ADMIN, Role::ADMINISTRATOR, Role::EDITOR, Role::AUTHOR],
            Role::query()->pluck('slug')->all(),
        );
    }

    public function test_super_admin_has_all_permissions(): void
    {
        $admin = $this->superAdmin();

        foreach (['users.delete', 'roles.delete', 'posts.publish', 'settings.update', 'media.upload'] as $permission) {
            $this->assertTrue(Gate::forUser($admin)->allows($permission), 'Super Admin should allow '.$permission);
        }
    }

    public function test_administrator_permissions(): void
    {
        $admin = $this->administrator();

        $this->assertTrue(Gate::forUser($admin)->allows('users.view'));
        $this->assertTrue(Gate::forUser($admin)->allows('users.create'));
        $this->assertTrue(Gate::forUser($admin)->allows('settings.update'));
        $this->assertTrue(Gate::forUser($admin)->allows('posts.publish'));
        $this->assertFalse(Gate::forUser($admin)->allows('roles.view'));
        $this->assertFalse(Gate::forUser($admin)->allows('roles.create'));
    }

    public function test_editor_permissions(): void
    {
        $editor = $this->editor();

        $this->assertTrue(Gate::forUser($editor)->allows('posts.publish'));
        $this->assertTrue(Gate::forUser($editor)->allows('pages.create'));
        $this->assertTrue(Gate::forUser($editor)->allows('media.upload'));
        $this->assertFalse(Gate::forUser($editor)->allows('users.view'));
        $this->assertFalse(Gate::forUser($editor)->allows('settings.update'));
        $this->assertFalse(Gate::forUser($editor)->allows('roles.view'));
    }

    public function test_author_permissions(): void
    {
        $author = $this->author();

        $this->assertTrue(Gate::forUser($author)->allows('posts.create'));
        $this->assertTrue(Gate::forUser($author)->allows('media.upload'));
        $this->assertFalse(Gate::forUser($author)->allows('posts.publish'));
        $this->assertFalse(Gate::forUser($author)->allows('pages.create'));
        $this->assertFalse(Gate::forUser($author)->allows('users.view'));
    }

    public function test_guest_cannot_access_admin_routes(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->get('/admin/roles')->assertRedirect('/admin/login');
    }

    public function test_unauthorized_role_is_rejected(): void
    {
        $this->actingAs($this->author())
            ->get('/admin/users')
            ->assertForbidden();
    }
}
