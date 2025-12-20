<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'module',
        'activity',
        'item_id',
        'user_id',
        'data',        
    ];

    protected $table = 'activity_log';

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

}
