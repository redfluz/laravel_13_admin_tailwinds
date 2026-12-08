<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Support\Audit;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Authorization::allRoles()->map(fn (Role $r) => [
            'id' => $r->id,
            'name' => $r->name,
            'is_admin' => (bool) $r->is_admin,
        ]);

        return Inertia::render('Roles/Index', [
            'roles' => $roles,
            'status' => session('status'),
            'error' => session('error'),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Roles/Create', [
            'canManageAdmin' => Authorization::isAdmin($request->user()), /** @phpstan-ignore-line */
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:40', 'unique:roles,name'],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        $isAdmin = (bool) ($data['is_admin'] ?? false);

        if ($isAdmin && ! Authorization::isAdmin($request->user())) { /** @phpstan-ignore-line */
            return redirect('/roles')->with('error', 'Only administrators can create administrator roles.');
        }

        $role = Role::create(['name' => $data['name']]);
        $role->is_admin = $isAdmin;
        $role->save();

        Authorization::seedPermissionsForRole($role->id);

        Audit::roleCreated($request->user(), $role->name, []); /** @phpstan-ignore-line */

        return redirect('/roles')->with('status', "Added the {$role->name} role.");
    }

    public function edit(Request $request, Role $role): Response
    {
        $locked = $role->name === $request->user()?->role?->name;

        return Inertia::render('Roles/Edit', [
            'role' => ['id' => $role->id, 'name' => $role->name, 'is_admin' => (bool) $role->is_admin],
            'locked' => $locked,
            'canManageAdmin' => Authorization::isAdmin($request->user()), /** @phpstan-ignore-line */
            'status' => session('status'),
            'error' => session('error'),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:40', Rule::unique('roles', 'name')->ignore($role->id)],
            'is_admin' => ['sometimes', 'boolean'],
        ]);

        $actorIsAdmin = Authorization::isAdmin($request->user()); /** @phpstan-ignore-line */
        if ($role->is_admin && ! $actorIsAdmin) {
            return redirect("/roles/{$role->id}/edit")->with('error', 'Only administrators can edit an administrator role.');
        }

        $wantsAdmin = (bool) ($data['is_admin'] ?? $role->is_admin);

        if ((bool) $role->is_admin !== $wantsAdmin && ! $actorIsAdmin) {
            return redirect("/roles/{$role->id}/edit")->with('error', 'Only administrators can change administrator access.');
        }

        if ($role->is_admin && ! $wantsAdmin && ! Authorization::hasAnotherAdminRole($role->id)) {
            return redirect("/roles/{$role->id}/edit")->with('error', 'You cannot remove the last administrator role.');
        }

        $renamedFrom = $role->name;
        $renamed = $role->name !== $data['name'];

        $role->name = $data['name'];
        $role->is_admin = $wantsAdmin;
        $role->save();

        Audit::rolesUpdated($request->user(), [[/** @phpstan-ignore-line */
            'role' => $data['name'],
            'renamed_from' => $renamed ? $renamedFrom : null,
            'is_admin' => $wantsAdmin,
        ]]);

        return redirect("/roles/{$role->id}/edit")->with('status', "Saved {$data['name']}");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        if ($role->is_admin) {
            return redirect('/roles')->with('error', 'You cannot delete an administrator role.');
        }

        if ($role->users()->exists()) {
            return redirect('/roles')->with('error', 'You cannot delete a role that is assigned to users.');
        }

        Audit::roleDeleted($request->user(), $role->name, []); /** @phpstan-ignore-line */
        $role->delete();

        return redirect('/roles')->with('status', "Deleted the {$role->name} role");
    }
}
