<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Authorization::allRoles()->map(fn (Role $r) => ['id' => $r->id, 'name' => $r->name]);

        return Inertia::render('Roles/Index', [
            'roles' => $roles,
            'status' => session('status'),
            'error' => session('error'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Roles/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:40', 'unique:roles,name'],
        ]);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);

        Authorization::seedPermissionsForRole($role->id);

        Audit::roleCreated($request->user(), $role->name, []); /** @phpstan-ignore-line */

        return redirect('/roles')->with('status', "Added the {$role->name} role.");
    }

    public function edit(Request $request, Role $role): Response
    {
        $heldNames = $request->user()?->getRoleNames()->all() ?? []; /** @phpstan-ignore-line */
        $locked = in_array($role->name, $heldNames, true);

        return Inertia::render('Roles/Edit', [
            'role' => ['id' => $role->id, 'name' => $role->name],
            'locked' => $locked,
            'status' => session('status'),
            'error' => session('error'),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:40', Rule::unique('roles', 'name')->ignore($role->id)],
        ]);

        $renamedFrom = $role->name;
        $renamed = $role->name !== $data['name'];

        if ($renamed) {
            $role->name = $data['name'];
            $role->save();
        }

        Audit::rolesUpdated($request->user(), [[/** @phpstan-ignore-line */
            'role' => $data['name'],
            'renamed_from' => $renamed ? $renamedFrom : null,
        ]]);

        return redirect("/roles/{$role->id}/edit")->with('status', "Saved {$data['name']}");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        Audit::roleDeleted($request->user(), $role->name, []); /** @phpstan-ignore-line */
        $role->delete();

        return redirect('/roles')->with('status', "Deleted the {$role->name} role");
    }
}
