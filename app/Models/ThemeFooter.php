<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeFooter extends Model
{
    protected $fillable = [
        'label',
        'is_default',
        'footer_columns',
        'footer2_show',
        'footer2_columns'
    ];

    protected $table = 'theme_footers';

    //Get default footer
    public static function get_default_footer()
    {
        $menu = ThemeFooter::where('is_default', 1)->first();

        return $menu;
    }
}
