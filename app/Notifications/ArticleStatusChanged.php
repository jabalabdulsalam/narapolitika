<?php

namespace App\Notifications;

use App\Enums\ArticleStatus;
use App\Models\Article;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ArticleStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The article may be deleted before the mail goes out.
     */
    public bool $deleteWhenMissingModels = true;

    public ArticleStatus $status;

    public function __construct(public Article $article, public ?string $note = null)
    {
        $this->status = $article->status;
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->article->title;
        $message = (new MailMessage)->greeting("Halo, {$notifiable->name}!");

        return match ($this->status) {
            ArticleStatus::Pending => $message
                ->subject('Tulisan Anda sedang ditinjau redaksi')
                ->line("Tulisan \"{$title}\" sudah kami terima dan sedang dalam tinjauan redaksi.")
                ->line('Kami akan mengabari Anda lewat email setelah tinjauan selesai.'),
            ArticleStatus::Rejected => $message
                ->subject('Tulisan Anda perlu revisi')
                ->line("Redaksi meminta revisi untuk tulisan \"{$title}\".")
                ->line("Catatan redaksi: {$this->note}")
                ->action('Revisi tulisan', route('dashboard.articles.edit', $this->article))
                ->line('Setelah diperbaiki, ajukan kembali tulisan Anda untuk ditinjau.'),
            ArticleStatus::Published => $message
                ->subject('Tulisan Anda telah dipublikasikan')
                ->line("Selamat! Tulisan \"{$title}\" telah dipublikasikan.")
                ->action('Lihat tulisan', route('articles.show', $this->article->slug))
                ->line('Terima kasih atas kontribusi Anda.'),
        };
    }
}
