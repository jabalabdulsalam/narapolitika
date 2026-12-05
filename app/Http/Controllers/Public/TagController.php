<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Services\PublicArticleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TagController extends Controller
{
    public function __invoke(Request $request, string $slug, PublicArticleService $articles): Response
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        return Inertia::render('Tag/Show', [
            'title' => $tag->name,
            'articles' => $articles->paginateTag($tag, $request->integer('page', 1)),
        ]);
    }
}
