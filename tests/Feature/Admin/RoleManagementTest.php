<?php

namespace Tests\Feature\Admin;

use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_administrator_cannot_view_roles(): void
    {
        $this->actingAs($this->administrator())
            ->get('/admin/roles')
            ->assertForbidden();
    }

    public function test_super_admin_can_view_roles(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin/roles')
            ->assertOk()
            ->assertSee('Super Admin')
            ->assertSee('Editor');
    }

    public function test_super_admin_can_view_permissions(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin/permissions')
            ->assertOk()
            ->assertSee('users.view')
            ->assertSee('posts.publish');
    }

    public function test_role_can_be_created_with_permissions_and_generated_slug(): void
    {
        $permissions = Permission::query()
            ->whereIn('name', ['posts.view', 'posts.create'])
            ->pluck('id')
            ->all();

        $response = $this->actingAs($this->superAdmin())->post('/admin/roles', [
            'name' => 'Content Manager',
            'slug' => '',
            'description' => 'Manages content.',
            'permissions' => $permissions,
        ]);

        $response->assertRedirect('/admin/roles');

        $role = Role::query()->where('slug', 'content-manager')->firstOrFail();

        $this->assertSame('Content Manager', $role->name);
        $this->assertSame(2, $role->permissions()->count());
        $this->assertTrue($role->permissions()->where('name', 'posts.publish')->doesntExist());
    }

    public function test_role_slug_must_be_unique(): void
    {
        $response = $this->actingAs($this->superAdmin())->post('/admin/roles', [
            'name' => 'Duplicate',
            'slug' => 'editor',
        ]);

        $response->assertSessionHasErrors('slug');
    }

    public function test_role_can_be_updated_with_permissions(): void
    {
        $role = Role::query()->where('slug', Role::EDITOR)->firstOrFail();
        $permission = Permission::query()->where('name', 'posts.publish')->firstOrFail();

        $response = $this->actingAs($this->superAdmin())->put('/admin/roles/'.$role->id, [
            'name' => 'Content Editor',
            'slug' => 'editor',
            'description' => 'Updated description.',
            'permissions' => [$permission->id],
        ]);

        $response->assertRedirect('/admin/roles');

        $role->refresh();

        $this->assertSame('Content Editor', $role->name);
        $this->assertSame([$permission->id], $role->permissions()->pluck('permissions.id')->all());
    }

    public function test_super_admin_role_slug_cannot_be_changed(): void
    {
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();

        $response = $this->actingAs($this->superAdmin())->put('/admin/roles/'.$role->id, [
            'name' => 'Super Admin',
            'slug' => 'root',
            'permissions' => $role->permissions()->pluck('permissions.id')->all(),
        ]);

        $response->assertSessionHasErrors('slug');
        $this->assertSame(Role::SUPER_ADMIN, $role->refresh()->slug);
    }

    public function test_role_assigned_to_users_cannot_be_deleted(): void
    {
        $this->editor();

        $role = Role::query()->where('slug', Role::EDITOR)->firstOrFail();

        $response = $this->actingAs($this->superAdmin())->delete('/admin/roles/'.$role->id);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_super_admin_role_cannot_be_deleted(): void
    {
        $role = Role::query()->where('slug', Role::SUPER_ADMIN)->firstOrFail();

        $response = $this->actingAs($this->superAdmin())->delete('/admin/roles/'.$role->id);

        $response->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_unused_role_can_be_deleted(): void
    {
        $role = Role::query()->create([
            'name' => 'Temporary',
            'slug' => 'temporary',
        ]);

        $this->actingAs($this->superAdmin())
            ->delete('/admin/roles/'.$role->id)
            ->assertRedirect('/admin/roles');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }
}
