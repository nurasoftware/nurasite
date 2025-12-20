<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeLayout extends Model
{
    protected $fillable = [
        'label',
        'has_top_section',
        'has_bottom_section',
        'sidebar',
        'bg_color_top',
        'bg_color_bottom',
        'bg_color_sidebar',
    ];

    protected $table = 'theme_layouts';


    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;
}
