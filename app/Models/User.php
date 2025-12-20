<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

use Spatie\Permission\Traits\HasRoles;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Enums\CropPosition;

class User extends Authenticatable implements HasMedia
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, SoftDeletes, HasRoles, InteractsWithMedia;


    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'role_group',
        'code',
        'username',
        'name',
        'email',
        'password',
        'last_activity_at',
        'blocked_at',
        'email_verified_at',
        'avatar_media_id'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function meta()
    {
        return $this->hasMany(UserMeta::class, 'user_id');
    }

    public function avatar()
    {
        return $this->belongsTo(Media::class, 'avatar_media_id');
    }

    public function internal_notes()
    {
        return $this->hasMany(UserInternalNote::class);
    }
    

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('avatars')
            ->singleFile()
            ->withResponsiveImages()
            ->useFallbackUrl(config('pivlu.cdn').'/img/no-avatar.png')
            ->useFallbackUrl(config('pivlu.cdn').'/img/no-avatar-thumb.png', 'thumb')
            ->useFallbackPath(public_path('/cdn.pivlu.com/img/no-avatar.png'))
            ->useFallbackPath(public_path('/cdn.pivlu.com/img/no-avatar-thumb.png'), 'thumb');
    }


    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 48, 48)
            ->nonQueued();

        $this->addMediaConversion('large')
            ->crop(400, 400, CropPosition::Center)
            ->nonQueued();

        /*
        $this
            ->addMediaConversion('preview')
            ->fit(Fit::Contain, 200, 200)
            ->nonQueued();
        */
    }
}
