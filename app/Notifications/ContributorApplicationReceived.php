<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContributorApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * The applicant may be rejected, and so deleted, before the mail goes out.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public User $applicant) {}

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
            ->subject("Pendaftar kontributor baru: {$this->applicant->name}")
            ->greeting('Halo, Redaksi!')
            ->line('Ada kontributor baru yang mendaftar. Pendaftaran ini menunggu persetujuan Anda.')
            ->line("Nama: {$this->applicant->name}")
            ->line("Username: {$this->applicant->username}")
            ->line("Email: {$this->applicant->email}")
            ->line("Bio: {$this->applicant->bio}")
            ->action('Tinjau pendaftaran', route('dashboard.users.index', ['status' => 'pending']));
    }
}
