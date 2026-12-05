<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\PublicArticleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function __invoke(Request $request, string $slug, PublicArticleService $articles): Response
    {
        $category = Category::query()->active()->where('slug', $slug)->firstOrFail();

        return Inertia::render('Category/Show', [
            'title' => $category->name,
            'description' => $category->description,
            'articles' => $articles->paginateCategory($category, $request->integer('page', 1)),
        ]);
    }
}
