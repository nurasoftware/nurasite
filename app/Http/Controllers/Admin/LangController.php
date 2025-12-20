<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\ConfigLang;
use App\Functions\LocaleFunctions;
use App\Models\Language;

class LangController extends Controller
{

    /**
     * Display all resources
     */
    public function index()
    {
        $langs = Language::orderByDesc('is_default')->orderBy('status')->paginate(25);

        return view('admin.index', [
            'view_file' => 'admin.config.languages',
            'nav_section' => 'website',
            'active_menu' => 'config',
            'active_submenu' => 'settings',
            'active_tab' => 'langs',
            'langs' => $langs,
            'locales_array' => LocaleFunctions::locales_array(),
            'lang_codes_array' => LocaleFunctions::lang_codes_array(),
            'timezones_array' => LocaleFunctions::generate_timezone_list(),
        ]);
    }


    /**
     * Create new resource
     */
    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'name' => 'required|max:25',
            'code' => 'required',
            'locale' => 'required',
            'timezone' => 'required',
            'status' => 'in:active,inactive,disabled',
            'dir' => 'required|in:ltr,rtl'
        ]);

        if ($validator->fails()) return redirect(route('admin.languages.index'))->withErrors($validator)->withInput();

        if (Language::where('name', $request->name)->exists()) return redirect(route('admin.languages.index'))->with('error', 'duplicate');
        if (Language::where('code', $request->code)->exists()) return redirect(route('admin.languages.index'))->with('error', 'duplicate');

        // only one language can be default
        if ($request->has('is_default')) Language::where('is_default', 1)->update(['is_default' => 0]);

        // default language must be active
        if ($request->has('is_default')) $status = 'active';
        else $status = $request->status;

        $lang = Language::create([
            'name' => $request->name,
            'code' => $request->code,
            'locale' => $request->locale,
            'is_default' => $request->has('is_default') ? 1 : 0,
            'status' => $status,
            'timezone' => $request->timezone ?? 'Europe/London',
            'dir' => $request->dir ?? 'ltr',
            'site_label' => $request->site_label,
        ]);

        ConfigLang::update_config($lang->id, 'site_label', $request->site_label ?? config('app.name'));

        return redirect(route('admin.languages.index'))->with('success', 'created');
    }


    /**
     * Update the specified resource     
     */
    public function update(Request $request)
    {

        $lang = Language::find($request->id);
        if (!$lang) return redirect(route('admin.languages.index'));

        $validator = Validator::make($request->all(), [
            'name' => 'required|max:25',
            'code' => 'required',
            'locale' => 'required',
            'timezone' => 'required',
            'dir' => 'required|in:ltr,rtl',
            'status' => 'in:active,inactive,disabled',
        ]);

        if ($validator->fails()) return redirect(route('admin.languages.index'))->withErrors($validator)->withInput();

        if (Language::where('name', $request->name)->where('id', '!=', $request->id)->exists()) return redirect(route('admin.languages.index'))->with('error', 'duplicate');
        if (Language::where('code', $request->code)->where('id', '!=', $request->id)->exists()) return redirect(route('admin.languages.index'))->with('error', 'duplicate');

        // only one language can be default
        if ($request->has('is_default')) Language::where('is_default', 1)->update(['is_default' => 0]);

        // default language must be active
        if ($request->has('is_default')) $status = 'active';
        else $status = $request->status;

        Language::where('id', $request->id)->update([
            'name' => $request->name,
            'code' => $request->code,
            'locale' => $request->locale,
            'is_default' => $request->has('is_default') ? 1 : 0,
            'status' => $status,
            'timezone' => $request->timezone ?? 'Europe/London',
            'dir' => $request->dir ?? 'ltr',
            'site_label' => $request->site_label,
        ]);

        ConfigLang::update_config($lang->id, 'site_label', $request->site_label ?? config('app.name'));

        return redirect(route('admin.languages.index'))->with('success', 'updated');
    }


    /**
     * Remove the specified resource
     */
    public function destroy(Request $request)
    {

        $lang = Language::find($request->id);
        if (!$lang) return redirect(route('admin.languages.index'));

        if (Language::where('id', $request->id)->value('is_default') == 1) return redirect(route('admin.languages.index'))->with('error', 'default');

        Language::where('id', $request->id)->delete();

        return redirect(route('admin.languages.index'))->with('success', 'deleted');
    }
}
