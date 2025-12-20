<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{

    protected $fillable = [
        'name',
        'description',
        'slug',
        'status',
        'icon',
        'can_be_homepage_source',
        'group',
        'position'
    ];

    protected $table = 'modules';


}
