<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\StoreContactNoteRequest;
use App\Models\Contact;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class ContactNoteController extends Controller
{
    /**
     * Add an internal note to the contact.
     */
    public function store(StoreContactNoteRequest $request, Contact $contact): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $contact->notes()->create([
            'account_id' => $contact->account_id,
            'user_id' => $user->getKey(),
            'content' => $request->string('content')->trim()->toString(),
        ]);

        return back();
    }
}
