<?php

namespace App\Http\Middleware;

use App\Models\Message;
use App\Models\User;
use App\Support\Authorization;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();

        $roles = [];
        $nav = [];
        $unreadMessageCount = 0;

        if ($user) {
            $roles = $user->getRoleNames()->all();
            $nav = Authorization::pagesFor($user);
            $unreadMessageCount = Message::query()
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->count();
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'status' => fn () => $request->session()->get('status'),
            'error' => fn () => $request->session()->get('error'),
            'auth' => [
                'user' => $user,
                'abilities' => [],
                'roles' => $roles,
                'nav' => $nav,
                'unread_message_count' => $unreadMessageCount,
            ],
        ];
    }
}
