<?php

namespace App\Http\Controllers\Central\User;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\Central\Upload;
use App\Models\Central\Ticket;
use App\Models\Central\TicketDepartment;
use App\Models\Central\TicketResponse;
use Auth;

class TicketController extends Controller
{

    public function __construct()
    {
       
    }


    /**
     * Show all resources
     */
    public function index(Request $request)
    {
        $tickets = Ticket::with('client')->where('user_id', Auth::user()->id)->orderBy('closed_at')->orderByDesc('id')->paginate(25);

        return view('central.user.account', [
            'view_file' => 'tickets.tickets',
            'active_menu' => 'tickets',
            'tickets' => $tickets,
        ]);
    }


    /**
     * Create ticket
     */
    public function create()
    {
        $departments = TicketDepartment::where('active', 1)->where('hidden', 0)->orderBy('title')->get();

        return view('central.user.account', [
            'view_file' => 'tickets.create',
            'active_menu' => 'tickets',
            'departments' => $departments,
        ]);
    }



    /**
     * Store ticket
     */
    public function store(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.user'))->with('error', 'demo');

        $validator = Validator::make($request->all(), [
            'subject' => 'required',
            'message' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect(route('central.user.tickets.create'))
                ->withErrors($validator)
                ->withInput();
        }

        $ticket = Ticket::create([
            'code' => strtoupper(Str::random(12)),
            'priority' => $request->priority,
            'department_id' => $request->department_id ?? null,
            'subject' => $request->subject,
            'message' => $request->message,
            'user_id' => Auth::user()->id,
        ]);

         // process file
         if ($request->hasFile('file')) {
            $file = Upload::storeFile($request->file('file'));
            Ticket::where('id', $ticket->id)->update(['file' => $file->code]);
        }
        
        return redirect(route('central.user.tickets'))->with('success', 'created');
    }


    /**
     * Show ticket
     */
    public function show(Request $request)
    {
        $lang = $request->lang;

        $responses_search_terms = $request->responses_search_terms;
        $responses_search_author = $request->responses_search_author;
        $responses_search_important = $request->responses_search_important;

        $ticket = Ticket::with('attachment')->where('user_id', Auth::user()->id)->where('code', $request->code)->first();

        if (!$ticket) return redirect(route('central.user.tickets', ['lang' => $lang]));

        $responses = TicketResponse::with('author', 'attachment')->where('ticket_id', $ticket->id);

        if ($responses_search_terms) $responses = $responses->where('tickets_responses.message', 'like', "%$responses_search_terms%");
        if ($responses_search_important == 'important') $responses = $responses->where('important_for_client', 1);
        if ($responses_search_author == 'client') $responses = $responses->where('user_id', $ticket->user_id);
        if ($responses_search_author == 'operator') $responses = $responses->where('user_id', '!=', $ticket->user_id);

        $responses = $responses->orderByDesc('id')->paginate(25);

        return view('central.user.account', [
            'view_file' => 'tickets.ticket',
            'active_menu' => 'tickets',
            'ticket' => $ticket,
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
        if (config('app.demo_mode')) return redirect(route('central.user'))->with('error', 'demo');

        $lang = $request->lang;

        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.user', ['lang' => $lang]))->with('error', 'demo');

        $ticket = Ticket::where('user_id', Auth::user()->id)->where('code', $request->code)->first();

        if (!$ticket) return redirect(route('central.user.tickets', ['lang' => $lang]));

        $validator = Validator::make($request->all(), [
            'subject' => 'required',
            'message' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect(route('central.user.tickets.show', ['lang' => $lang, 'code' => $request->code]))
                ->withErrors($validator)
                ->withInput();
        }

        Ticket::where('code', $request->code)->where('user_id', Auth::user()->id)
            ->update([
                'subject' => $request->subject,
                'message' => $request->message,
                'priority' => $request->priority,
            ]);

        return redirect(route('central.user.tickets.show', ['lang' => $lang, 'code' => $request->code]))->with('success', 'updated');
    }


    /**
     * Reply to ticket
     */
    public function reply(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.user'))->with('error', 'demo');

        $lang = $request->lang;

        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.user', ['lang' => $lang]))->with('error', 'demo');

        $ticket = Ticket::where('user_id', Auth::user()->id)->where('code', $request->code)->first();

        if (!$ticket) return redirect(route('central.user.tickets', ['lang' => $lang]));

        $validator = Validator::make($request->all(), [
            'message' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect(route('central.user.tickets.show', ['lang' => $lang, 'code' => $request->code]))
                ->withErrors($validator)
                ->withInput();
        }

        $response = TicketResponse::create([
            'ticket_id' => $ticket->id,
            'message' => $request->message,
            'user_id' => Auth::user()->id,
        ]);

        Ticket::where('id', $ticket->id)->update(['last_response' => 'client', 'last_response_at' => now()]);

        // process file
        if ($request->hasFile('file')) {
            $file = Upload::storeFile($request->file('file'));
            TicketResponse::where('id', $response->id)->update(['file' => $file->code]);
        }

        return redirect(route('central.user.tickets.show', ['lang' => $lang, 'code' => $request->code]))->with('success', 'reply_created');
    }


    /**
     * Ticket action
     */
    public function action(Request $request)
    {
        // disable action in demo mode:
        if (config('app.demo_mode')) return redirect(route('central.user'))->with('error', 'demo');

        $action = $request->action;

        $ticket = Ticket::where('user_id', Auth::user()->id)->where('id', $request->id)->first();

        if (!$ticket) return redirect(route('central.user.tickets'));

        if ($action == 'mark_important_response') {
            TicketResponse::where('id', $request->response_id)->update(['important_for_client' => 1]);
            return back()->withInput();
        }

        if ($action == 'unmark_important_response') {
            TicketResponse::where('id', $request->response_id)->update(['important_for_client' => 0]);
            return back()->withInput();
        }

        if ($action == 'delete_response') {
            TicketResponse::where('id', $request->response_id)->delete();
            return redirect(route('central.user.tickets.show', ['code' => $request->code]))->with('success', 'response_deleted');
        }

        if ($action == 'close') {
            Ticket::where('id', $ticket->id)->update(['closed_at' => now(), 'closed_by_user_id' => Auth::user()->id]);
            return redirect(route('central.user.tickets'))->with('success', 'closed');
        }

        if ($action == 'open') {
            Ticket::where('id', $ticket->id)->update(['closed_at' => null, 'closed_by_user_id' => null]);
            return redirect(route('central.user.tickets.show', ['code' => $request->code]))->with('success', 'reopened');
        }
    }
}
