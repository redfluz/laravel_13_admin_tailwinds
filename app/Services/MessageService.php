<?php

namespace App\Services;

use App\Models\Message;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class MessageService
{
    /**
     * @return EloquentCollection<int, User>
     */
    public function getAllUsersExceptAuth(int $authId): EloquentCollection
    {
        return User::query()
            ->where('id', '!=', $authId)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, array{user: User, unread_count: int, last_message: Message|null}>
     */
    public function getRecentUsers(int $authId): Collection
    {
        $incomingUserIds = Message::query()
            ->where('receiver_id', $authId)
            ->whereDoesntHave('deletions', $this->hiddenBy($authId))
            ->pluck('sender_id');

        $outgoingUserIds = Message::query()
            ->where('sender_id', $authId)
            ->whereDoesntHave('deletions', $this->hiddenBy($authId))
            ->pluck('receiver_id');

        $recentUserIds = $incomingUserIds->concat($outgoingUserIds)->unique()->values();

        $users = User::query()->whereIn('id', $recentUserIds)->orderBy('name')->get();

        return $users->map(function (User $user) use ($authId) {
            $unreadCount = Message::query()
                ->where('sender_id', $user->id)
                ->where('receiver_id', $authId)
                ->where('is_read', false)
                ->whereDoesntHave('deletions', $this->hiddenBy($authId))
                ->count();

            $lastMessage = Message::query()
                ->where(function ($q) use ($authId, $user): void {
                    $q->where(function ($pair) use ($authId, $user): void {
                        $pair->where('sender_id', $authId)->where('receiver_id', $user->id);
                    })->orWhere(function ($pair) use ($authId, $user): void {
                        $pair->where('sender_id', $user->id)->where('receiver_id', $authId);
                    });
                })
                ->whereDoesntHave('deletions', $this->hiddenBy($authId))
                ->latest()
                ->first();

            return [
                'user' => $user,
                'unread_count' => $unreadCount,
                'last_message' => $lastMessage,
            ];
        });
    }

    /**
     * @return EloquentCollection<int, Message>
     */
    public function getConversationMessages(int $authId, int $otherUserId): EloquentCollection
    {
        return Message::query()
            ->with(['parent.sender'])
            ->where(function ($q) use ($authId, $otherUserId): void {
                $q->where(function ($pair) use ($authId, $otherUserId): void {
                    $pair->where('sender_id', $authId)->where('receiver_id', $otherUserId);
                })->orWhere(function ($pair) use ($authId, $otherUserId): void {
                    $pair->where('sender_id', $otherUserId)->where('receiver_id', $authId);
                });
            })
            ->whereDoesntHave('deletions', $this->hiddenBy($authId))
            ->oldest()
            ->get();
    }

    public function markAsRead(int $senderId, int $receiverId): void
    {
        Message::query()
            ->where('sender_id', $senderId)
            ->where('receiver_id', $receiverId)
            ->where('is_read', false)
            ->whereDoesntHave('deletions', $this->hiddenBy($receiverId))
            ->update(['is_read' => true]);
    }

    /**
     * @param  array{message: string|null, attachment: UploadedFile|null, parent_id: int|null}  $data
     */
    public function sendMessage(array $data, int $senderId, int $receiverId): Message
    {
        $attachmentPath = null;
        $attachmentType = null;
        $originalName = null;

        if (isset($data['attachment'])) {
            $file = $data['attachment'];
            $originalName = $file->getClientOriginalName();
            $extension = strtolower($file->getClientOriginalExtension());

            $imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
            $attachmentType = in_array($extension, $imageExtensions) ? 'image' : 'document';

            $attachmentPath = $file->store('attachments', 'public');
        }

        return Message::query()->create([
            'sender_id' => $senderId,
            'receiver_id' => $receiverId,
            'message' => $data['message'] ?? null,
            'attachment' => $attachmentPath,
            'attachment_type' => $attachmentType,
            'original_name' => $originalName,
            'parent_id' => $data['parent_id'] ?? null,
        ]);
    }

    
    public function deleteMessageForMe(Message $message, int $authId): bool
    {
        if ($message->sender_id !== $authId && $message->receiver_id !== $authId) {
            return false;
        }

        $message->hideFor($authId);

        return true;
    }

    
    public function deleteMessageForEveryone(Message $message, int $authId): bool
    {
        if ($message->sender_id !== $authId) {
            return false;
        }

        $message->deletions()->delete();

        if ($message->attachment && Storage::disk('public')->exists($message->attachment)) {
            Storage::disk('public')->delete($message->attachment);
        }

        $message->delete();

        return true;
    }

    public function deleteConversation(int $authId, int $otherUserId): void
    {
        $messages = Message::query()
            ->where(function ($q) use ($authId, $otherUserId): void {
                $q->where('sender_id', $authId)->where('receiver_id', $otherUserId);
            })
            ->orWhere(function ($q) use ($authId, $otherUserId): void {
                $q->where('sender_id', $otherUserId)->where('receiver_id', $authId);
            })
            ->get();

        foreach ($messages as $message) {
            if ($message->attachment && Storage::disk('public')->exists($message->attachment)) {
                Storage::disk('public')->delete($message->attachment);
            }
        }

        Message::query()
            ->where(function ($q) use ($authId, $otherUserId): void {
                $q->where('sender_id', $authId)->where('receiver_id', $otherUserId);
            })
            ->orWhere(function ($q) use ($authId, $otherUserId): void {
                $q->where('sender_id', $otherUserId)->where('receiver_id', $authId);
            })
            ->delete();
    }

    /**
     * @return Closure(Builder): void
     */
    private function hiddenBy(int $userId): Closure
    {
        return static function ($query) use ($userId): void {
            $query->where('user_id', $userId);
        };
    }
}
