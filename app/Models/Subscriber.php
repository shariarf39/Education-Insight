<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subscriber extends Model
{
    protected $fillable = ['email', 'name', 'token', 'is_active', 'unsubscribed_at'];

    protected $casts = ['is_active' => 'boolean', 'unsubscribed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (self $s) => $s->token ??= Str::random(40));
    }
}
