<?php

namespace App\Policies;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ArticlePolicy
{
    private const AUTHOR_EDITABLE_STATUSES = [ArticleStatus::Draft, ArticleStatus::Rejected];

    /**
     * Authors may open the list; the list itself is scoped to their own articles.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Article $article): bool
    {
        return $user->isEditorialStaff() || $this->owns($user, $article);
    }

    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Admins and editors may edit any article, including one under review.
     */
    public function update(User $user, Article $article): Response
    {
        return $user->isEditorialStaff() ? Response::allow() : $this->authorCanModify($user, $article);
    }

    /**
     * Authors may delete only their drafts; once submitted the article is part of the editorial workflow.
     */
    public function delete(User $user, Article $article): Response
    {
        if ($user->isAdmin()) {
            return Response::allow();
        }

        if (! $this->owns($user, $article)) {
            return Response::denyAsNotFound();
        }

        return $article->status === ArticleStatus::Draft
            ? Response::allow()
            : Response::deny('Hanya artikel berstatus draf yang dapat dihapus.');
    }

    public function submit(User $user, Article $article): Response
    {
        return $this->authorCanModify($user, $article);
    }

    /**
     * Publish, schedule, reject, and pull back articles.
     */
    public function review(User $user): bool
    {
        return $user->isEditorialStaff();
    }

    public function restore(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    public function forceDelete(User $user, Article $article): bool
    {
        return $user->isAdmin();
    }

    private function authorCanModify(User $user, Article $article): Response
    {
        if ($user->isAdmin()) {
            return Response::allow();
        }

        if (! $this->owns($user, $article)) {
            return Response::denyAsNotFound();
        }

        return in_array($article->status, self::AUTHOR_EDITABLE_STATUSES, true)
            ? Response::allow()
            : Response::deny('Artikel yang sedang ditinjau, terjadwal, atau sudah terbit tidak dapat diubah.');
    }

    private function owns(User $user, Article $article): bool
    {
        return $article->author()->is($user);
    }
}
