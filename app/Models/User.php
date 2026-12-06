<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar, HasMedia
{
    use HasFactory, HasRoles, InteractsWithMedia, LogsActivity, Notifiable, SoftDeletes;

    public const STAFF_ROLES = ['Super Admin', 'Admin', 'Editor', 'Sub-editor', 'Reporter', 'Contributor', 'SEO Manager', 'Ad Manager'];

    protected $fillable = [
        'name', 'name_en', 'slug', 'email', 'phone', 'password', 'type', 'is_reporter', 'designation', 'bio',
        'social_links', 'is_active', 'google_id', 'last_login_at', 'last_login_ip',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'password' => 'hashed',
            'social_links' => 'array',
            'is_reporter' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $user) {
            if (blank($user->slug)) {
                $base = Str::slug($user->name_en ?: $user->name) ?: 'user';
                $slug = $base;
                $i = 2;
                while (static::withTrashed()->where('slug', $slug)->where('id', '!=', $user->id)->exists()) {
                    $slug = $base.'-'.$i++;
                }
                $user->slug = $slug;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['name', 'email', 'type', 'is_active', 'designation'])->logOnlyDirty();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->fit(Fit::Crop, 160, 160)->format(\App\Models\Post::webpSupported() ? 'webp' : 'jpg')->nonQueued();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->type === 'staff' && $this->is_active && $this->roles()->exists();
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatarUrl();
    }

    public function avatarUrl(): string
    {
        return $this->getFirstMedia('avatar')?->getAvailableUrl(['thumb'])
            ?: 'https://ui-avatars.com/api/?background=0B3C7D&color=fff&name='.urlencode($this->name_en ?: 'EI');
    }

    public function displayName(): string
    {
        return is_bn() ? $this->name : ($this->name_en ?: $this->name);
    }

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'post_reporter')->withPivot('order');
    }

    public function authoredPosts(): HasMany
    {
        return $this->hasMany(Post::class, 'author_id');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    public function followedCategories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_follows');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function loginHistories(): HasMany
    {
        return $this->hasMany(LoginHistory::class);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    public function url(): string
    {
        return lroute('reporter', $this->slug);
    }
}
