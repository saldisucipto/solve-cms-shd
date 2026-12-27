<?php

namespace App\Modules\Access\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Role::class);

        $groups = Permission::query()
            ->withCount('roles')
            ->orderBy('group')
            ->orderBy('name')
            ->get()
            ->groupBy('group');

        return view('access::admin.permissions.index', [
            'groups' => $groups,
        ]);
    }
}
