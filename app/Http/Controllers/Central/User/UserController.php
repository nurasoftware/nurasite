<?php

namespace App\Http\Controllers\Central\User;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Central\User;
use App\Models\Central\UserMeta;
use App\Models\Central\Locale;
use App\Models\Central\Customer;
use DB;
use Auth;

class UserController extends Controller
{
    public function __construct()
    {
       
    }

    /**
     * User dashboard
     */
    public function dashboard()
    {        

        return view('central.user.account', [
            'view_file' => 'profile',
            'active_menu' => 'profile',
            'client_secret' => User::get_user_stripe_checkout_session()->client_secret ?? null,
            'portalSessionUrl' => User::get_user_stripe_portal_session()->url ?? null, // link to Billing portal             
        ]);
    }

    /**
     * Display profile page
     */
    public function profile(Request $request)
    {

        $billing_name = UserMeta::get_meta(Auth::user()->id, 'billing_name');
        $billing_country = UserMeta::get_meta(Auth::user()->id, 'billing_country');
        $billing_address = UserMeta::get_meta(Auth::user()->id, 'billing_address');
        $billing_city = UserMeta::get_meta(Auth::user()->id, 'billing_city');
        $billing_postal_code = UserMeta::get_meta(Auth::user()->id, 'billing_postal_code');
        $billing_state = UserMeta::get_meta(Auth::user()->id, 'billing_state');
        $billing_phone = UserMeta::get_meta(Auth::user()->id, 'billing_phone');

        return view('central.user.account', [
            'view_file' => 'profile',
            'active_menu' => 'profile',

            'billing_name' => $billing_name,
            'billing_country' => $billing_country,
            'billing_address' => $billing_address,
            'billing_city' => $billing_city,
            'billing_postal_code' => $billing_postal_code,
            'billing_state' => $billing_state,
            'billing_phone' => $billing_phone,
            'country_list_array' => Locale::country_list(),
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
        if (User::where('email', $request->email)->where('id', '!=', Auth::user()->id)->exists()) return redirect(route('central.user.profile', ['lang' => $lang]))->with('error', 'duplicate');

        User::where('id', Auth::user()->id)
            ->update([
                'name' => $request->name,
                'email' => $request->email,
                'slug' => $slug,
            ]);

        // change password
        if ($request->password) User::where('id', Auth::user()->id)->update(['password' => Hash::make($inputs['password'])]);

        /*
        UserMeta::add_meta(Auth::user()->id, 'billing_name', $request->billing_name);
        UserMeta::add_meta(Auth::user()->id, 'billing_country', $request->billing_country);
        UserMeta::add_meta(Auth::user()->id, 'billing_address', $request->billing_address);
        UserMeta::add_meta(Auth::user()->id, 'billing_city', $request->billing_city);
        UserMeta::add_meta(Auth::user()->id, 'billing_postal_code', $request->billing_postal_code);
        UserMeta::add_meta(Auth::user()->id, 'billing_state', $request->billing_state);
        UserMeta::add_meta(Auth::user()->id, 'billing_phone', $request->billing_phone);
        UserMeta::add_meta(Auth::user()->id, 'billing_phone_full', $request->billing_phone_full);

        // Create STRIPE customer
        $user = User::find(Auth::user()->id);            
        $customer = $user->createAsCustomer();
        */

        $user = User::where('id', Auth::user()->id)->first();
        if (!$user->stripe_id) $user->createOrGetStripeCustomer();

        return redirect(route('central.user.profile', ['lang' => $lang]))->with('success', 'updated');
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

        return redirect(route('central.user.profile', ['lang' => $lang]))->with('success', 'updated');
    }
}
