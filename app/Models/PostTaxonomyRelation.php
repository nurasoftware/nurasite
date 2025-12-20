<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostTaxonomyRelation extends Model
{
    
    protected $table = 'post_taxonomy_relations';

    protected $fillable = ['post_id', 'taxonomy_id', 'post_type_taxonomy_id'];

    public $timestamps = false;

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id', 'id');
    }

    public function taxonomy()
    {
        return $this->belongsTo(PostTaxonomy::class, 'post_taxonomy_id', 'id')->with('default_language_content');
    }   

    public function post_type_taxonomy()
    {
        return $this->belongsTo(PostTypeTaxonomy::class, 'post_type_taxonomy_id', 'id')->with('default_language_content');
    }   
}
