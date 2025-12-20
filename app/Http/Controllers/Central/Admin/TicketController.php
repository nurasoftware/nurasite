<?php

namespace App\Http\Controllers\Central\Admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Models\Central\Upload;
use App\Models\Central\User;
use App\Models\Central\Ticket;
use App\Models\Central\TicketDepartment;
use App\Models\Central\TicketResponse;
use DB;
use Auth;

class TicketController extends Controller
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
        $search_status = $request->search_status;
        $search_priority = $request->search_priority;
        $search_department_id = $request->search_department_id;

        $tickets = DB::table('tickets')
            ->leftJoin('users', 'tickets.user_id', '=', 'users.id')
            ->leftJoin('tickets_departments', 'tickets.department_id', '=', 'tickets_departments.id')
            ->select(
                'tickets.*',
                'tickets_departments.title as department_title',
                'users.name as client_name',
                'users.email as client_email',
                DB::raw('(SELECT count(*) FROM tickets_responses WHERE tickets_responses.ticket_id = tickets.id) as count_responses'),
                DB::raw('(SELECT count(*) FROM tickets WHERE tickets.user_id = users.id) as count_client_tickets'),
                DB::raw('(SELECT count(*) FROM tickets WHERE tickets.user_id = users.id AND tickets.closed_at IS NULL) as count_client_open_tickets'),
                DB::raw('(SELECT name FROM users WHERE tickets.closed_by_user_id = users.id) as closed_by_user_name')
            );

        if ($search_terms) $tickets = $tickets->where(function ($query) use ($search_terms) {
            $query->where('tickets.subject', 'like', "%$search_terms%")
                ->orWhere('tickets.code', 'like', "%$search_terms%");
        });

        if ($search_status) {
            if ($search_status == 'new') $tickets = $tickets->whereNull('tickets.closed_at')->whereNull('tickets.last_response');
            if ($search_status == 'closed') $tickets = $tickets->whereNotNull('tickets.closed_at');
            if ($search_status == 'waiting_client') $tickets = $tickets->whereNull('tickets.closed_at')->where('tickets.last_response', 'operator');
            if ($search_status == 'waiting_operator') $tickets = $tickets->whereNull('tickets.closed_at')->where('tickets.last_response', 'client');
        }

        if (isset($search_priority)) $tickets = $tickets->where('tickets.priority', $search_priority);
        if ($search_department_id) $tickets = $tickets->where('tickets.department_id', $search_department_id);

        $tickets = $tickets->orderBy('tickets.closed_at', 'asc')->orderBy('tickets.id', 'desc')->paginate(25);

        $count_new_tickets = Ticket::whereNull('closed_at')->whereNull('last_response')->count();

        $count_waiting_operator_tickets = Ticket::whereNull('closed_at')->where('last_response', 'client')->count();

        $departments = TicketDepartment::orderByDesc('active')->orderBy('title')->get();

        return view('central.admin.index', [
            'view_file' => 'tickets.index',
            'active_menu' => 'tickets',
            'active_tab' => 'tickets',
            'search_terms' => $search_terms,
            'search_department_id' => $search_department_id,
            'search_status' => $search_status,
            'search_priority' => $search_priority,
            'tickets' => $tickets,
            'departments' => $departments,
            'count_new_tickets' => $count_new_tickets,
            'count_waiting_operator_tickets' => $count_waiting_operator_tickets,
        ]);
    }



    /**
     * Show resource
     */
    public function show(Request $request)
    {

        $ticket = Ticket::with('client', 'closed_by', 'department', 'attachment')
            ->select('tickets.*', DB::raw('(SELECT name FROM users WHERE tickets.closed_by_user_id = users.id) as closed_by_user_name'))
            ->where('id', $request->id)
            ->first();

        if (!$ticket) return redirect(route('central.admin.tickets'));

        $departments = TicketDepartment::where('active', 1)->orderBy('title')->get();

        $responses_search_terms = $request->responses_search_terms;
        $responses_search_author = $request->responses_search_author;
        $responses_search_important = $request->responses_search_important;

        $responses = TicketResponse::with('author', 'attachment')->where('ticket_id', $request->id);

        if ($responses_search_terms) $responses = $responses->where('tickets_responses.message', 'like', "%$responses_search_terms%");
        if ($responses_search_important == 'important') $responses = $responses->where('important_for_operator', 1);
        if ($responses_search_author == 'client') $responses = $responses->where('user_id', $ticket->user_id);
        if ($responses_search_author == 'operator') $responses = $responses->where('user_id', '!=', $ticket->user_id);

        $responses = $responses->orderByDesc('id')->paginate(25);

        return view('central.admin.index', [
            'view_file' => 'tickets.ticket',
            'active_menu' => 'tickets',
            'tab_tickets' => 'tickets',
            'menu_tab' => 'details',
            'ticket' => $ticket,
            'departments' => $departments,
            'responses' => $responses,
            'responses_search_terms' => $responses_search_terms,
            'responses_search_author' => $responses_search_author,
            'responses_search_important' => $responses_search_important,
        ]);
    }


    /**
     * Update resource
     */
    public function update(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        if (!check_access('tickets')) return redirect(route('central.admin'));

        $id = $request->id;

        $validator = Validator::make($request->all(), [
            'subject' => 'required',
            'message' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect(route('central.admin.tickets.show', ['id' => $id]))
                ->withErrors($validator)
                ->withInput();
        }

        $inputs = $request->all(); // retrieve all of the input data as an array            

        Ticket::where('id', $id)
            ->update([
                'subject' => $inputs['subject'],
                'message' => $inputs['message'],
                'department_id' => $inputs['department_id'],
                'priority' => $inputs['priority'],
            ]);

        return redirect(route('central.admin.tickets.show', ['id' => $id]))->with('success', 'updated');
    }


    /**
     * Remove the specified resource
     */
    public function destroy(Request $request)
    {
        if (!check_access('tickets', 'manager')) return redirect(route('central.admin'));

        $id = $request->id;

        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        Ticket::where('id', $id)->delete();
        TicketResponse::where('ticket_id', $id)->delete();
        
        return redirect(route('central.admin.tickets'))->with('success', 'deleted');
    }


    /**
     * Reply to ticket
     */
    public function reply(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        $validator = Validator::make($request->all(), [
            'message' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect(route('central.admin.tickets.show', ['id' => $request->id]))
                ->withErrors($validator)
                ->withInput();
        }

        $response = TicketResponse::create([
            'ticket_id' => $request->id,
            'message' => $request->message,
            'user_id' => Auth::user()->id,
        ]);

        Ticket::where('id', $request->id)->update(['last_response' => 'operator', 'last_response_at' => now()]);

          // process file
          if ($request->hasFile('file')) {
            $file = Upload::storeFile($request->file('file'));
            TicketResponse::where('id', $response->id)->update(['file' => $file->code]);
        }       

        return redirect(route('central.admin.tickets.show', ['id' => $request->id]))->with('success', 'reply_created');
    }


    /**
     * Ticket action
     */
    public function action(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.admin'))->with('error', 'demo');

        $action = $request->action;

        $ticket = Ticket::where('id', $request->id)->first();
        if (!$ticket) return redirect(route('user.tickets'));

        if ($action == 'mark_important_response') {
            TicketResponse::where('id', $request->response_id)->update(['important_for_operator' => 1]);
            return back()->withInput();
        }

        if ($action == 'unmark_important_response') {
            TicketResponse::where('id', $request->response_id)->update(['important_for_operator' => 0]);
            return back()->withInput();
        }

        if ($action == 'delete_response') {            
            TicketResponse::where('id', $request->response_id)->delete();
            return redirect(route('central.admin.tickets.show', ['id' => $request->id]))->with('success', 'response_deleted');
        }

        if ($action == 'close') {
            Ticket::where('id', $request->id)->update(['closed_at' => now(), 'closed_by_user_id' => Auth::user()->id]);
            return redirect(route('central.admin.tickets'))->with('success', 'closed');
        }

        if ($action == 'open') {
            Ticket::where('id', $request->id)->update(['closed_at' => null, 'closed_by_user_id' => null]);
            return redirect(route('central.admin.tickets.show', ['id' => $request->id]))->with('success', 'reopened');
        }
    }
   
}
