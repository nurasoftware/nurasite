<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfigLang extends Model
{

    protected $fillable = [
        'lang_id',
        'name',
        'value',
    ];

    protected $table = 'config_lang';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;


    public static function update_config($lang_id, $name, $value = null)
    {
        if (is_array($name)) {
            foreach ($name as $key => $value) {
                if ($key != '_token')  ConfigLang::updateOrCreate(['lang_id' => $lang_id, 'name' => $key], ['value' => $value]);
            }
        } else {
            ConfigLang::updateOrCreate(['lang_id' => $lang_id, 'name' => $name], ['value' => $value]);
        }

        return;
    }

    public static function get_config($lang_id, $name)
    {
        return ConfigLang::where('lang_id', $lang_id)->where('name', $name)->value('value') ?? null;
    }


    /**
     * Get lang configs from database (for active language)
     *
     * @return object
     */
    public static function config()
    {
        $results = ConfigLang::where('lang_id', Language::get_active_language()->id)->pluck('value', 'name')->toArray();

        return (object) $results;
    }

}
