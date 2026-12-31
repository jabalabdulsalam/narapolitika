<?php

use App\Enums\ArticleStatus;
use App\Exceptions\InvalidArticleTransition;
use App\Models\Article;
use App\Models\User;
use App\Notifications\ArticleStatusChanged;
use App\Notifications\ArticleSubmittedForReview;
use App\Services\ArticleWorkflowService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function () {
    $this->workflow = app(ArticleWorkflowService::class);
    $this->admin = User::factory()->admin()->create();
});

/**
 * Run one workflow action against an article.
 */
function runWorkflowAction(ArticleWorkflowService $workflow, string $action, Article $article, User $actor): void
{
    match ($action) {
        'submit' => $workflow->submit($article, $actor),
        'publish' => $workflow->publish($article, $actor),
        'schedule' => $workflow->publish($article, $actor, now()->addDay()),
        'reject' => $workflow->reject($article, $actor, 'Perbaiki data.'),
        'unpublish' => $workflow->unpublish($article, $actor),
        'archive' => $workflow->archive($article, $actor),
    };
}

test('allowed transitions change the status and are logged', function (string $from, string $action, ArticleStatus $to) {
    $article = Article::factory()->{$from}()->create();

    runWorkflowAction($this->workflow, $action, $article, $this->admin);

    expect($article->fresh()->status)->toBe($to);
    $this->assertDatabaseHas('article_status_logs', [
        'article_id' => $article->id,
        'user_id' => $this->admin->id,
        'from_status' => $from,
        'to_status' => $to->value,
    ]);
})->with([
    ['draft', 'submit', ArticleStatus::Pending],
    ['rejected', 'submit', ArticleStatus::Pending],
    ['pending', 'publish', ArticleStatus::Published],
    ['pending', 'schedule', ArticleStatus::Scheduled],
    ['pending', 'reject', ArticleStatus::Rejected],
    ['published', 'unpublish', ArticleStatus::Draft],
    ['published', 'archive', ArticleStatus::Archived],
]);

test('invalid transitions throw and leave the article untouched', function (string $from, string $action) {
    $article = Article::factory()->{$from}()->create();

    expect(fn () => runWorkflowAction($this->workflow, $action, $article, $this->admin))
        ->toThrow(InvalidArticleTransition::class);

    expect($article->fresh()->status->value)->toBe($from)
        ->and($article->statusLogs()->count())->toBe(0);
})->with([
    ['draft', 'publish'],
    ['draft', 'schedule'],
    ['draft', 'reject'],
    ['draft', 'archive'],
    ['draft', 'unpublish'],
    ['pending', 'submit'],
    ['pending', 'archive'],
    ['scheduled', 'submit'],
    ['scheduled', 'publish'],
    ['scheduled', 'reject'],
    ['published', 'submit'],
    ['published', 'publish'],
    ['published', 'reject'],
    ['rejected', 'publish'],
    ['rejected', 'archive'],
    ['archived', 'submit'],
    ['archived', 'publish'],
    ['archived', 'unpublish'],
]);

test('authors cannot publish, schedule, reject, pull back, or archive', function (string $from, string $action) {
    $author = User::factory()->reporter()->create();
    $article = Article::factory()->{$from}()->for($author, 'author')->create();

    expect(fn () => runWorkflowAction($this->workflow, $action, $article, $author))
        ->toThrow(InvalidArticleTransition::class);

    expect($article->fresh()->status->value)->toBe($from);
})->with([
    ['pending', 'publish'],
    ['pending', 'schedule'],
    ['pending', 'reject'],
    ['published', 'unpublish'],
    ['published', 'archive'],
]);

test('a rejection requires a note, which is logged', function () {
    $article = Article::factory()->pending()->create();

    expect(fn () => $this->workflow->reject($article, $this->admin, '  '))
        ->toThrow(InvalidArticleTransition::class, 'Penolakan wajib disertai catatan.');

    $this->workflow->reject($article, $this->admin, 'Sumber belum jelas.');

    expect($article->statusLogs()->sole()->note)->toBe('Sumber belum jelas.');
});

test('an article without content cannot be submitted', function () {
    $article = Article::factory()->draft()->create(['content' => '<p></p>']);

    expect(fn () => $this->workflow->submit($article, $this->admin))
        ->toThrow(InvalidArticleTransition::class, 'Artikel tanpa konten tidak bisa diajukan.');
});

test('publishing sets the publish time and scheduling keeps the future time', function () {
    $this->freezeSecond();
    $now = Article::factory()->pending()->create();
    $later = Article::factory()->pending()->create();

    $this->workflow->publish($now, $this->admin);
    $this->workflow->publish($later, $this->admin, now()->addHours(3));

    expect($now->fresh()->published_at->equalTo(now()))->toBeTrue()
        ->and($later->fresh()->published_at->equalTo(now()->addHours(3)))->toBeTrue()
        ->and(Article::published()->pluck('id')->all())->toBe([$now->id]);
});

test('pulling back or archiving removes the article from the headlines', function (string $action) {
    $article = Article::factory()->headline()->create();

    runWorkflowAction($this->workflow, $action, $article, $this->admin);

    expect($article->fresh())->is_headline->toBeFalse()->headline_order->toBeNull();
})->with(['unpublish', 'archive']);

test('the scheduler publishes only scheduled articles that are due', function () {
    $due = Article::factory()->scheduled()->create(['published_at' => now()->subMinute()]);
    $future = Article::factory()->scheduled()->create(['published_at' => now()->addHour()]);

    Artisan::call('articles:publish-scheduled');

    expect($due->fresh()->status)->toBe(ArticleStatus::Published)
        ->and($future->fresh()->status)->toBe(ArticleStatus::Scheduled);
    $this->assertDatabaseHas('article_status_logs', [
        'article_id' => $due->id,
        'user_id' => null,
        'from_status' => 'scheduled',
        'to_status' => 'published',
    ]);
});

test('the scheduler command runs every minute', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'articles:publish-scheduled'));

    expect($event?->expression)->toBe('* * * * *');
});

test('contributors are emailed when their article is submitted, sent back, or published', function () {
    Notification::fake();
    $contributor = User::factory()->contributor()->create();
    $article = Article::factory()->draft()->create(['author_id' => $contributor->id]);

    $this->workflow->submit($article, $contributor);
    $this->workflow->reject($article, $this->admin, 'Tambahkan sumber data.');
    $this->workflow->submit($article, $contributor);
    $this->workflow->publish($article, $this->admin);

    $sent = Notification::sent($contributor, ArticleStatusChanged::class)
        ->map(fn (ArticleStatusChanged $notification) => $notification->toMail($contributor)->subject);

    expect($sent->all())->toBe([
        'Tulisan Anda sedang ditinjau redaksi',
        'Tulisan Anda perlu revisi',
        'Tulisan Anda sedang ditinjau redaksi',
        'Tulisan Anda telah dipublikasikan',
    ]);
    Notification::assertSentTo($contributor, ArticleStatusChanged::class, fn (ArticleStatusChanged $notification) => $notification->note === 'Tambahkan sumber data.');
});

test('staff authors are not emailed about their own article status', function () {
    Notification::fake();
    $reporter = User::factory()->reporter()->create();

    $this->workflow->submit(Article::factory()->draft()->create(['author_id' => $reporter->id]), $reporter);

    Notification::assertNothingSent();
});

test('a mail failure does not undo the status change', function () {
    Notification::shouldReceive('send')->andThrow(new TransportException('SMTP down'));
    $contributor = User::factory()->contributor()->create();
    $article = Article::factory()->draft()->create(['author_id' => $contributor->id]);

    $this->workflow->submit($article, $contributor);

    expect($article->fresh()->status)->toBe(ArticleStatus::Pending);
});

test('the editors are emailed each time a contributor submits an article', function () {
    Notification::fake();
    $contributor = User::factory()->contributor()->create();
    $article = Article::factory()->draft()->create(['author_id' => $contributor->id]);

    $this->workflow->submit($article, $contributor);
    $this->workflow->reject($article, $this->admin, 'Tambahkan sumber data.');
    $this->workflow->submit($article, $contributor);
    $this->workflow->publish($article, $this->admin);

    Notification::assertSentOnDemandTimes(ArticleSubmittedForReview::class, 2);
    Notification::assertSentOnDemand(
        ArticleSubmittedForReview::class,
        fn (ArticleSubmittedForReview $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'narapolitikadotnet@gmail.com'
            && $notification->article->is($article)
            && $notification->toMail($notifiable)->subject === "Tulisan kontributor masuk: {$article->title}",
    );
});
