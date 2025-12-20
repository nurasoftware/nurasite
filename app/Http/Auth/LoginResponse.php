<?php

namespace App\Http\Auth;

use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{

    public function toResponse($request)
    {

        $role = Auth::user()->role ?? null;

        if ($role == 'admin' || $role == 'internal') {
            if (tenant()) return redirect(route('admin'));
            else return redirect(route('central.admin'));
        }

        if ($role == 'user') {
            if (tenant()) return redirect(route('user'));
            return redirect(route('central.user'));
        }

        return $request->wantsJson()
            ? response()->json(['two_factor' => false])
            : redirect()->intended(config('fortify.home'));
    }
}
