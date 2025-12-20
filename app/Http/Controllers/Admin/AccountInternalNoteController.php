<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;
use App\Models\UserInternalNote;
use App\Models\User;
use App\Functions\FileFunctions;
use Auth;

class AccountInternalNoteController extends Controller
{

    /**
     * Account internal notes
     */
    public function index(Request $request)
    {

        // CHECK PERMISSION 
        if ($request->user()->cannot('update', User::class)) return redirect(route('admin'))->with('error', 'no_permission');

        $account = User::withCount('internal_notes')->find($request->account_id);
        if (!$account) redirect(route('admin.accounts.index'));

        $notes = UserInternalNote::where('user_id', $request->account_id)->with('author')
            ->orderByDesc('sticky')
            ->orderBy('id')
            ->paginate(25);

        return view('admin.index', [
            'view_file' => 'admin.accounts.internal-notes',
            'nav_section' => 'accounts',
            'active_menu' => 'accounts',
            'account' => $account,
            'notes' => $notes,
            'menu_section' => 'notes',
        ]);
    }


    /**
     * Create resource
     */
    public function store(Request $request)
    {
        // CHECK PERMISSION 
        if ($request->user()->cannot('update', User::class)) return redirect(route('admin'))->with('error', 'no_permission');

        $note = UserInternalNote::create([
            'note' => $request->note,
            'sticky' => $request->has('sticky') ? 1 : 0,
            'user_id' => $request->account_id,
            'created_by_user_id' => Auth::user()->id,
        ]);

        // process attachment     
        if ($request->hasFile('file')) {

            $validator = Validator::make($request->all(), [
                'file' => 'file|mimes:jpg,jpeg,png,webp,avif,mp3,mp4,avi,doc,docx,pdf,txt,xls,xlsx,csv|max:5120',
            ]);

            if (!$validator->fails()) {
                $media = FileFunctions::store_file($note, $request->file('file'), $mediaCollection = 'user_notes');
                if ($media) $note->update(['media_id' => $media->id]);
            }
        }

        return redirect(route('admin.accounts.internal-notes.index', ['account_id' => $request->account_id]))->with('success', 'created');
    }


    /**
     * Delete resource
     */
    public function destroy(Request $request)
    {
        // CHECK PERMISSION
        if ($request->user()->cannot('update', User::class)) return redirect(route('admin'))->with('error', 'no_permission');

        $note = UserInternalNote::find($request->note_id);
        if (!$note) return redirect(route('admin.accounts.internal-notes.index', ['account_id' => $request->account_id]));

         if ($note->media_id) {
            FileFunctions::delete_file($note);
        }

        UserInternalNote::where('id', $request->note_id)->delete();

        return redirect(route('admin.accounts.internal-notes.index', ['account_id' => $request->account_id]))->with('success', 'deleted');
    }
}
