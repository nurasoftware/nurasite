<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostTypeContent extends Model
{

    protected $fillable = [
        'post_type_id',
        'lang_id',
        'name',
        'labels',
        'slug',
    ];

    protected $table = 'post_type_content';

    public $timestamps = false;

    public function post_type()
    {
        return $this->belongsTo(PostType::class, 'post_type_id');
    }

    public function language()
    {
        return $this->belongsTo(Language::class, 'lang_id');
    }
   
}
