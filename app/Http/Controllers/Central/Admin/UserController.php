<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Central\User;
use App\Models\Central\Upload;
use App\Models\Central\Locale;
use DB;
use Auth;

class UserController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');

        $this->middleware(function ($request, $next) {
            if (!(Auth::user()->role == 'admin')) return redirect('/');
            return $next($request);
        });
    }

    /**
     * User dashboard
     */
    public function dashboard()
    {
       
        return view('central.admin.account', [
            'view_file' => 'profile',
            'active_menu' => 'profile',            
        ]);
    }

    /**
     * Display profile page
     */
    public function profile(Request $request)
    {       
        return view('central.admin.account', [
            'view_file' => 'profile',
            'active_menu' => 'profile',            
        ]);
    }

    /**
     * Update profile
     */
    public function update_profile(Request $request)
    {
        $lang = $request->lang;

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'email'
        ]);

        if ($validator->fails()) {
            return redirect($request->Url())
                ->withErrors($validator)
                ->withInput();
        }

        $inputs = $request->all(); // retrieve all of the input data as an array 


        $slug = Str::slug($inputs['name'], '-');

        // check if email exist
        $exist_email = DB::table('users')->where('email', $inputs['email'])->where('id', '!=', Auth::user()->id)->first();
        if ($exist_email) return redirect(route('central.admin.profile', ['lang' => $lang]))->with('error', 'duplicate');

        DB::table('users')
            ->where('id', Auth::user()->id)
            ->update([
                'name' => $inputs['name'],
                'email' => $inputs['email'],
                'slug' => $slug,
                'updated_at' => now(),
            ]);

        // change password
        if ($inputs['password']) {
            DB::table('users')
                ->where('id', Auth::user()->id)
                ->update(['password' => Hash::make($inputs['password'])]);
        }
           
        return redirect(route('central.admin.profile', ['lang' => $lang]))->with('success', 'updated');
    }


    /**
     * Remove the specified resource
     */
    public function delete_avatar(Request $request)
    {
        $lang = $request->lang;

        DB::table('users')
            ->where('id', Auth::user()->id)
            ->update(['avatar' => NULL]);

        return redirect(route('central.admin.profile', ['lang' => $lang]))->with('success', 'updated');
    }
}
