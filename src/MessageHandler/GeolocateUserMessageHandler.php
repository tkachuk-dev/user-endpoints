<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\GeolocateUserMessage;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final class GeolocateUserMessageHandler
{
    public function __invoke(GeolocateUserMessage $message): void
    {
        // do something with your message
    }
}
