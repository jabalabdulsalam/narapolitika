<?php

namespace App\DTOs;

final readonly class ContactMessageData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $subject,
        public string $message,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            name: $d['name'],
            email: $d['email'],
            subject: $d['subject'],
            message: $d['message'],
        );
    }
}
