<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostTypeTaxonomy extends Model
{

    protected $fillable = [
        'post_type_id',
        'hierarchical',
        'active',
        'position',
        'admin_filter',
        'count_posts'
    ];

    protected $table = 'post_type_taxonomies';

    protected $appends = ['all_languages_contents'];

    public function content_post_type()
    {
        return $this->belongsTo(PostType::class, 'post_type_id');
    }

    public function default_language_content()
    {
        return $this->hasOne(PostTypeTaxonomyContent::class, 'post_type_taxonomy_id')->where('lang_id', Language::get_default_language()->id);
    }

    public function taxonomies()
    {
        return $this->hasMany(PostTaxonomy::class, 'post_type_taxonomy_id')->with('default_language_content');
    }

    public function active_taxonomies()
    {
        return $this->hasMany(PostTaxonomy::class, 'post_type_taxonomy_id')->where('active', 1);
    }

    public function root_taxonomies()
    {
        return $this->hasMany(PostTaxonomy::class, 'post_type_taxonomy_id')->whereNull('parent_id')->where('active', 1)->orderBy('position');
    }

    public static function get_hierarchical_taxonomies($post_type_id)
    {
        $items = PostTypeTaxonomy::with('root_taxonomies', 'content_post_type')
            ->whereHas('taxonomies', function ($query) {
                $query->whereNull('parent_id')->where('active', 1);
            })
            ->where(['post_type_id' => $post_type_id, 'hierarchical' => 1, 'active' => 1])
            ->orderBy('position')
            ->get();

        return $items;
    }

    public function getAllLanguagesContentsAttribute()
    {
        $all_language_contents = [];
        $langs = Language::get_languages();
        foreach ($langs as $lang) {
            $content = PostTypeTaxonomyContent::where('lang_id', $lang->id)->where('post_type_taxonomy_id', $this->id)->first();
            $all_language_contents[] = ['lang_id' => $lang->id, 'lang_name' => $lang->name, 'lang_code' => $lang->code, 'name' => $content->name ?? null, 'slug' => $content->slug ?? null, 'labels' => $content->labels ?? null];
        }
        return json_decode(json_encode($all_language_contents));
    }


}
