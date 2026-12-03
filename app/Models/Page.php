<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $route_path
 * @property string $icon
 * @property int $order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Page extends Model
{
    protected $fillable = ['name', 'route_path', 'icon', 'order'];

    public function pagePermissions(): HasMany
    {
        return $this->hasMany(PagePermission::class);
    }
}
