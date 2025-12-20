<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class FormData extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'form_id',
        'status_id',
        'source_lang_id',
        'name',
        'email',
        'subject',
        'message',
        'ip',
        'geo',
        'referer',
        'read_at',
        'responded_at',
        'is_important',
        'is_spam',
        'status_changed_by_user_id',
    ];

    protected $table = 'form_data';

    protected $appends = ['geo_data'];

    public function form(): BelongsTo
    {
        return $this->BelongsTo(Form::class, 'form_id');
    }

    public function status(): BelongsTo
    {
        return $this->BelongsTo(FormDataStatus::class, 'status_id');
    }

    public function statur_changes_by_user(): BelongsTo
    {
        return $this->BelongsTo(User::class, 'status_changed_by_user_id');
    }

    public function getGeoDataAttribute()
    {
        $geo = $this->geo;

        return json_decode($geo);
    }
}
