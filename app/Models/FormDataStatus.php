<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormDataStatus extends Model
{
    protected $fillable = [
        'label',
        'description',
        'is_new',
        'is_closed',
        'position',
        'color'
    ];

    protected $table = 'form_data_statuses';

    public $timestamps = false;
    
}
