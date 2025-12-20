<?php

namespace App\Http\Controllers\Central\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\Central\Ticket;
use App\Models\Central\TicketDepartment;
use Auth;

class TicketDepartmentController extends Controller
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
        $departments = TicketDepartment::orderByDesc('active')->orderBy('title')->paginate(25);

        return view('central.admin.index', [
            'view_file' => 'tickets.departments',
            'active_menu' => 'tickets',
            'active_submenu' => 'tickets',
            'active_tab' => 'departments',
            'departments' => $departments,
        ]);
    }


    /**
     * Create resource
     */
    public function store(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        $validator = Validator::make($request->all(), [
            'title' => 'required',
        ]);

        if ($validator->fails()) return redirect(route('central.admin.tickets.departments.index'))->withErrors($validator)->withInput();

        if (TicketDepartment::where('title', $request->title)->exists()) return redirect(route('central.admin.tickets.departments.index'))->with('error', 'duplicate');

        TicketDepartment::create([
            'title' => $request->title,
            'description' => $request->description,
            'active' => $request->has('active') ? 1 : 0,
            'hidden' => $request->has('hidden') ? 1 : 0,
        ]);

        return redirect(route('central.admin.tickets.departments.index'))->with('success', 'created');
    }


    /**
     * Update resource
     */
    public function update(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        $validator = Validator::make($request->all(), [
            'title' => 'required',
        ]);

        if ($validator->fails()) return redirect(route('central.admin.tickets.departments.index', ['id' => $request->id]))->withErrors($validator)->withInput();

        if (TicketDepartment::where('title', $request->title)->where('id', '!=', $request->id)->exists()) return redirect(route('central.admin.tickets.departments.index'))->with('error', 'duplicate');

        TicketDepartment::where('id', $request->id)->update([
            'title' => $request->title,
            'description' => $request->description,
            'active' => $request->has('active') ? 1 : 0,
            'hidden' => $request->has('hidden') ? 1 : 0,
        ]);

        return redirect(route('central.admin.tickets.departments.index'))->with('success', 'updated');
    }


    /**
     * Remove the specified resource
     */
    public function destroy(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        Ticket::where('department_id', $request->id)->update(['department_id' => null]);
        TicketDepartment::where('id', $request->id)->delete();

        return redirect(route('central.admin.tickets.departments.index'))->with('success', 'deleted');
    }
}
