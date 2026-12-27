<?php

namespace App\Modules\Navigation\Services;

use App\Core\Support\Slug;
use App\Modules\Navigation\Models\Menu;
use App\Modules\Navigation\Models\MenuItem;
use Illuminate\Support\Facades\DB;

class MenuService
{
    public function create(array $data): Menu
    {
        return Menu::query()->create([
            'name' => $data['name'],
            'slug' => Slug::unique(($data['slug'] ?? null) ?: $data['name'], 'menus'),
        ]);
    }

    public function update(Menu $menu, array $data): Menu
    {
        $slugSource = filled($data['slug'] ?? null) ? $data['slug'] : $menu->slug;

        $menu->update([
            'name' => $data['name'],
            'slug' => Slug::unique($slugSource, 'menus', $menu->getKey()),
        ]);

        return $menu->refresh();
    }

    public function delete(Menu $menu): void
    {
        $menu->delete();
    }

    public function addItem(Menu $menu, array $data): MenuItem
    {
        return $menu->items()->create([
            'label' => $data['label'],
            'url' => $data['url'],
            'type' => $data['type'],
            'position' => ((int) $menu->items()->max('position')) + 1,
        ]);
    }

    public function updateItem(MenuItem $item, array $data): MenuItem
    {
        $item->update([
            'label' => $data['label'],
            'url' => $data['url'],
            'type' => $data['type'],
        ]);

        return $item->refresh();
    }

    public function deleteItem(MenuItem $item): void
    {
        $item->delete();
    }

    public function moveItem(MenuItem $item, string $direction): void
    {
        DB::transaction(function () use ($item, $direction): void {
            $items = MenuItem::query()
                ->where('menu_id', $item->menu_id)
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->values();

            $index = $items->search(fn (MenuItem $candidate): bool => $candidate->is($item));

            if ($index === false) {
                return;
            }

            $targetIndex = $direction === 'up' ? $index - 1 : $index + 1;

            if ($targetIndex < 0 || $targetIndex >= $items->count()) {
                return;
            }

            $reordered = $items->all();
            [$reordered[$index], $reordered[$targetIndex]] = [$reordered[$targetIndex], $reordered[$index]];

            foreach ($reordered as $position => $menuItem) {
                if ($menuItem->position !== $position + 1) {
                    $menuItem->position = $position + 1;
                    $menuItem->save();
                }
            }
        });
    }
}
