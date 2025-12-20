<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Form extends Model
{

    protected $fillable = [
        'label',
        'active',        
    ];

    protected $table = 'forms';

}
