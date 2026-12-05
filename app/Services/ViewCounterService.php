<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleView;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

class ViewCounterService
{
    private const SESSION_KEY = 'viewed_articles';

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|whatsapp|telegram|curl|wget|python|headless|lighthouse/i';

    /**
     * Count one view per session per article, ignoring bots. Returns whether a view was counted.
     */
    public function record(Article $article, Session $session, ?string $userAgent): bool
    {
        if (blank($userAgent) || preg_match(self::BOT_PATTERN, $userAgent) === 1) {
            return false;
        }

        $viewed = (array) $session->get(self::SESSION_KEY, []);

        if (in_array($article->id, $viewed, true)) {
            return false;
        }

        $session->put(self::SESSION_KEY, [...array_slice($viewed, -199), $article->id]);

        DB::transaction(function () use ($article): void {
            Article::query()->whereKey($article->id)->increment('views_count');

            ArticleView::query()->upsert(
                [['article_id' => $article->id, 'date' => today()->toDateString(), 'count' => 1, 'created_at' => now(), 'updated_at' => now()]],
                ['article_id', 'date'],
                ['count' => DB::raw('count + 1'), 'updated_at' => now()],
            );
        });

        return true;
    }
}
