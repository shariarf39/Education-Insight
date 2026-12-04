<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostRevision extends Model
{
    protected $table = 'post_revisions';

    protected $fillable = ['post_id', 'user_id', 'data', 'note', 'is_autosave'];

    protected $casts = ['data' => 'array', 'is_autosave' => 'boolean'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
