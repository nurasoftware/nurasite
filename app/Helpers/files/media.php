<?php

use App\Models\User;
use App\Models\Language;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;


// Return image url
if (!function_exists('image')) {
	function image($media_id, $format = null)
	{
		$media = Media::find($media_id);

		if (!$media) return asset('assets/img/no-image.png');

		if (! $format)
			$filename_format = $media->filename;
		elseif ($format == 'small')
			$filename_format = '/small_' . $media->filename;
		elseif ($format == 'square')
			$filename_format = '/square_' . $media->filename;
		elseif ($format == 'thumb')
			$filename_format = '/thumb_' . $media->filename;
		elseif ($format == 'thumb_square')
			$filename_format = '/thumb_square_' . $media->filename;
		else
			$filename_format = $media->filename;

		if ($media->folder) $filename_format = $media->folder . '/' . $filename_format;

		$url = Storage::disk($media->disk)->url($filename_format);

		return $url;
	}
}

// Return avatar url
if (!function_exists('avatar')) {
	function avatar($avatar_media_id, $format = null)
	{
		$media = Media::find($avatar_media_id ?? null);

		if (!$media) {
			if ($format == 'thumb')
				return asset('assets/img/no-avatar-icon.png');
			else
				return asset('assets/img/no-avatar.png');
		}

		if (! $format)
			$filename_format = $media->filename;
		elseif ($format == 'thumb')
			$filename_format = '/thumb_' . $media->filename;
		else
			$filename_format = $media->filename;

		if ($media->folder) $filename_format = $media->folder . '/' . $filename_format;

		$url = Storage::disk($media->disk)->url($filename_format);

		return $url;
	}
}


// generate flag image from language code
if (!function_exists('flag')) {
	function flag($identificator, $style = null)
	{
		if (is_int($identificator))
			$lang = Language::where('id', $identificator)->first();
		else
			$lang = Language::where('code', $identificator)->first();

		if (!$lang) return null;

		if ($style == 'circle')
			$flag_url = config('pivlu.cdn').'/img/flags/circle/' . $lang->code . '.svg';
		else
			$flag_url = config('pivlu.cdn').'/img/flags/' . $lang->code . '.png';

		return '<img alt="' . $lang->name . '" title="' . $lang->name . '" class="img-flag" src=" ' . $flag_url . '">';
	}
}
