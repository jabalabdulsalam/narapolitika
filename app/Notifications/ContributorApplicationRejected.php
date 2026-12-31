<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContributorApplicationRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $name) {}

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
            ->subject('Pendaftaran kontributor belum dapat kami terima')
            ->greeting("Halo, {$this->name}.")
            ->line('Terima kasih atas minat Anda menjadi kontributor. Untuk saat ini pendaftaran Anda belum dapat kami terima, dan data pendaftaran sudah kami hapus.')
            ->line('Anda dapat mendaftar kembali di lain waktu.');
    }
}
