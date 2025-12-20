<?php

namespace App\Http\Controllers\Central\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Auth;

class HomeController extends Controller
{
    
    /**
     * Homepage
     */
    public function index(Request $request)
    {
        if(Auth::user() ?? null) {
            if (Auth::user()->role == 'user') return redirect(route('central.user'));
            if (Auth::user()->role == 'admin') return redirect(route('central.admin'));
        } else return redirect(route('login'));

        //return view('central.web.index');
    }
}
