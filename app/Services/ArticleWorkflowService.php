<?php

namespace App\Services;

use App\Enums\ArticleStatus;
use App\Exceptions\InvalidArticleTransition;
use App\Models\Article;
use App\Models\User;
use App\Notifications\ArticleStatusChanged;
use App\Notifications\ArticleSubmittedForReview;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ArticleWorkflowService
{
    /**
     * Allowed status changes: from => list of targets.
     *
     * @var array<string, list<ArticleStatus>>
     */
    private const TRANSITIONS = [
        'draft' => [ArticleStatus::Pending],
        'rejected' => [ArticleStatus::Pending],
        'pending' => [ArticleStatus::Published, ArticleStatus::Scheduled, ArticleStatus::Rejected],
        'scheduled' => [ArticleStatus::Published],
        'published' => [ArticleStatus::Archived, ArticleStatus::Draft],
        'archived' => [],
    ];

    public function submit(Article $article, User $actor): void
    {
        if (blank(strip_tags((string) $article->content, '<img><iframe>'))) {
            throw InvalidArticleTransition::because('Artikel tanpa konten tidak bisa diajukan.');
        }

        $this->transition($article, ArticleStatus::Pending, $actor);
    }

    /**
     * Publish now, or schedule when the given time is in the future.
     */
    public function publish(Article $article, User $actor, ?CarbonInterface $at = null): void
    {
        $this->ensureReviewer($actor);

        // Scheduled articles go live only through the scheduler.
        if ($article->status !== ArticleStatus::Pending) {
            throw InvalidArticleTransition::between($article->status, $at?->isFuture() ? ArticleStatus::Scheduled : ArticleStatus::Published);
        }

        if ($at !== null && $at->isFuture()) {
            $this->transition($article, ArticleStatus::Scheduled, $actor, attributes: ['published_at' => $at]);

            return;
        }

        $this->transition($article, ArticleStatus::Published, $actor, attributes: ['published_at' => now()]);
    }

    public function reject(Article $article, User $actor, string $note): void
    {
        $this->ensureReviewer($actor);

        if (blank($note)) {
            throw InvalidArticleTransition::because('Penolakan wajib disertai catatan.');
        }

        $this->transition($article, ArticleStatus::Rejected, $actor, trim($note));
    }

    /**
     * Pull a published article back to draft. It leaves the public site and the headline slider.
     */
    public function unpublish(Article $article, User $actor): void
    {
        $this->ensureReviewer($actor);

        $this->transition($article, ArticleStatus::Draft, $actor, attributes: ['is_headline' => false, 'headline_order' => null]);
    }

    public function archive(Article $article, User $actor): void
    {
        $this->ensureReviewer($actor);

        $this->transition($article, ArticleStatus::Archived, $actor, attributes: ['is_headline' => false, 'headline_order' => null]);
    }

    /**
     * Publish every scheduled article whose time has come. Returns the number published.
     */
    public function publishDueScheduled(): int
    {
        $due = Article::query()
            ->where('status', ArticleStatus::Scheduled)
            ->where('published_at', '<=', now())
            ->get();

        $published = 0;

        foreach ($due as $article) {
            try {
                $this->transition($article, ArticleStatus::Published, null);
                $published++;
            } catch (InvalidArticleTransition) {
                // Status changed by an admin after the query ran; leave it as is.
            }
        }

        return $published;
    }

    public function canTransition(Article $article, ArticleStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$article->status->value], true);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transition(Article $article, ArticleStatus $to, ?User $actor, ?string $note = null, array $attributes = []): void
    {
        DB::transaction(function () use ($article, $to, $actor, $note, $attributes): void {
            $article = Article::query()->lockForUpdate()->findOrFail($article->id);
            $from = $article->status;

            if (! $this->canTransition($article, $to)) {
                throw InvalidArticleTransition::between($from, $to);
            }

            $article->update([...$attributes, 'status' => $to]);

            $article->statusLogs()->create([
                'user_id' => $actor?->id,
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
            ]);
        });

        $article->refresh();
        $this->notifyContributor($article, $note);
    }

    /**
     * Email contributors when their article enters review, needs revision, or goes live; editors hear about new submissions.
     */
    private function notifyContributor(Article $article, ?string $note): void
    {
        if (! in_array($article->status, [ArticleStatus::Pending, ArticleStatus::Rejected, ArticleStatus::Published], true)
            || ! $article->author?->isContributor()) {
            return;
        }

        $this->sendQuietly(fn () => $article->author->notify(new ArticleStatusChanged($article, $note)));

        if ($article->status === ArticleStatus::Pending) {
            $this->sendQuietly(fn () => Notification::route('mail', config('mail.editorial_address'))->notify(new ArticleSubmittedForReview($article)));
        }
    }

    /**
     * The status change is already saved; a mail outage must not undo it.
     */
    private function sendQuietly(Closure $send): void
    {
        try {
            $send();
        } catch (TransportExceptionInterface $exception) {
            report($exception);
        }
    }

    private function ensureReviewer(User $actor): void
    {
        if (! $actor->isEditorialStaff()) {
            throw InvalidArticleTransition::because('Hanya redaksi (admin atau editor) yang dapat menerbitkan, menjadwalkan, menolak, atau menarik artikel.');
        }
    }
}
