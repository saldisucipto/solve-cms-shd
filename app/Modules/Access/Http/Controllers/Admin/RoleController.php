<?php

namespace App\Modules\Access\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Access\Http\Requests\StoreRoleRequest;
use App\Modules\Access\Http\Requests\UpdateRoleRequest;
use App\Modules\Access\Models\Permission;
use App\Modules\Access\Models\Role;
use App\Modules\Access\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->orderBy('name')
            ->get();

        return view('access::admin.roles.index', [
            'roles' => $roles,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Role::class);

        return view('access::admin.roles.create', [
            'role' => new Role,
            'groups' => $this->permissionGroups(),
        ]);
    }

    public function store(StoreRoleRequest $request, RoleService $roles): RedirectResponse
    {
        $roles->create($request->validated());

        return redirect()->route('admin.roles.index')->with('status', 'Role created.');
    }

    public function edit(Role $role): View
    {
        $this->authorize('update', $role);

        $role->load('permissions');

        return view('access::admin.roles.edit', [
            'role' => $role,
            'groups' => $this->permissionGroups(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role, RoleService $roles): RedirectResponse
    {
        $roles->update($role, $request->validated());

        return redirect()->route('admin.roles.index')->with('status', 'Role updated.');
    }

    public function destroy(Role $role, RoleService $roles): RedirectResponse
    {
        $this->authorize('delete', $role);

        $roles->delete($role);

        return redirect()->route('admin.roles.index')->with('status', 'Role deleted.');
    }

    private function permissionGroups(): Collection
    {
        return Permission::query()
            ->orderBy('name')
            ->get()
            ->groupBy('group');
    }
}
