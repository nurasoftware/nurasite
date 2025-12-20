<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;
use App\Functions\PostFunctions;

class Post extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'post_type_id',
        'media_id',
        'user_id',
        'status',
        'sticky',
        'hits',
        'like_count',
        'comment_count',
        'search_terms',
        'blocks',
        'is_sample',
        'identificator',
    ];

    protected $table = 'posts';

    protected $appends = ['all_languages_contents'];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }


    public function media()
    {
        return $this->hasOne(Media::class, 'media_id');
    }

    public function post_type()
    {
        return $this->belongsTo(PostType::class, 'post_type_id');
    }

    public function taxonomies()
    {
        return $this->hasMany(PostTaxonomyRelation::class, 'post_id')->with('taxonomy', 'post_type_taxonomy');
    }


    // Default language content
    public function default_language_content()
    {
        return $this->hasOne(PostContent::class, 'post_id')->where('lang_id', Language::get_default_language()->id);
    }

    // Active language content
    public function active_language_content()
    {
        return $this->hasOne(PostContent::class, 'post_id')->where('lang_id', Language::get_active_language()->id);
    }

    public static function get_main_hierarchical_taxonomy($post)
    {
        foreach ($post->taxonomies as $taxonomy) {
            if ($taxonomy->taxonomy->term->hierarchical == 1) {
                return ($taxonomy->taxonomy);
                break;
            }
        }

        return;
    }


    public function blocks()
    {
        return $this->hasMany(BlockContent::class, 'post_id');
    }


    public function getAllLanguagesContentsAttribute()
    {
        $all_language_contents = [];
        $langs = Language::get_languages();
        foreach ($langs as $lang) {
            $content = PostContent::where('lang_id', $lang->id)->where('post_id', $this->id)->first();
            $all_language_contents[] = [
                'lang_id' => $lang->id,
                'lang_name' => $lang->name,
                'lang_code' => $lang->code,
                'title' => $content->title ?? null,
                'slug' => $content->slug ?? null,
                'search_terms' => $content->search_terms ?? null,
                'summary' => $content->summary ?? null,
                'meta_title' => $content->meta_title ?? null,
                'meta_description' => $content->meta_description ?? null,
                'url' => PostFunctions::get_post_url($this->id, $lang->id)
            ];
        }
        return json_decode(json_encode($all_language_contents));
    }
}
