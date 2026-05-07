<?php

declare(strict_types=1);

namespace App\Dto;

readonly class UserDto
{
    /**
     * @param list<string> $phoneNumbers
     */
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastName,
        public string $ipAddress,
        public ?string $country,
        public array $phoneNumbers,
        public ?string $createdAt,
    ) {
    }
}