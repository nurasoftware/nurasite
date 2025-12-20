<?php

namespace App\Http\Controllers\Central\User;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Central\User;
use App\Models\Central\Tenant;
use App\Models\Central\Domain;
use App\Models\Central\Subscription;

use Auth;
use Artisan;
use App\Models\Central\Locale;
use App\Models\Config; // to update tenant config with subscriptions details

use App\Mail\Central\TenantCreated;
use Illuminate\Support\Facades\Mail;

class TenantController extends Controller
{

    public function __construct() {}


    /**
     * Show all resources
     */
    public function index(Request $request)
    {

        $subscription = Subscription::where('user_id', Auth::user()->id)->with('item')->first();

        $tenant = Tenant::with('domain')->where('user_id', Auth::user()->id)->whereNull('deleted_at')->first();

        return view('central.user.account', [
            'view_file' => 'tenant.index',
            'active_menu' => 'product',
            'tenant' => $tenant,
            'subscription' => $subscription,
            'locales_array' => Locale::locales_array(),
            'lang_codes_array' => Locale::lang_codes_array(),
            'timezones_array' => Locale::generate_timezone_list(),
        ]);
    }


    /**
     * Show tenant
     */
    public function show(Request $request)
    {
        $user = User::find(Auth::user()->id);
        if (!$user) return redirect(route('home'));

        $tenant = Tenant::with('domain')->where('user_id', Auth::user()->id)->first();
        if (!$tenant) return redirect(route('central.user'));

        // next billing date (if available)
        $next_billing_date =  null;
        if ($user->subscription($tenant->id) ?? null) {
            $next_billing_timestamp = $user->subscription($tenant->id)->asStripeSubscription()->current_period_end;
            $next_billing_date = \Carbon\Carbon::createFromTimeStamp($next_billing_timestamp)->toFormattedDateString();
        }


        return view('central.user.account', [
            'view_file' => 'tenant.show',
            'active_menu' => 'product',
            'tenant' => $tenant,
            'locales_array' => Locale::locales_array(),
            'lang_codes_array' => Locale::lang_codes_array(),
            'timezones_array' => Locale::generate_timezone_list(),

            'next_billing_date' => $next_billing_date,
            'user' => $user, // used for subscription details
            'portalSessionUrl' => User::get_user_stripe_portal_session()->url ?? null, // link to Billing portal       
        ]);
    }



    /**
     * Create resource
     */
    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'label' => 'required',
            'subdomain' => 'required|min:6|max:50',
            'admin_password' => 'required|min:8'
        ]);

        if ($validator->fails()) {
            return redirect(route('central.user'))
                ->withErrors($validator)
                ->withInput();
        }

        $subdomain = $request->subdomain;
        $subdomain = strtolower($subdomain);

        if (!preg_match('/^[a-z0-9\-]+$/', $subdomain)) return redirect(route('central.user.tenant'))->with('error', 'invalid_subdomain');

        $subdomain = $subdomain . '-online';
        $domain = $subdomain . '.nura24.com';

        if (Tenant::where('label', $request->label)->where('user_id', Auth::user()->id)->exists()) return redirect(route('central.user'))->with('error', 'duplicate_label');
        //if (Tenant::where('folder', $domain)->exists()) return redirect(route('central.user'))->with('error', 'duplicate_subdomain');

        if (Domain::where('domain', $domain)->exists()) return redirect(route('central.user'))->with('error', 'duplicate_subdomain');

        // start TRIAL
        $trial_days = config('nura.trial_days') ?? 14;
        $trial_ends_at = now()->addDays($trial_days);
        $user = User::where('id', Auth::user()->id)->first();

        // trial 
        if (!$user->stripe_id) $user->createOrGetStripeCustomer(['trial_ends_at' => $trial_ends_at]);
        $user->update(['trial_ends_at' => $trial_ends_at]);

        /*
        // create subdomain        
        $cPanelUser = config('nura.cPanelUser');
        $cPanelToken = config('nura.cPanelToken');

        $cPanel_newsubdomain = "https://nura24.com:2083/execute/SubDomain/addsubdomain?domain=$domain&rootdomain=nura24.com&dir=/public_html/tenants/$domain";
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        $header[0] = "Authorization: cpanel $cPanelUser:$cPanelToken";
        curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
        curl_setopt($curl, CURLOPT_URL, $cPanel_newsubdomain);
        curl_exec($curl);
        curl_close($curl);
        */

        $destination = config('nura.tenant_skeleton_destination') . $domain;        
        $skeleton_source =  config('nura.tenant_skeleton_source');
        //dd($skeleton_source);
        recurseCopy($skeleton_source, $destination);

        $tenant = Tenant::create([
            'user_id' => Auth::user()->id,
            'label' => $request->label,
            'status' => 'active'
        ]);

        Domain::create([
            //'user_id' => Auth::user()->id,
            'tenant_id' => $tenant->id,
            'domain' => $domain,            
        ]);

        // Add administrator account        
        $admin_name = $request->admin_name ?? Auth::user()->name;
        $admin_email = Auth::user()->email;
        $admin_password = Hash::make($request->admin_password);

        $subscription = $user->subscription();

        $tenant->run(function () use ($admin_name, $admin_email, $admin_password, $trial_ends_at, $subscription) {
            User::create([
                'name' => $admin_name,
                'code' => Str::random(16),
                'slug' => Str::slug($admin_name, '-'),
                'username' => Str::slug($admin_name, '-'),
                'email' => $admin_email,
                'email_verified_at' => now(),
                'role' => 'admin',
                'password' => $admin_password,
            ]);

            Artisan::call("app:install");

            Config::update_config([
                'nura24_subscription' => $subscription ?? null,
                'nura24_subscription_trial_ends_at' => $trial_ends_at,
            ]);
        });


        // Send email with tenant details
        Mail::to($admin_email)->send(new TenantCreated($admin_name, $domain));

        return redirect(route('central.user.tenant'))->with('success', 'created');
    }


    /**
     * Update resource
     */
    public function update(Request $request)
    {

        $tenant = Tenant::where('user_id', Auth::user()->id)->first();
        if (!$tenant) return redirect(route('central.user'));

        $validator = Validator::make($request->all(), [
            'label' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect(route('central.user'))
                ->withErrors($validator)
                ->withInput();
        }

        //if (Tenant::where('label', $request->label)->where('user_id', Auth::user()->id)->where('id', '!=', $request->id)->exists()) return redirect(route('central.user'))->with('error', 'duplicate_label');

        Tenant::where('user_id', Auth::user()->id)
            ->update([
                'label' => $request->label,
            ]);

        return redirect(route('central.user'))->with('success', 'updated');
    }


    /**
     * Connect domain
     */
    public function connect(Request $request)
    {
        $tenant = Tenant::with('domain')->where('user_id', Auth::user()->id)->whereNull('deleted_at')->first();

        if (!$tenant) return redirect(route('central.user'));

        $user = User::find(Auth::user()->id);

        $is_paid_subscription = 0;
        if ($user->subscription('default') ?? null) {
            if ($user->subscription('default')->recurring()) $is_paid_subscription = 1;
        }

        return view('central.user.account', [
            'view_file' => 'tenant.connect',
            'active_menu' => 'product',
            'tenant' => $tenant,
            'is_paid_subscription' => $is_paid_subscription,
        ]);
    }


    /**
     * Connect domain
     */
    public function connect_submit(Request $request)
    {
        $connected_domain = $request->connected_domain;
        $whm_token = config('nura.whmToken');
        $whm_user = config('nura.whmUser');
        $whm_hostname = config('nura.whmHostname');
        $cPanelUser = config('nura.cPanelUser');
        $cPanelToken = config('nura.cPanelToken');

        if (filter_var('https://' . $connected_domain, FILTER_VALIDATE_URL)) {
            //valid
        } else {
            return redirect(route('central.user.connect'))->with('error', 'invalid_domain');
        }

        $tenant = Tenant::with('domain')->where('user_id', Auth::user()->id)->whereNull('deleted_at')->first();
        if (!$tenant) return redirect(route('central.user'));

        // check if user subscribed (not on trial)
        $user = User::find(Auth::user()->id);

        $is_paid_subscription = 0;
        if ($user->subscription('default') ?? null) {
            if ($user->subscription('default')->recurring()) $is_paid_subscription = 1;
        }

        if ($is_paid_subscription == 0) return redirect(route('central.user.tenant.connect'))->with('error', 'error_connect_no_subscription');


        // !!!! VERIFY CNAME
        $cname_to_check = $tenant->domain->domain;
        $results = dns_get_record($connected_domain, DNS_ALL);

        if (!$results) return redirect(route('central.user.tenant.connect', ['connected_domain' => $connected_domain]))->with('error', 'cname_not_found');

        if (is_array($results)) {
            $cname_ok = false;
            foreach ($results as $result_item) {
                if (($result_item['type'] == 'CNAME') && ($result_item['target'] == $cname_to_check))
                    $cname_ok = true;
            }
        }
        if (!$cname_ok) return redirect(route('central.user.tenant.connect', ['connected_domain' => $connected_domain]))->with('error', 'cname_not_found');


        // CNAME OK. Go to next steps:
        Domain::where('user_id', Auth::user()->id)->update(['custom_domain_verified_at' => now()]);


        // create addon domain for connected domain
        $addon_subdomain =  strtolower(Str::slug($tenant->domain->clevada_subdomain . '-' . $connected_domain, '-'));
        $clevada_subdomain = $tenant->domain->clevada_subdomain;
        $query_create = "https://$whm_hostname:2087/json-api/cpanel?cpanel_jsonapi_user=$cPanelUser&cpanel_jsonapi_apiversion=2&cpanel_jsonapi_module=AddonDomain&cpanel_jsonapi_func=addaddondomain&dir=/public_html/tenants/$clevada_subdomain&newdomain=$connected_domain&subdomain=$addon_subdomain";

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);

        $header[0] = "Authorization: whm $whm_user:$whm_token";
        curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
        curl_setopt($curl, CURLOPT_URL, $query_create);
        $addon_result = curl_exec($curl);

        $http_status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($http_status == 200) {
            //$result = json_decode($addon_result,true);
            curl_close($curl);

            sleep(10);

            // !!!! Delete new created SSL certificate (generated with cPanel (powered by Sectigo) INSTEAF of Let's Encrypt)
            $cPanel_delete_ssl = "https://$whm_hostname:2083/execute/SSL/delete_ssl?domain=$connected_domain";
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
            $header[0] = "Authorization: cpanel $cPanelUser:$cPanelToken";
            curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
            curl_setopt($curl, CURLOPT_URL, $cPanel_delete_ssl);
            curl_exec($curl);
            curl_close($curl);

            // !!!! Start AutoSSL check (toi assign Let's Encrypt SSL instead automatically created cPanel Sectigo SSL)
            $cPanel_start_auto_ssl = "https://$whm_hostname:2083/execute/SSL/start_autossl_check";
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
            $header[0] = "Authorization: cpanel $cPanelUser:$cPanelToken";
            curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
            curl_setopt($curl, CURLOPT_URL, $cPanel_start_auto_ssl);
            curl_exec($curl);
            curl_close($curl);

            //DB::table('log_connect_domains')->insert(['type' => 'create', 'user_id' => Auth::user()->id, 'tenant_id' => $site->id, 'created_at' => now(), 'old_domain' => $site->domain ?? null, 'new_domain' => $connected_domain ?? null]);

            Domain::where('user_id', Auth::user()->id)->update(['custom_domain_created_at' => now(), 'domain' => $connected_domain]);

            return redirect(route('central.user.tenant.show'))->with('success', 'cname_verified');
        } else return redirect(route('central.user.tenant.connect'))->with('error', 'addon_creation_error');
    }
}
