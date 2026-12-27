<?php

namespace App\Modules\Navigation\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Navigation\Http\Requests\MenuItemRequest;
use App\Modules\Navigation\Models\Menu;
use App\Modules\Navigation\Models\MenuItem;
use App\Modules\Navigation\Services\MenuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuItemController extends Controller
{
    public function store(MenuItemRequest $request, Menu $menu, MenuService $menus): RedirectResponse
    {
        $menus->addItem($menu, $request->validated());

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu item added.');
    }

    public function edit(Menu $menu, MenuItem $item): View
    {
        $this->authorize('update', $menu);

        abort_unless($item->menu_id === $menu->id, 404);

        return view('navigation::admin.menus.items.edit', [
            'menu' => $menu,
            'item' => $item,
        ]);
    }

    public function update(MenuItemRequest $request, Menu $menu, MenuItem $item, MenuService $menus): RedirectResponse
    {
        abort_unless($item->menu_id === $menu->id, 404);

        $menus->updateItem($item, $request->validated());

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu item updated.');
    }

    public function destroy(Menu $menu, MenuItem $item, MenuService $menus): RedirectResponse
    {
        $this->authorize('update', $menu);

        abort_unless($item->menu_id === $menu->id, 404);

        $menus->deleteItem($item);

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu item deleted.');
    }

    public function move(Request $request, Menu $menu, MenuItem $item, string $direction, MenuService $menus): RedirectResponse
    {
        $this->authorize('update', $menu);

        abort_unless($item->menu_id === $menu->id, 404);
        abort_unless(in_array($direction, ['up', 'down'], true), 404);

        $menus->moveItem($item, $direction);

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu order updated.');
    }
}
