<?php

namespace App\Services;

use App\DTOs\ContactMessageData;
use App\Models\ContactMessage;

class ContactMessageService
{
    public function create(ContactMessageData $data): ContactMessage
    {
        return ContactMessage::create([
            'name' => $data->name,
            'email' => $data->email,
            'subject' => $data->subject,
            'message' => $data->message,
        ]);
    }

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
