<?php

namespace App\Services;

use App\Models\ContactMessage;

class ContactMessageService
{
    public function markAsRead(ContactMessage $message): void
    {
        if ($message->read_at === null) {
            $message->update(['read_at' => now()]);
        }
    }

    public function delete(ContactMessage $message): void
    {
        $message->delete();
    }
}
