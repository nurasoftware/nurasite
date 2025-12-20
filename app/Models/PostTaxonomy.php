<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostTaxonomy extends Model
{

    protected $fillable = [
        'post_type_taxonomy_id',
        'post_type_id',
        'user_id',
        'parent_id',
        'tree_ids',
        'active',
        'position',
        'media_id',
        'icon',
        'count_posts',
        'count_tree_posts',
    ];

    protected $table = 'post_taxonomies';

    protected $appends = ['all_languages_contents'];

    public function getAllLanguagesContentsAttribute()
    {
        $all_language_contents = [];
        $langs = Language::get_languages();
        foreach ($langs as $lang) {
            $post_taxonomy_content = PostTaxonomyContent::with('post_taxonomy')->where('lang_id', $lang->id)->where('post_taxonomy_id', $this->id)->first();            
           
            $all_language_contents[] = [
                'lang_id' => $lang->id,
                'lang_name' => $lang->name,
                'lang_code' => $lang->code,
                'name' => $post_taxonomy_content->name ?? null,
                'slug' => $post_taxonomy_content->slug ?? null,
                'description' => $post_taxonomy_content->description ?? null,
                'meta_title' => $post_taxonomy_content->meta_title ?? null,
                'meta_description' => $post_taxonomy_content->meta_description ?? null,
                'url_path' => $post_taxonomy_content->url_path ?? null,
            ];
        }
        return json_decode(json_encode($all_language_contents));
    }

    public function post_type()
    {
        return $this->belongsTo(PostType::class, 'post_type_id');
    }

    public function term()
    {
        return $this->belongsTo(PostTypeTaxonomy::class, 'post_type_taxonomy_id')->with('content_post_type');
    }

    public function contents()
    {
        return $this->hasMany(PostTaxonomyContent::class, 'post_taxonomy_id');
    }

    public function default_language_content()
    {
        return $this->hasOne(PostTaxonomyContent::class, 'post_taxonomy_id')->where('lang_id', Language::get_default_language()->id ?? null);
    }

    public function active_language_content()
    {
        return $this->hasOne(PostTaxonomyContent::class, 'post_taxonomy_id')->where('lang_id', Language::get_active_language()->id ?? null);
    }

    public function children()
    {
        return $this->hasMany(PostTaxonomy::class, 'parent_id')->orderBy('position');
    }

    public function childCategories()
    {
        return $this->hasMany(PostTaxonomy::class, 'parent_id')->with('children')->orderBy('position');
    }

    public function active_children()
    {
        return $this->hasMany(PostTaxonomy::class, 'parent_id')->where('active', 1)->orderBy('position');
    }

    public function active_childCategories()
    {
        return $this->hasMany(TaPostTaxonomyxonomy::class, 'parent_id')->where('active', 1)->orderBy('position')->orderBy('name')->with('active_children');
    }
}
