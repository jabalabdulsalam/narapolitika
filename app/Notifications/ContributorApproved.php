<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContributorApproved extends Notification implements ShouldQueue
{
    use Queueable;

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
            ->subject('Pendaftaran kontributor Anda berhasil')
            ->greeting("Halo, {$notifiable->name}!")
            ->line('Selamat, pendaftaran Anda sebagai kontributor telah disetujui redaksi. Anda kini bisa masuk ke dasbor dan mengirim tulisan opini.')
            ->line('**Detail login Anda:**')
            ->line("Email: {$notifiable->email}")
            ->line("Username: {$notifiable->username}")
            ->line('Kata sandi: sesuai yang Anda buat saat mendaftar.')
            ->action('Masuk', route('login'))
            ->line('Lupa kata sandi? Atur ulang di '.route('password.request'))
            ->line('Setiap tulisan akan ditinjau redaksi sebelum tayang.');
    }
}
