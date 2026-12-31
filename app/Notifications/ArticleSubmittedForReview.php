<?php

namespace App\Notifications;

use App\Models\Article;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ArticleSubmittedForReview extends Notification
{
    public function __construct(public Article $article) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Tulisan kontributor masuk: {$this->article->title}")
            ->greeting('Halo, Redaksi!')
            ->line('Ada tulisan kontributor yang menunggu tinjauan.')
            ->line("Judul: {$this->article->title}")
            ->line("Penulis: {$this->article->author->name}")
            ->line('Kategori: '.($this->article->category?->name ?? '-'))
            ->action('Tinjau tulisan', route('dashboard.reviews.index', ['article' => $this->article->id]));
    }
}
