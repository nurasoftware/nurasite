<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\FormFieldContent;

class FormField extends Model
{
    protected $fillable = [
        'form_id',
        'type',
        'required',
        'col_md',
        'active',
        'position',
        'protected',
        'is_default_name',
        'is_default_email',
        'is_default_subject',
        'is_default_message',
    ];

    protected $table = 'form_fields';

    protected $appends = ['all_languages_contents'];

    public function default_lang_field()
    {
        return $this->hasOne(FormFieldContent::class, 'field_id')->where('lang_id', Language::get_default_language()->id);
    }

    public function getAllLanguagesContentsAttribute()
    {
        $all_language_contents = [];
        $langs = Language::get_languages();
        foreach ($langs as $lang) {
            $content = FormFieldContent::where('lang_id', $lang->id)->where('field_id', $this->id)->first();
            $all_language_contents[] = ['lang_id' => $lang->id, 'lang_name' => $lang->name, 'lang_code' => $lang->code, 'label' => $content->label ?? null, 'info' => $content->info ?? null, 'dropdowns' => $content->dropdowns ?? null];
        }
        return json_decode(json_encode($all_language_contents));
    }
}
