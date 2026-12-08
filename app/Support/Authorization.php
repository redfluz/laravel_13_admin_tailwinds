<?php

namespace App\Support;

use App\Models\Page;
use App\Models\PagePermission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class Authorization
{
    public static function allRoles(): Collection
    {
        return Role::query()->orderBy('name')->get();
    }

    public static function roleNames(): array
    {
        return static::allRoles()->pluck('name')->all();
    }

    public static function syncRole(User $user, ?string $roleName): void
    {
        $roleName = trim((string) $roleName);

        $role = $roleName === ''
            ? null
            : Role::query()->where('name', $roleName)->first();

        $user->role_id = $role?->id;
        $user->save();
    }

    public static function isAdmin(User $user): bool
    {
        return (bool) $user->role?->is_admin;
    }

    public static function hasAnotherAdminRole(int $excludeRoleId): bool
    {
        return Role::query()
            ->where('is_admin', true)
            ->whereKeyNot($excludeRoleId)
            ->whereHas('users')
            ->exists();
    }

    public static function seedPermissionsForPage(Page $page): void
    {
        foreach (static::allRoles() as $role) {
            PagePermission::firstOrCreate(
                ['role_id' => $role->id, 'page_id' => $page->id]
            );
        }
    }

    public static function seedPermissionsForRole(int $roleId): void
    {
        foreach (Page::all() as $page) {
            PagePermission::firstOrCreate(
                ['role_id' => $roleId, 'page_id' => $page->id]
            );
        }
    }

    /**
     * The nav items the user may read, in display order, including which actions they can perform.
     * Returns an empty array if the user has no role.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function pagesFor(User $user): array
    {
        $role = $user->role;

        if (! $role) {
            return [];
        }

        $perms = PagePermission::query()
            ->where('role_id', $role->id)
            ->where('can_read', true)
            ->get();

        if ($perms->isEmpty()) {
            return [];
        }

        $pageIds = $perms->pluck('page_id')->all();

        $pages = Page::query()
            ->whereIn('id', $pageIds)
            ->orderBy('order')
            ->get();

        return $pages->map(function (Page $page) use ($perms) {
            $perm = $perms->first(fn (PagePermission $p) => $p->page_id === $page->id);

            return [
                'name' => $page->name,
                'route_path' => $page->route_path,
                'icon' => $page->icon,
                'can_add' => $perm?->can_add ?? false,
                'can_update' => $perm?->can_update ?? false,
                'can_remove' => $perm?->can_remove ?? false,
            ];
        })->all();
    }
}
