<?php

namespace App\DTOs;

final readonly class ContributorRegistrationData
{
    public function __construct(
        public string $name,
        public string $username,
        public string $email,
        public string $password,
        public string $bio,
    ) {}

    /**
     * @param  array<string, mixed>  $d
     */
    public static function fromArray(array $d): self
    {
        return new self(
            name: $d['name'],
            username: $d['username'],
            email: $d['email'],
            password: $d['password'],
            bio: $d['bio'],
        );
    }
}
