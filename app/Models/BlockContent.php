<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlockContent extends Model
{
    protected $fillable = [
        'block_id',
        'lang_id',
        'content',
        'header',
    ];

    protected $table = 'blocks_content';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;
}
