<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ChangesInformation;
use App\Http\Requests\Information\ContactRequest;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class ContactController extends Controller
{
    use ChangesInformation;

    public function store(ContactRequest $request): RedirectResponse
    {
        $contact = DB::transaction(function () use ($request): Contact {
            $contact = Contact::query()->create($request->details());
            $this->recordCreated($contact);

            return $contact;
        });

        return $this->saved($contact->name, 'created');
    }

    public function update(ContactRequest $request, Contact $contact): RedirectResponse
    {
        DB::transaction(function () use ($request, $contact): void {
            $before = $this->snapshot($contact);
            $contact->update($request->details());
            $this->recordUpdated($contact, $before);
        });

        return $this->saved($contact->name, 'saved');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        DB::transaction(function () use ($contact): void {
            $contact->delete();
            $this->recordDeleted($contact);
        });

        return $this->saved($contact->name, 'deleted');
    }
}
