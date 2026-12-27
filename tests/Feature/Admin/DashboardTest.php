<?php

namespace Tests\Feature\Admin;

use App\Modules\Access\Models\Role;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_dashboard_shows_statistics_and_recent_content(): void
    {
        $admin = $this->superAdmin();
        User::factory()->create(['email' => 'recent@example.com']);

        Post::query()->create([
            'user_id' => $admin->id,
            'title' => 'Dashboard Post',
            'slug' => 'dashboard-post',
            'status' => Post::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        Page::query()->create([
            'user_id' => $admin->id,
            'title' => 'Dashboard Page',
            'slug' => 'dashboard-page',
            'status' => Page::STATUS_PUBLISHED,
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Total users')
            ->assertSee('Published posts')
            ->assertSee('Pages')
            ->assertSee('Media files')
            ->assertSee('recent@example.com')
            ->assertSee('Dashboard Post');
    }

    public function test_admin_root_redirects_to_dashboard(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin')
            ->assertRedirect('/admin/dashboard');
    }

    public function test_dashboard_requires_the_dashboard_permission(): void
    {
        $role = Role::query()->create(['name' => 'No Access', 'slug' => 'no-access']);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->actingAs($user)
            ->get('/admin/dashboard')
            ->assertForbidden();
    }
}
