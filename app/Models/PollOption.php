<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PollOption extends Model
{
    protected $table = 'poll_options';

    protected $fillable = ['poll_id', 'label_bn', 'label_en', 'votes', 'order'];

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function getLabelAttribute(): string
    {
        return tr_field($this, 'label') ?? '';
    }

    public function percent(int $total): int
    {
        return $total ? (int) round($this->votes / $total * 100) : 0;
    }
}
