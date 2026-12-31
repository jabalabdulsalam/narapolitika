<?php

namespace App\Http\Controllers\Public;

use App\DTOs\ContributorRegistrationData;
use App\Http\Controllers\Controller;
use App\Http\Requests\ContributorRegistrationRequest;
use App\Models\User;
use App\Services\ContributorRegistrationService;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContributorRegistrationController extends Controller
{
    private const RESEND_MESSAGE = 'Jika email terdaftar dan belum diverifikasi, tautan baru sudah kami kirim.';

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

        return redirect()->route('contributors.verification.resend-form');
    }

    public function registered(SeoService $seo): Response
    {
        return Inertia::render('Contributor/Registered', [
            'action' => route('contributors.verification.resend'),
            'seo' => $seo->contributor('Cek Email Anda', route('contributors.verification.resend-form'), indexable: false),
        ]);
    }

    public function resend(Request $request, ContributorRegistrationService $registrations): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:255']]);

        $registrations->resend($validated['email']);
        Inertia::flash('success', self::RESEND_MESSAGE);

        return redirect()->route('contributors.verification.resend-form');
    }

    /**
     * Applicants cannot log in yet, so the signed link identifies them instead of a session.
     */
    public function verify(string $id, string $hash, ContributorRegistrationService $registrations, SeoService $seo): Response
    {
        $user = User::findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        $registrations->verify($user);

        return Inertia::render('Contributor/Verified', [
            'seo' => $seo->contributor('Email Terverifikasi', route('contributors.register'), indexable: false),
        ]);
    }
}
