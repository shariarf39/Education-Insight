<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdStat extends Model
{
    protected $table = 'ad_stats';

    protected $fillable = ['ad_id', 'date', 'impressions', 'clicks'];

    public $timestamps = false;

    protected $casts = ['date' => 'date'];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }
}
