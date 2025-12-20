<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormFieldContent extends Model
{
    protected $fillable = [
        'form_id',
        'field_id',
        'lang_id',
        'label',
        'info',
        'dropdowns',
    ];

    protected $table = 'form_field_content';


    public function default_lang()
    {
        return $this->belongsTo(Language::getDefaultLanguage(), 'lang_id');
    }

    public function field()
    {
        return $this->belongsTo(FormField::class, 'field_id');
    }

    public function data()
    {
        return $this->hasOne(FormFieldData::class, 'field_id')->where('form_data_id', $this->form_data_id);
    }
}
