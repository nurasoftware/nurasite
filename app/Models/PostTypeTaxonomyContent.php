<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostTypeTaxonomyContent extends Model
{

    protected $fillable = [
        'post_type_taxonomy_id',
        'lang_id',
        'name',
        'slug',
        'labels',
    ];

    protected $table = 'post_type_taxonomy_content';

    public $timestamps = false;

    public function post_type_taxonomy()
    {
        return $this->belongsTo(PostTypeTaxonomy::class, 'post_type_taxonomy_id');
    }
}
