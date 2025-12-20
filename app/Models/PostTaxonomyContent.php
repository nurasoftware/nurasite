<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostTaxonomyContent extends Model
{

    protected $fillable = [
        'post_taxonomy_id',
        'lang_id',
        'name',
        'slug',   
        'url_path',     
        'description',
        'meta_title',
        'meta_description',
    ];

    protected $table = 'post_taxonomy_content';

    public $timestamps = false;

    public function post_taxonomy()
    {
        return $this->belongsTo(PostTaxonomy::class, 'post_taxonomy_id');
    }
}
