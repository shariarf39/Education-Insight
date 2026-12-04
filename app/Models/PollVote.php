<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PollVote extends Model
{
    protected $table = 'poll_votes';

    protected $fillable = ['poll_id', 'poll_option_id', 'user_id', 'ip'];

    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime'];
}
