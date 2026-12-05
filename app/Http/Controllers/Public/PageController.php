<?php

namespace App\Http\Controllers\Public;

use App\DTOs\Public\PageContentData;
use App\Enums\PageTemplate;
use App\Http\Controllers\Controller;
use App\Services\EditorialService;
use App\Services\PageService;
use App\Services\PublicLayoutService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    /**
     * Static pages. Pages using the Redaksi or Kontak template live at their dedicated URLs.
     */
    public function show(string $slug, PageService $pages): Response|RedirectResponse
    {
        $page = $pages->findPublished($slug);
        abort_unless($page, 404);

        return match ($page->template) {
            PageTemplate::Redaksi => redirect()->route('pages.redaksi', status: 301),
            PageTemplate::Contact => redirect()->route('pages.contact', status: 301),
            PageTemplate::Default => Inertia::render('Page/Default', ['page' => PageContentData::fromModel($page)]),
        };
    }

    public function redaksi(PageService $pages, EditorialService $editorial, PublicLayoutService $layout): Response
    {
        $page = $pages->findPublishedByTemplate(PageTemplate::Redaksi);

        return Inertia::render('Page/Redaksi', [
            'page' => $page ? PageContentData::fromModel($page) : null,
            'publisher' => $layout->site()->publisher,
            'groups' => $editorial->publicGroups(),
        ]);
    }

    public function contact(PageService $pages): Response
    {
        $page = $pages->findPublishedByTemplate(PageTemplate::Contact);

        return Inertia::render('Page/Contact', [
            'page' => $page ? PageContentData::fromModel($page) : null,
            'action' => route('contact.store'),
        ]);
    }
}
