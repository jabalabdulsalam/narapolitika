<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Enums\UserRole;
use App\Models\Article;
use App\Models\ArticleStatusLog;
use App\Models\ArticleView;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class ArticleSeeder extends Seeder
{
    private const PUBLISHED_PER_CATEGORY = 8;

    private const HEADLINE_COUNT = 5;

    public function run(): void
    {
        $admin = User::where('role', UserRole::Admin)->firstOrFail();
        $authors = User::where('role', UserRole::Author)->where('is_active', true)->get();
        $categories = Category::all();
        $tags = Tag::all();
        $daerah = $categories->firstWhere('slug', 'daerah');

        foreach ($categories as $category) {
            Article::factory()
                ->published()
                ->count(self::PUBLISHED_PER_CATEGORY)
                ->sequence(fn () => ['author_id' => $authors->random()->id])
                ->create(['category_id' => $category->id])
                ->each(function (Article $article) use ($tags, $daerah, $admin): void {
                    $this->attachRelations($article, $tags, $daerah);
                    $this->log($article, $admin, null, ArticleStatus::Published);
                    $this->seedViews($article);
                });
        }

        Article::where('status', ArticleStatus::Published)
            ->latest('published_at')
            ->take(self::HEADLINE_COUNT)
            ->get()
            ->each(fn (Article $article, int $index) => $article->update([
                'is_headline' => true,
                'headline_order' => $index + 1,
            ]));

        $this->seedNonPublished($authors, $categories, $tags, $admin);
    }

    /**
     * @param  Collection<int, User>  $authors
     * @param  Collection<int, Category>  $categories
     * @param  Collection<int, Tag>  $tags
     */
    private function seedNonPublished(Collection $authors, Collection $categories, Collection $tags, User $admin): void
    {
        $states = [
            'draft' => 6,
            'pending' => 5,
            'scheduled' => 3,
            'rejected' => 2,
            'archived' => 2,
        ];

        foreach ($states as $state => $count) {
            Article::factory()
                ->{$state}()
                ->count($count)
                ->sequence(fn () => [
                    'author_id' => $authors->random()->id,
                    'category_id' => $categories->random()->id,
                ])
                ->create()
                ->each(function (Article $article) use ($tags, $admin): void {
                    $article->tags()->attach($tags->random(2)->pluck('id'));

                    if ($article->status !== ArticleStatus::Draft) {
                        $this->log(
                            $article,
                            $article->status === ArticleStatus::Pending ? $article->author : $admin,
                            ArticleStatus::Draft,
                            $article->status,
                            $article->status === ArticleStatus::Rejected ? 'Mohon lengkapi sumber dan perbaiki judul.' : null,
                        );
                    }
                });
        }
    }

    /**
     * @param  Collection<int, Tag>  $tags
     */
    private function attachRelations(Article $article, Collection $tags, ?Category $daerah): void
    {
        $article->tags()->attach($tags->random(fake()->numberBetween(1, 3))->pluck('id'));

        if ($daerah && $article->category_id !== $daerah->id && fake()->boolean(15)) {
            $article->categories()->attach($daerah->id);
        }
    }

    private function log(Article $article, User $actor, ?ArticleStatus $from, ArticleStatus $to, ?string $note = null): void
    {
        ArticleStatusLog::create([
            'article_id' => $article->id,
            'user_id' => $actor->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }

    private function seedViews(Article $article): void
    {
        $total = 0;

        for ($day = 0; $day < 7; $day++) {
            $date = today()->subDays($day);

            if ($date->lt($article->published_at->copy()->startOfDay())) {
                break;
            }

            $count = fake()->numberBetween(0, 300);
            $total += $count;

            ArticleView::create([
                'article_id' => $article->id,
                'date' => $date,
                'count' => $count,
            ]);
        }

        $article->forceFill(['views_count' => $article->views_count + $total])->save();
    }
}
