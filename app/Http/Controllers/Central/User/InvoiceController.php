<?php


namespace App\Http\Controllers\Central\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Central\User;
use Auth;

class InvoiceController extends Controller
{
   
    public function __construct()
    {
      
    }

 
    
    public function index(Request $request)
    {
        $search_status = $request->search_status;

        $user = User::find(Auth::user()->id);  
        $invoices = $user->invoices();    

        return view('central.user.account', [
            'view_file' => 'invoices.index',
            'active_menu' => 'invoices',
            'search_status' => $search_status,

            'invoices' => $invoices,          
        ]);
    }

  

    public function download(Request $request)
    {
        $invoiceId = $request->invoice;

        if(! $invoiceId) return redirect(route('central.user'));

        $user = User::find(Auth::user()->id);  

        return $user->downloadInvoice($invoiceId, [], 'nura24-invoice-'.$invoiceId);


        //return $invoice->redirectToInvoicePdf();
      
    }

  
}
