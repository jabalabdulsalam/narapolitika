<?php

namespace App\Http\Controllers\Public;

use App\DTOs\ContactMessageData;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContactMessageRequest;
use App\Services\ContactMessageService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ContactController extends Controller
{
    /**
     * Bots that fill the hidden honeypot field get the same success response, but nothing is stored.
     */
    public function __invoke(ContactMessageRequest $request, ContactMessageService $messages): RedirectResponse
    {
        if (blank($request->input('website'))) {
            $messages->create(ContactMessageData::fromArray($request->validated()));
        }

        Inertia::flash('success', 'Terima kasih, pesan Anda sudah kami terima.');

        return redirect()->route('pages.contact');
    }
}
