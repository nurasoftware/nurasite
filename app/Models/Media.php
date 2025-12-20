<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Image\Enums\Fit;

class Media extends Model implements HasMedia
{

    use InteractsWithMedia;

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('avatars')
            ->useFallbackUrl('/default_avatar.jpg')
            ->useFallbackUrl('/default_avatar_thumb.jpg', 'thumb')
            ->useFallbackPath(public_path('/default_avatar.jpg'))
            ->useFallbackPath(public_path('/default_avatar_thumb.jpg'), 'thumb')
            ->registerMediaConversions(function (SpatieMedia $media) {
                $this
                    ->addMediaConversion('thumb')
                    ->width(50)
                    ->height(50);

                $this
                    ->addMediaConversion('large')
                    ->width(200)
                    ->height(200);
            })
            ->singleFile();


        $this->addMediaCollection('other-collection');
    }


    public function registerMediaConversions(?SpatieMedia $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(368)
            ->height(232)
            ->sharpen(10);

        $this->addMediaConversion('thumb-cropped')
            ->crop(400, 400, CropPosition::Center); // Trim or crop the image to the center for specified width and height.

        $this
            ->addMediaConversion('preview')
            ->fit(Fit::Contain, 300, 300)
            ->nonQueued();
    }
}
