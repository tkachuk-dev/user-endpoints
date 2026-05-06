<?php

declare(strict_types=1);

namespace App\Message;

use App\Dto\CreateUserDto;
use Symfony\Component\Messenger\Attribute\AsMessage;

#[AsMessage('async')]
final readonly class CreateUserMessage
{
    public function __construct(
        public CreateUserDto $createUserDto,
        public ?string $ipAddress = null,
    ) {
    }
}
