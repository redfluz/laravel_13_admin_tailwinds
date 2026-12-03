<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $role_id
 * @property int $page_id
 * @property bool $can_read
 * @property bool $can_add
 * @property bool $can_update
 * @property bool $can_remove
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PagePermission extends Model
{
    protected $fillable = ['role_id', 'page_id', 'can_read', 'can_add', 'can_update', 'can_remove'];

    protected $casts = [
        'can_read'   => 'boolean',
        'can_add'    => 'boolean',
        'can_update' => 'boolean',
        'can_remove' => 'boolean',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(\Spatie\Permission\Models\Role::class);
    }
}
