<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContributorApproved extends Notification
{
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
            ->subject('Akun kontributor Anda disetujui')
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Akun kontributor Anda sudah disetujui. Anda kini bisa masuk ke dasbor dan mengirim tulisan opini.')
            ->action('Masuk', route('login'))
            ->line('Setiap tulisan akan ditinjau redaksi sebelum tayang.');
    }
}
