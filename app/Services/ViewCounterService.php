<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticleView;
use App\Models\DailyVisit;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;

class ViewCounterService
{
    private const SESSION_KEY = 'viewed_articles';

    private const VISIT_SESSION_KEY = 'visited_on';

    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|whatsapp|telegram|curl|wget|python|headless|lighthouse/i';

    /**
     * Count one view per session per article, ignoring bots. Returns whether a view was counted.
     */
    public function record(Article $article, Session $session, ?string $userAgent): bool
    {
        if ($this->isBot($userAgent)) {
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

    /**
     * Count a public page view, and a unique visitor on the session's first page of the day.
     */
    public function recordVisit(Session $session, ?string $userAgent): void
    {
        if ($this->isBot($userAgent)) {
            return;
        }

        $today = today()->toDateString();
        $isNewVisitor = $session->get(self::VISIT_SESSION_KEY) !== $today;

        if ($isNewVisitor) {
            $session->put(self::VISIT_SESSION_KEY, $today);
        }

        DailyVisit::query()->upsert(
            [['date' => $today, 'visitors' => (int) $isNewVisitor, 'page_views' => 1, 'created_at' => now(), 'updated_at' => now()]],
            ['date'],
            ['visitors' => DB::raw('visitors + '.(int) $isNewVisitor), 'page_views' => DB::raw('page_views + 1'), 'updated_at' => now()],
        );
    }

    private function isBot(?string $userAgent): bool
    {
        return blank($userAgent) || preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }
}
