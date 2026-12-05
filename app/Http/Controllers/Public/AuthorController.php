<?php

namespace App\Http\Controllers\Public;

use App\DTOs\Public\AuthorData;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\PublicArticleService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuthorController extends Controller
{
    /**
     * Authors without published articles are only public when they are listed in the editorial team.
     */
    public function __invoke(Request $request, string $username, PublicArticleService $articles): Response
    {
        $author = User::query()->where('username', $username)->with('avatar')->firstOrFail();
        $list = $articles->paginateAuthor($author, $request->integer('page', 1));

        abort_if($list->total === 0 && ! $author->editorialMemberships()->exists(), 404);

        return Inertia::render('Author/Show', [
            'author' => AuthorData::fromModel($author, withProfile: true, articleCount: $list->total),
            'articles' => $list,
        ]);
    }
}
