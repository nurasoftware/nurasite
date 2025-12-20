<?php

namespace App\Http\Controllers\Central\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\Central\Upload;
use App\Models\Central\User;
use App\Models\Central\UserMeta;
use App\Models\Central\Tenant;
use App\Models\Central\Ticket;
use App\Models\Central\TicketResponse;
use Auth;

class AccountController extends Controller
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
     * Show all resources
     */
    public function index(Request $request)
    {
        $search_terms = $request->search_terms;
        $search_role = $request->search_role;
        $search_status = $request->search_status;
        $search_email_verified = $request->search_email_verified;
        $openmodal = $request->openmodal; // for automatic open modal to create account

        $accounts = User::with('tenant', 'domain')->whereNull('deleted_at');

        if ($search_status == 'active') $accounts = $accounts->whereNull('deleted_at')->whereNull('blocked_at');
        if ($search_status == 'deleted') $accounts = $accounts->whereNotNull('deleted_at');
        if ($search_status == 'blocked') $accounts = $accounts->whereNotNull('blocked_at');
        if ($search_role) $accounts = $accounts->where('role', $search_role);
        if ($search_email_verified == '1') $accounts = $accounts->whereNotNull('email_verified_at');
        if ($search_email_verified == '0') $accounts = $accounts->whereNull('email_verified_at');
        if ($search_terms) $accounts = $accounts->where(function ($query) use ($search_terms) {
            $query->where('users.name', 'like', "%$search_terms%")
                ->orWhere('users.email', 'like', "%$search_terms%")
                ->orWhere('users.code', 'like', "%$search_terms%");
        });

        $accounts = $accounts->orderByDesc('id')->paginate(25);

        return view('central.admin.index', [
            'view_file' => 'accounts.index',
            'active_menu' => 'accounts',
            'active_submenu' => 'accounts',
            'search_terms' => $search_terms,
            'search_status' => $search_status,
            'search_role' => $search_role,
            'search_email_verified' => $search_email_verified,
            'accounts' => $accounts,
            'openmodal' => $openmodal,
        ]);
    }


    /**
     * Show resource
     */
    public function show(Request $request)
    {

        $id = $request->id;

        $account = User::find($id);
        if (!$account) return redirect(route('central.admin.accounts'));

        return view('central.admin.index', [
            'view_file' => 'accounts.account',
            'active_menu' => 'accounts',
            'active_submenu' => 'accounts',
            'account' => $account,
            'menu_section' => 'details',
        ]);
    }




    /**
     * Update resource
     */
    public function update(Request $request)
    {
        if (!(check_access('accounts', 'manager'))) return redirect(route('central.admin'));

        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        $id = $request->id;

        $account = User::find($id);
        if (!$account) return redirect(route('central.admin.accounts'));

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'email' => 'required|email',
            'role' => 'required|in:user',
        ]);

        if ($validator->fails()) {
            return redirect(route('central.admin.accounts.show', ['id' => $id]))
                ->withErrors($validator)
                ->withInput();
        }

        if (User::where('email', $request->email)->where('id', '!=', $id)->exists()) return redirect(route('central.admin.accounts.show', ['id' => $id]))->with('error', 'duplicate');

        if ($request->has('email_verified_at'))
            if ($account->email_verified_at) $email_verified_at = $account->email_verified_at;
            else $email_verified_at = now();
        else $email_verified_at = null;

        User::where('id', $id)
            ->update([
                'name' => $request->name,
                'email' => $request->email,
                'role_id' => $request->role,
                'slug' => Str::slug($request->name, '-'),
                'active' => $request->has('active') ? 1 : 0,
                'email_verified_at' => $email_verified_at,
                'updated_at' => now(),
            ]);

        // change password
        if ($request->password ?? null) {
            User::where('id', $id)->update(['password' => Hash::make($request->password)]);
        }

        // process image        
        if ($request->hasFile('avatar')) {
        }

        return redirect(route('central.admin.accounts.show', ['id' => $id]))->with('success', 'updated');
    }


    /**
     * Remove the specified resource
     */
    public function destroy(Request $request)
    {
        if (!(check_access('accounts', 'manager'))) return redirect(route('central.admin'));

        $id = $request->id;

        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        if (Tenant::where('user_id', $id)->exists()) return redirect(route('central.admin.accounts'))->with('error', 'exists_tenant');

        if($id == Auth::user()->id) return redirect(route('central.admin.accounts'));
        
        User::where('id', $id)->update(['deleted_at' => now()]); // mark as deleted

        return redirect(route('central.admin.accounts'))->with('success', 'deleted');
    }



    /**
     * Show all deleted accounts
     */
    public function deleted(Request $request)
    {
        $search_terms = $request->search_terms;

        $accounts = User::whereNotNull('deleted_at');

        if ($search_terms) $accounts = $accounts->where(function ($query) use ($search_terms) {
            $query->where('users.name', 'like', "%$search_terms%")
                ->orWhere('users.email', 'like', "%$search_terms%")
                ->orWhere('users.code', 'like', "%$search_terms%");
        });

        $accounts = $accounts->orderBy('id', 'desc')->paginate(20);

        return view('central.admin.index', [
            'view_file' => 'accounts.deleted',
            'active_menu' => 'users',
            'active_submenu' => 'accounts',
            'search_terms' => $search_terms,
            'accounts' => $accounts,
        ]);
    }


    /**
     * Deleted account action
     */
    public function deleted_action(Request $request)
    {
        $id = $request->id;
        $action = $request->action;

        if ($action == 'restore') {
            User::where('id', $id)->update(['deleted_at' => null]);
            return redirect(route('central.admin.accounts.deleted'))->with('success', 'restored');
        }

        if ($action == 'remove') {
            User::where('id', $id)->delete();
            UserMeta::where('user_id', $id)->delete();
            Ticket::where('user_id', $id)->update(['user_id' => NULL]);
            TicketResponse::where('user_id', $id)->update(['user_id' => NULL]);

            return redirect(route('central.admin.accounts.deleted'))->with('success', 'deleted');
        }

        return redirect(route('central.admin.accounts.deleted'));
    }
}
