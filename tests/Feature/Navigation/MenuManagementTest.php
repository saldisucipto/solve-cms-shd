<?php

namespace Tests\Feature\Navigation;

use App\Modules\Navigation\Models\Menu;
use App\Modules\Navigation\Models\MenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithAccess;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    use InteractsWithAccess, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seedAccess();
    }

    public function test_editor_can_view_menus_but_cannot_manage_them(): void
    {
        $editor = $this->editor();

        $this->actingAs($editor)->get('/admin/menus')->assertOk();
        $this->actingAs($editor)->get('/admin/menus/create')->assertForbidden();
        $this->actingAs($editor)->post('/admin/menus', ['name' => 'Nope', 'slug' => ''])->assertForbidden();
    }

    public function test_menu_can_be_created_with_generated_slug(): void
    {
        $response = $this->actingAs($this->administrator())->post('/admin/menus', [
            'name' => 'Main Menu',
            'slug' => '',
        ]);

        $menu = Menu::query()->where('name', 'Main Menu')->firstOrFail();

        $response->assertRedirect(route('admin.menus.edit', $menu));
        $this->assertSame('main-menu', $menu->slug);
    }

    public function test_menu_items_can_be_added_ordered_and_moved(): void
    {
        $admin = $this->administrator();
        $menu = Menu::query()->create(['name' => 'Primary', 'slug' => 'primary']);

        $this->actingAs($admin)->post('/admin/menus/'.$menu->id.'/items', [
            'label' => 'Home',
            'type' => 'internal',
            'url' => '/',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post('/admin/menus/'.$menu->id.'/items', [
            'label' => 'Blog',
            'type' => 'internal',
            'url' => '/blog',
        ])->assertSessionHasNoErrors();

        $items = $menu->items()->get();

        $this->assertSame(['Home', 'Blog'], $items->pluck('label')->all());
        $this->assertSame([1, 2], $items->pluck('position')->all());

        $home = $items[0];
        $blog = $items[1];

        $this->actingAs($admin)
            ->post('/admin/menus/'.$menu->id.'/items/'.$home->id.'/move/down')
            ->assertRedirect(route('admin.menus.edit', $menu));

        $this->assertSame(2, $home->refresh()->position);
        $this->assertSame(1, $blog->refresh()->position);

        $this->actingAs($admin)
            ->post('/admin/menus/'.$menu->id.'/items/'.$home->id.'/move/up')
            ->assertRedirect(route('admin.menus.edit', $menu));

        $this->assertSame(1, $home->refresh()->position);
        $this->assertSame(2, $blog->refresh()->position);
    }

    public function test_menu_item_links_are_validated_by_type(): void
    {
        $admin = $this->administrator();
        $menu = Menu::query()->create(['name' => 'Footer', 'slug' => 'footer']);

        $this->actingAs($admin)->post('/admin/menus/'.$menu->id.'/items', [
            'label' => 'Bad Internal',
            'type' => 'internal',
            'url' => 'about',
        ])->assertSessionHasErrors('url');

        $this->actingAs($admin)->post('/admin/menus/'.$menu->id.'/items', [
            'label' => 'Bad External',
            'type' => 'external',
            'url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('url');

        $this->actingAs($admin)->post('/admin/menus/'.$menu->id.'/items', [
            'label' => 'External',
            'type' => 'external',
            'url' => 'https://example.com/about',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('menu_items', ['menu_id' => $menu->id, 'label' => 'External']);
    }

    public function test_menu_item_can_be_updated_and_deleted(): void
    {
        $admin = $this->administrator();
        $menu = Menu::query()->create(['name' => 'Primary', 'slug' => 'primary']);
        $item = $menu->items()->create([
            'label' => 'Old Label',
            'type' => 'internal',
            'url' => '/old',
            'position' => 1,
        ]);

        $this->actingAs($admin)->put('/admin/menus/'.$menu->id.'/items/'.$item->id, [
            'label' => 'New Label',
            'type' => 'internal',
            'url' => '/new',
        ])->assertRedirect(route('admin.menus.edit', $menu));

        $item->refresh();

        $this->assertSame('New Label', $item->label);
        $this->assertSame('/new', $item->url);

        $this->actingAs($admin)
            ->delete('/admin/menus/'.$menu->id.'/items/'.$item->id)
            ->assertRedirect(route('admin.menus.edit', $menu));

        $this->assertDatabaseMissing('menu_items', ['id' => $item->id]);
    }

    public function test_menu_item_from_another_menu_is_not_found(): void
    {
        $admin = $this->administrator();
        $menu = Menu::query()->create(['name' => 'Primary', 'slug' => 'primary']);
        $otherMenu = Menu::query()->create(['name' => 'Footer', 'slug' => 'footer']);
        $item = $otherMenu->items()->create([
            'label' => 'Other',
            'type' => 'internal',
            'url' => '/other',
            'position' => 1,
        ]);

        $this->actingAs($admin)
            ->get('/admin/menus/'.$menu->id.'/items/'.$item->id.'/edit')
            ->assertNotFound();

        $this->actingAs($admin)
            ->put('/admin/menus/'.$menu->id.'/items/'.$item->id, [
                'label' => 'Hijacked',
                'type' => 'internal',
                'url' => '/hijacked',
            ])->assertNotFound();
    }

    public function test_menu_can_be_updated_and_deleted_with_its_items(): void
    {
        $admin = $this->administrator();
        $menu = Menu::query()->create(['name' => 'Primary', 'slug' => 'primary']);
        $menu->items()->create([
            'label' => 'Home',
            'type' => 'internal',
            'url' => '/',
            'position' => 1,
        ]);

        $this->actingAs($admin)->put('/admin/menus/'.$menu->id, [
            'name' => 'Main Navigation',
            'slug' => 'main-navigation',
        ])->assertRedirect(route('admin.menus.edit', $menu));

        $this->assertSame('Main Navigation', $menu->refresh()->name);

        $this->actingAs($admin)
            ->delete('/admin/menus/'.$menu->id)
            ->assertRedirect('/admin/menus');

        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
        $this->assertSame(0, MenuItem::query()->count());
    }
}
