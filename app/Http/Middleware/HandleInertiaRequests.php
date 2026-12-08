<?php

namespace App\Http\Middleware;

use App\Models\Message;
use App\Models\User;
use App\Support\Authorization;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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
        $unreadMessages = [];

        if ($user) {
            $roles = $user->role ? [$user->role->name] : [];
            $nav = Authorization::pagesFor($user);
            $unreadMessageCount = Message::query()
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->count();
            $unreadMessages = Message::query()
                ->with('sender')
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->latest()
                ->limit(20)
                ->get()
                ->map(fn (Message $message) => [
                    'messageId' => $message->id,
                    'senderId' => $message->sender_id,
                    'senderName' => $message->sender?->name ?? 'Unknown',
                    'preview' => $message->message !== null
                        ? Str::limit($message->message, 80)
                        : ($message->attachment ? '📎 Attachment' : ''),
                    'createdAt' => $message->created_at?->toIso8601String(),
                ])
                ->values()
                ->all();
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'status' => fn () => $request->session()->get('status'),
            'error' => fn () => $request->session()->get('error'),
            'auth' => [
                'user' => $user,
                'abilities' => [],
                'is_admin' => $user ? Authorization::isAdmin($user) : false,
                'roles' => $roles,
                'nav' => $nav,
                'unread_message_count' => $unreadMessageCount,
                'unread_messages' => $unreadMessages,
            ],
        ];
    }
}
