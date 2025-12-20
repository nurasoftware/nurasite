<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;
use App\Models\UserMeta;
use App\Functions\HelperFunctions;
use App\Functions\FileFunctions;
use Auth;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AccountController extends Controller
{

    /**
     * Show all resources
     */
    public function index(Request $request)
    {
        // CHECK PERMISSION - view accounts
        if ($request->user()->cannot('view', User::class)) return redirect(route('admin'))->with('error', 'no_permission');

        $search_terms = $request->search_terms;
        $search_blocked = $request->search_blocked;
        $search_email_verified = $request->search_email_verified;
        $search_role = $request->search_role;
        $openmodal = $request->openmodal; // for automatic open modal to create account        

        $accounts = User::with('roles')->orderByDesc('id');

        if (isset($search_blocked)) $accounts = $accounts->whereNotNull('blocked_at');
        if ($search_email_verified == 'yes') $accounts = $accounts->whereNotNull('email_verified_at');
        if ($search_email_verified == 'no') $accounts = $accounts->whereNull('email_verified_at');
        if ($search_role) $accounts = $accounts->whereHas("roles", function ($query) use ($search_role) {
            $query->where("name", $search_role);
        });

        if ($search_terms) $accounts = $accounts->where(function ($query) use ($search_terms) {
            $query->where('users.name', 'like', "%$search_terms%")
                ->orWhere('users.email', 'like', "%$search_terms%")
                ->orWhere('users.username', 'like', "%$search_terms%");
        });

        // Only admins can see admin accounts
        if (!Auth::user()->hasRole('admin')) $accounts = $accounts->withoutRole('admin');

        $accounts = $accounts->paginate(20);

        return view('admin.index', [
            'view_file' => 'admin.accounts.index',
            'nav_section' => 'accounts',
            'active_menu' => 'accounts',
            'active_submenu' => 'accounts',
            'search_terms' => $search_terms,
            'search_blocked' => $search_blocked,
            'search_email_verified' => $search_email_verified,
            'search_role' => $search_role,
            'accounts' => $accounts,
            'openmodal' => $openmodal,
            'roles' => Role::all()
        ]);
    }


    /**
     * Show resource
     */
    public function show(Request $request)
    {
        // CHECK PERMISSION - view accounts
        if ($request->user()->cannot('update', User::class)) return redirect(route('admin'))->with('error', 'no_permission');

        $account = User::withCount('internal_notes')->find($request->id);
        if (!$account) return redirect(route('admin.accounts.index'));

        // Only admins can see admin accounts
        if (Auth::user()->role != 'admin' && $account->role == 'admin') return redirect(route('admin.accounts.index'));

        $block_reason = UserMeta::get_meta($account->id, 'block_reason');

        $avatar_media = $account->getFirstMedia('avatars');

        return view('admin.index', [
            'view_file' => 'admin.accounts.show',
            'nav_section' => 'accounts',
            'active_menu' => 'accounts',
            'active_submenu' => 'accounts',
            'account' => $account,
            'block_reason' => $block_reason ?? null,
            'avatar_media' => $avatar_media,
            'menu_section' => 'details',
            'internal_roles' => Role::where('group', 'internal')->pluck('label', 'name'),
            'account_roles' => $account->getRoleNames()->toArray()
        ]);
    }


    /**
     * Create resource
     */
    public function store(Request $request)
    {
        // CHECK PERMISSION - create accounts
        if ($request->user()->cannot('create', User::class)) return redirect(route('admin'))->with('error', 'no_permission');

        // only admins can set admin role
        if ($request->role == 'admin' && !Auth::user()->hasRole('admin')) return redirect(route('admin.accounts.index'));

        $search_role = $request->search_role;

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'role_group' => 'required',
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => 'required|min:8',
            'role' => 'required',
        ]);

        if ($validator->fails()) return redirect(route('admin.accounts.index'))->withErrors($validator)->withInput();

        $code = HelperFunctions::generateRandomInteger(12);

        $user = User::create([
            'role_group' => $request->role_group,
            'code' => $code,
            'name' => $request->name,
            'username' => $code,
            'email' => $request->email,
            'role' => $request->role,
            'password' => Hash::make($request->password),
            'email_verified_at' => $request->has('email_verified_at') ? now() : null,
        ]);

        // roles
        if ($request->role_group == 'internal') {
            $roles = $request->roles ?? [];
            if (count($roles) > 0) $user->assignRole($roles);
        }

        // process avatar     
        if ($request->hasFile('avatar')) FileFunctions::store_user_avatar($request->file('avatar'), $user);

        return redirect(route('admin.accounts.index', ['search_role' => $search_role]))->with('success', 'created');
    }


    /**
     * Update resource
     */
    public function update(Request $request)
    {
        // CHECK PERMISSION - update accounts
        if ($request->user()->cannot('update', User::class)) return redirect(route('admin'))->with('error', 'no_permission');

        // only admins can set admin role
        if ($request->role == 'admin' && Auth::user()->role != 'admin') return redirect(route('admin.accounts.index'));

        $user = User::find($request->id);
        if (!$user) return redirect(route('admin.accounts.index'));

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'role_group' => 'required',
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($user),
            ],
            'username' => [
                'required',
                'min:5',
                'max:30',
                Rule::unique('users')->ignore($user),
            ],
        ]);

        if ($validator->fails()) return redirect(route('admin.accounts.show', ['id' => $request->id]))->withErrors($validator)->withInput();

        if ($request->has('email_verified_at'))
            if ($user->email_verified_at) $email_verified_at = $user->email_verified_at;
            else $email_verified_at = now();
        else $email_verified_at = null;

        User::where('id', $request->id)->update([
            'role_group' => $request->role_group,
            'name' => $request->name,
            'username' => Str::slug($request->username, '.'),
            'email' => $request->email,
            'blocked_at' => $request->has('blocked_at') ? now() : null,
            'email_verified_at' => $email_verified_at,
        ]);

        // roles
        if ($request->role_group == 'internal') {
            $roles = $request->roles ?? [];
            if (count($roles) > 0) $user->assignRole($roles);


            // Delete roles not sent and found in database
            $existing_roles = $user->getRoleNames();
            foreach ($existing_roles as $existing_role) {
                if (!in_array($existing_role, $roles ?? []))
                    $user->removeRole($existing_role);
            }
        }

        // process avatar     
        if ($request->hasFile('avatar')) FileFunctions::store_user_avatar($request->file('avatar'), $user);

        if ($request->has('blocked_at')) UserMeta::add_meta($request->id, 'block_reason', $request->block_reason);

        // change password
        if ($request->password) {
            $validator = Validator::make($request->all(), [
                'password' => 'min:8',
            ]);

            if ($validator->fails()) return redirect(route('admin.accounts.show', ['id' => $request->id]))->withErrors($validator)->withInput();

            User::where('id', $request->id)->update([
                'password' => Hash::make($request->password)
            ]);
        }


        return redirect(route('admin.accounts.show', ['id' => $request->id]))->with('success', 'updated');
    }


    /**
     * Remove the specified resource
     */
    public function destroy(Request $request)
    {
        // CHECK PERMISSION - delete accounts
        if ($request->user()->cannot('delete', User::class)) return redirect(route('admin'))->with('error', 'no_permission');

        $account = User::find($request->id);
        if (! $account) return redirect(route('admin.accounts.index'));

        // Only admins can delete another admin
        if (Auth::user()->role != 'admin' && $account->role == 'admin') return redirect(route('admin.accounts.index'));

        User::find($request->id)->delete(); // soft delete

        return redirect(route('admin.accounts.index', ['role' => $request->role]))->with('success', 'deleted');
    }
}
