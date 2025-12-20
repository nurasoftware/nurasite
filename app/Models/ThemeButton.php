<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThemeButton extends Model
{
    protected $fillable = [
        'label',
        'is_default',
        'data'
    ];

    protected $table = 'theme_buttons';

    protected $appends = ['data_styles'];

    public function getDataStylesAttribute()
    {
        return json_decode($this->data);
    }

}
