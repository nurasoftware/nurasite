<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class PostDocsSectionContent extends Model
{

    protected $fillable = [
        'post_id',
        'docs_section_id',
        'lang_id',
        'title',
        'description',
        'slug',
    ];

    protected $table = 'post_docs_section_content';

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    public function post_docs_section()
    {
        return $this->belongsTo(PostDocsSection::class, 'docs_section_id');
    }
}
