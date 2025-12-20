<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserInvitation extends Model
{

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'method',
        'name',
        'email',
        'code',
        'role',
        'notes',
        'sent_at',
        'open_at',
        'user_id',
        'sent_by_user_id',     
        'resend_counter',
        'mail_lang'
    ];

    protected $table = 'user_invitations'; 

    public $timestamps = false; 

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by_user_id');
    }
}
