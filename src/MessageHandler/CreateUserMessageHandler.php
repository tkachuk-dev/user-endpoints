<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\CreateUserMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class CreateUserMessageHandler
{
    public function __invoke(CreateUserMessage $message): void
    {
        // do something with your message
    }
}
