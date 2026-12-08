<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\PagePermission;
use App\Models\Role;
use App\Support\Authorization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PagePermissionController extends Controller
{
    public function index(): Response
    {
        $roles = Authorization::allRoles();
        $pages = Page::query()->orderBy('order')->get();
        $perms = PagePermission::all();

        $grid = $roles->map(function (Role $role) use ($pages, $perms) {
            $rolePages = $pages->map(function (Page $page) use ($role, $perms) {
                $perm = $perms->first(fn (PagePermission $p) => $p->role_id === $role->id && $p->page_id === $page->id);

                return [
                    'page_id' => $page->id,
                    'page_name' => $page->name,
                    'can_read' => $perm?->can_read ?? false,
                    'can_add' => $perm?->can_add ?? false,
                    'can_update' => $perm?->can_update ?? false,
                    'can_remove' => $perm?->can_remove ?? false,
                ];
            });

            return [
                'role_id' => $role->id,
                'role_name' => $role->name,
                'pages' => $rolePages,
            ];
        });

        return Inertia::render('PagePermissions/Index', [
            'grid' => $grid,
            'status' => session('status'),
            'error' => session('error'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'pages' => ['required', 'array'],
            'pages.*.can_read' => ['boolean'],
            'pages.*.can_add' => ['boolean'],
            'pages.*.can_update' => ['boolean'],
            'pages.*.can_remove' => ['boolean'],
        ]);

        $actorRole = $request->user()?->role;
        $actorIsAdmin = (bool) $actorRole?->is_admin;
        $targetRole = Role::query()->findOrFail($data['role_id']);

        if ($targetRole->is_admin && ! $actorIsAdmin) {
            return redirect('/page-permissions')->with('error', 'Only administrators can change an administrator role.');
        }

        if (! $actorIsAdmin) {
            $ownPermissions = PagePermission::query()
                ->where('role_id', $actorRole?->id)
                ->get()
                ->keyBy('page_id');
            $existingPermissions = PagePermission::query()
                ->where('role_id', $targetRole->id)
                ->get()
                ->keyBy('page_id');

            foreach ($data['pages'] as $pageId => $actions) {
                $own = $ownPermissions->get((int) $pageId);
                $existing = $existingPermissions->get((int) $pageId);

                foreach (['can_read', 'can_add', 'can_update', 'can_remove'] as $flag) {
                    $enabling = ($actions[$flag] ?? false) && ! ($existing?->$flag ?? false);

                    if ($enabling && ! ($own?->$flag ?? false)) {
                        return redirect('/page-permissions')->with('error', 'You cannot grant permissions you do not have.');
                    }
                }
            }
        }

        foreach ($data['pages'] as $pageId => $actions) {
            PagePermission::updateOrCreate(
                ['role_id' => $data['role_id'], 'page_id' => (int) $pageId],
                [
                    'can_read' => $actions['can_read'] ?? false,
                    'can_add' => $actions['can_add'] ?? false,
                    'can_update' => $actions['can_update'] ?? false,
                    'can_remove' => $actions['can_remove'] ?? false,
                ]
            );
        }

        return redirect('/page-permissions')->with('status', 'Permissions saved.');
    }
}
