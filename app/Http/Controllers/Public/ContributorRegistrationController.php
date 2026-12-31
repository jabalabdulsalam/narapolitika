<?php

namespace App\Http\Controllers\Public;

use App\DTOs\ContributorRegistrationData;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContributorRegistrationRequest;
use App\Services\ContributorRegistrationService;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContributorRegistrationController extends Controller
{
    public function create(SeoService $seo): Response
    {
        return Inertia::render('Contributor/Register', [
            'action' => route('contributors.store'),
            'termsUrl' => route('pages.show', 'ketentuan-kiriman-tulisan'),
            'seo' => $seo->contributor('Daftar Kontributor', route('contributors.register')),
        ]);
    }

    /**
     * Bots that fill the hidden honeypot field see the same next page, but no account is created.
     */
    public function store(ContributorRegistrationRequest $request, ContributorRegistrationService $registrations): RedirectResponse
    {
        if (blank($request->input('website'))) {
            $registrations->register(ContributorRegistrationData::fromArray($request->validated()));
        }

        return redirect()->route('contributors.registered');
    }

    public function registered(SeoService $seo): Response
    {
        return Inertia::render('Contributor/Registered', [
            'seo' => $seo->contributor('Pendaftaran Diterima', route('contributors.registered'), indexable: false),
        ]);
    }
}
