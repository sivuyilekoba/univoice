<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agent\ContactIndexRequest;
use App\Http\Requests\Agent\StoreContactRequest;
use App\Http\Requests\Agent\UpdateContactBlockRequest;
use App\Http\Requests\Agent\UpdateContactRequest;
use App\Models\Account;
use App\Models\Contact;
use App\Models\User;
use App\Services\Contacts\ContactPresenter;
use App\Services\Contacts\ContactService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function __construct(
        private readonly ContactPresenter $presenter,
        private readonly ContactService $contacts,
    ) {}

    /**
     * Search and list the account contacts.
     */
    public function index(ContactIndexRequest $request): Response
    {
        return $this->renderPage($request);
    }

    /**
     * Show the contact with notes and visible conversations.
     */
    public function show(ContactIndexRequest $request, Contact $contact): Response
    {
        return $this->renderPage($request, $contact);
    }

    /**
     * Create a contact in the current account.
     */
    public function store(StoreContactRequest $request): RedirectResponse
    {
        $account = $request->attributes->get('account');

        abort_unless($account instanceof Account, 403);

        $validated = $request->validated();

        $contact = Contact::query()->create([
            'account_id' => $account->getKey(),
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone_number' => $validated['phone_number'] ?? null,
            'identifier' => $validated['identifier'] ?? null,
        ]);

        return redirect()->route('contacts.show', $contact);
    }

    /**
     * Update the contact's profile fields.
     */
    public function update(UpdateContactRequest $request, Contact $contact): RedirectResponse
    {
        $contact->fill($request->validated())->save();

        return back();
    }

    /**
     * Delete the contact and everything attached to it.
     */
    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();

        return redirect()->route('contacts.index');
    }

    /**
     * Block the contact (auto-resolving their conversations) or unblock them.
     */
    public function block(UpdateContactBlockRequest $request, Contact $contact): RedirectResponse
    {
        $this->contacts->setBlocked($contact, $request->boolean('blocked'));

        return back();
    }

    protected function renderPage(ContactIndexRequest $request, ?Contact $selected = null): Response
    {
        $account = $request->attributes->get('account');
        $user = $request->user();

        abort_unless($account instanceof Account && $user instanceof User, 403);

        $search = $request->search();
        $term = '%'.$search.'%';

        $contacts = Contact::query()
            ->when($search !== '', function (Builder $query) use ($term): void {
                $query->where(function (Builder $query) use ($term): void {
                    $query->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)
                        ->orWhere('phone_number', 'like', $term)
                        ->orWhere('identifier', 'like', $term);
                });
            })
            ->orderByDesc('last_activity_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Contact $contact): array => $this->presenter->summary($contact));

        return Inertia::render('agent/Contacts', [
            'filters' => [
                'q' => $search,
            ],
            'contacts' => $contacts,
            'counts' => [
                'total' => Contact::query()->count(),
                'blocked' => Contact::query()->where('blocked', true)->count(),
            ],
            'selectedContact' => $selected === null
                ? null
                : $this->presenter->detail($selected, $user, $account),
        ]);
    }
}
