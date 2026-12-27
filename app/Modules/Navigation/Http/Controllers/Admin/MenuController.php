<?php

namespace App\Modules\Navigation\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Navigation\Http\Requests\MenuRequest;
use App\Modules\Navigation\Models\Menu;
use App\Modules\Navigation\Services\MenuService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Menu::class);

        $menus = Menu::query()
            ->withCount('items')
            ->orderBy('name')
            ->get();

        return view('navigation::admin.menus.index', [
            'menus' => $menus,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Menu::class);

        return view('navigation::admin.menus.create', [
            'menu' => new Menu,
        ]);
    }

    public function store(MenuRequest $request, MenuService $menus): RedirectResponse
    {
        $menu = $menus->create($request->validated());

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu created.');
    }

    public function edit(Menu $menu): View
    {
        $this->authorize('update', $menu);

        $menu->load('items');

        return view('navigation::admin.menus.edit', [
            'menu' => $menu,
        ]);
    }

    public function update(MenuRequest $request, Menu $menu, MenuService $menus): RedirectResponse
    {
        $menus->update($menu, $request->validated());

        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu updated.');
    }

    public function destroy(Menu $menu, MenuService $menus): RedirectResponse
    {
        $this->authorize('delete', $menu);

        $menus->delete($menu);

        return redirect()->route('admin.menus.index')->with('status', 'Menu deleted.');
    }
}
