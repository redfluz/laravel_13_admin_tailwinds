<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @mixin Builder<Message>
 *
 * @property int $id
 * @property int $sender_id
 * @property int $receiver_id
 * @property int|null $parent_id
 * @property string|null $message
 * @property string|null $attachment
 * @property string|null $attachment_type
 * @property string|null $original_name
 * @property bool $is_read
 * @property Carbon|null $deleted_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read User|null $sender
 * @property-read User|null $receiver
 * @property-read Message|null $parent
 * @property-read Collection<int, Message> $replies
 * @property-read Collection<int, MessageDeletion> $deletions
 */
#[Fillable([
    'sender_id',
    'receiver_id',
    'message',
    'attachment',
    'attachment_type',
    'original_name',
    'is_read',
    'parent_id',
])]
class Message extends Model
{
    /** @use HasFactory<\Database\Factories\MessageFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    /**
     * @return BelongsTo<Message, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Message, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * One row per participant who hid this message from their own view.
     *
     * @return HasMany<MessageDeletion, $this>
     */
    public function deletions(): HasMany
    {
        return $this->hasMany(MessageDeletion::class);
    }

    
    public function hiddenFor(int $userId): bool
    {
        return $this->deletions()->where('user_id', $userId)->exists();
    }

    
    public function hideFor(int $userId): void
    {
        $this->deletions()->firstOrCreate(['user_id' => $userId]);
    }
}
