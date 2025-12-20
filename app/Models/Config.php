<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Cache;

class Config extends Model
{

    protected $table = 'config';

    protected $fillable = ['name', 'value'];

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Get configs from database
     *
     * @return object
     */
    public static function config()
    {
        $results = Cache::remember('config', 60 * 60 * 24, function () {
            return Config::pluck('value', 'name')->toArray();
        });

        return (object) $results;
    }



    /**
     * Get specific config value from database
     *
     * @return string
     */
    public static function get_config($name)
    {
        return Config::where('name', $name)->value('value') ?? null;
    }

    /**
     * Update config
     *
     * @return null
     */
    public static function update_config($name, $value = null)
    {
        if (is_array($name)) {
            foreach ($name as $key => $value) {
                if ($key != '_token') Config::updateOrCreate(['name' => $key], ['value' => $value]);
            }
        } else {
            Config::updateOrCreate(['name' => $name], ['value' => $value]);
        }

        // clear cache
        Cache::forget('config');

        return null;
    }
}
