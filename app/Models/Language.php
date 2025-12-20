<?php

namespace App\Models;

use App;
use Illuminate\Database\Eloquent\Model;

class Language extends Model
{
    protected $table = 'languages'; // Specifies the name of the table

    protected $fillable = ['name', 'code', 'locale', 'is_default', 'status', 'timezone', 'dir', 'site_label']; // Defines the attributes that are mass assignable

    protected $appends = ['site_label'];

    public $timestamps = false; // Indicates that the model does not have timestamp fields

    

    // Get active and inactive langs
    public static function get_languages()
    {
        $langs = Language::where('status',  '!=', 'disabled')->orderByDesc('is_default')->orderBy('status')->get();

        return $langs;
    }

    // Get only active languages
    public static function get_active_languages()
    {
        $langs = Language::where('status', 'active')->orderByDesc('is_default')->get();

        return $langs;
    }

    // Website active language
    public static function get_active_language()
    {
        $lang = Language::where('code', App::getLocale() ?? null)->first();

        if (!$lang) $lang = Language::where('is_default', 1)->first();

        return $lang;
    }


    // Website default language
    public static function get_default_language()
    {
        $lang = Language::where('is_default', 1)->first();

        return $lang;
    }


    /**
     * Get language from code
     */
    public static function get_language_from_code($code)
    {
        $lang = Language::where('code', $code)->first();

        return $lang;
    }

    /**
     * Get language from ID
     */
    public static function get_language_from_id($id)
    {
        $lang = Language::where('id', $id)->first();

        return $lang;
    }

    public function block_content()
    {
        return $this->hasOne(BlockContent::class, 'lang_id');
    }

    public function taxonomy_content()
    {
        return $this->hasOne(PostTaxonomyContent::class, 'lang_id');
    }

    public function post_content()
    {
        return $this->hasOne(PostContent::class, 'lang_id');
    }

    public function getSiteLabelAttribute()
    {
        $label  = ConfigLang::get_config($this->id, 'site_label');

        return $label;
    }
}
