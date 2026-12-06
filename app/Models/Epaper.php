<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Epaper extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = ['date', 'title', 'is_published'];

    protected $casts = ['date' => 'date', 'is_published' => 'boolean'];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('pages')->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
        $this->addMediaCollection('pdf')->singleFile()->acceptsMimeTypes(['application/pdf']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->width(300)->format(\App\Models\Post::webpSupported() ? 'webp' : 'jpg')->performOnCollections('pages')->nonQueued();
    }
}
