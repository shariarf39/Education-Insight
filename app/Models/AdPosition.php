<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdPosition extends Model
{
    protected $table = 'ad_positions';

    protected $fillable = ['name', 'key', 'size', 'description', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class);
    }
}
