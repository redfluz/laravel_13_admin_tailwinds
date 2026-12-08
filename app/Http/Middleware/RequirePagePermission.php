<?php

namespace App\Http\Middleware;

use App\Models\Page;
use App\Models\PagePermission;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePagePermission
{
    /**
     * Guard a route with the page_permissions grid.
     *
     * Usage: ->middleware('page:read'), ->middleware('page:add'), etc.
     *
     * @param  'read'|'add'|'update'|'remove'  $action
     */
    public function handle(Request $request, Closure $next, string $action = 'read'): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return redirect('/login');
        }

        $role = $user->role;

        if (! $role) {
            abort(403);
        }

        if ($role->is_admin) {
            return $next($request);
        }

        $path = '/'.ltrim($request->path(), '/');

        $page = Page::query()
            ->where(function ($q) use ($path) {
                $q->where('route_path', $path)
                    ->orWhere(fn ($q2) => $q2->whereRaw("? like route_path || '/%'", [$path]));
            })
            ->first();

        if (! $page) {

            return $next($request);
        }

        $perm = PagePermission::query()
            ->where('role_id', $role->id)
            ->where('page_id', $page->id)
            ->first();

        $column = match ($action) {
            'add' => 'can_add',
            'update' => 'can_update',
            'remove' => 'can_remove',
            default => 'can_read',
        };

        if (! ($perm?->$column ?? false)) {

            $previous = url()->previous();
            $current = $request->url();

            if (! $previous || $previous === $current) {
                abort(403, 'You do not have permission to perform that action.');
            }

            return back()->with('error', 'You do not have permission to perform that action.');
        }

        return $next($request);
    }
}
