<?php

namespace App\Http\Controllers\Central\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\Central\User;
use App\Models\Central\Upload;
use Auth;
use Artisan;

class CoreController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');

        $this->middleware(function ($request, $next) {
            if (!(Auth::user()->role == 'admin')) return redirect('/');
            return $next($request);
        });
    }


    public function update_tables(Request $request)
    {
       
        Artisan::call("tenants:migrate");

        exit('Done');
    }


    public function update_install(Request $request)
    {
       
        Artisan::call('tenants:run', ['commandname' => 'app:install']); // https://tenancyforlaravel.com/docs/v3/console-commands

        exit('Done');
    }


    
    /**
     * Display profile page
     */
    public function profile(Request $request)
    {
        return view('central.admin.index', [
            'view_file' => 'profile',
            'active_menu' => 'dashboard',
            'pagename' => 'Profile',
        ]);
    }


    /**
     * Update profile
     */
    public function profile_update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'email'
        ]);

        if ($validator->fails()) {
            return redirect($request->Url())
                ->withErrors($validator)
                ->withInput();
        }

        $inputs = $request->all();

        // check if email exist
        if (User::where('email', $request->email)->where('id', '!=', Auth::user()->id)->exists())
            return redirect(route('admin.profile'))->with('error', 'duplicate');

        User::where('id', Auth::user()->id)
            ->update([
                'name' => $request->name,
                'email' => $request->email,
            ]);

        // change password
        if ($request->password) {
            User::where('id', Auth::user()->id)->update(['password' => Hash::make($inputs['password'])]);
        }

        // process image        
        if ($request->hasFile('avatar')) Upload::createAvatar($request->file('avatar'));

        return redirect(route('admin.profile'))->with('success', 'updated');
    }


    /**
     * Delete user profile avatare
     */
    public function profile_delete_avatar()
    {
        $user = User::find(Auth::user()->id);

        $currentAvatarPath = getcwd() . '/uploads/avatars/' . $user->avatar;
        $currentAvatarThumbPath = getcwd() . '/uploads/avatars/thumb_' . $user->avatar;
        @unlink($currentAvatarPath);
        @unlink($currentAvatarThumbPath);

        User::find(Auth::user()->id)->update(['avatar' => NULL]);

        return redirect(route('admin.profile'))->with('success', 'updated');
    }

   
}
