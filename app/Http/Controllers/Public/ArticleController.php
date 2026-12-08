<?php

namespace App\Http\Controllers\Public;

use App\DTOs\Public\ArticleDetailData;
use App\Http\Controllers\Controller;
use App\Services\ArticleContentRenderer;
use App\Services\PublicArticleService;
use App\Services\SeoService;
use App\Services\ViewCounterService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    /**
     * "Kabar Terkini" archive with an optional month filter (?bulan=2026-11).
     */
    public function index(Request $request, PublicArticleService $articles, SeoService $seo): Response
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan')) === 1
            ? Carbon::createFromFormat('Y-m-d', $request->query('bulan').'-01')
            : null;

        return Inertia::render('Article/Index', [
            'articles' => $articles->paginateArchive($month, $request->integer('page', 1)),
            'months' => collect($articles->archiveMonths())->map(fn (string $value): array => [
                'value' => $value,
                'label' => Carbon::createFromFormat('Y-m-d', $value.'-01')->translatedFormat('F Y'),
            ])->all(),
            'selectedMonth' => $month?->format('Y-m'),
            'seo' => $seo->archive($month?->translatedFormat('F Y'), $request->integer('page', 1)),
        ]);
    }

    public function show(Request $request, string $slug, PublicArticleService $articles, ArticleContentRenderer $renderer, ViewCounterService $views, SeoService $seo): Response|RedirectResponse
    {
        $article = $articles->findBySlug($slug);

        if (! $article) {
            $newSlug = $articles->redirectSlugFor($slug);
            abort_unless($newSlug, 404);

            return redirect()->route('articles.show', $newSlug, 301);
        }

        $views->record($article, $request->session(), $request->userAgent());

        return Inertia::render('Article/Show', [
            'article' => ArticleDetailData::fromModel($article, $body = $renderer->render($article->content)),
            'related' => $articles->related($article, excludeIds: $body->readAlsoIds),
            'seo' => $seo->article($article),
        ]);
    }
}
