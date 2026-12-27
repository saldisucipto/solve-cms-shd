<?php

namespace App\Modules\Navigation\Http\Requests;

use App\Modules\Navigation\Models\Menu;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $menu = $this->route('menu');

        if ($menu instanceof Menu) {
            return $user->can('update', $menu);
        }

        return $user->can('create', Menu::class);
    }

    public function rules(): array
    {
        $menu = $this->route('menu');
        $slugRule = Rule::unique('menus', 'slug');

        if ($menu instanceof Menu) {
            $slugRule->ignore($menu->getKey());
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', $slugRule],
        ];
    }
}
