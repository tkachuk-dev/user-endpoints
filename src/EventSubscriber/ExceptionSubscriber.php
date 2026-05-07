<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final readonly class ExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onKernelException'];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $throwable = $event->getThrowable();

        if (!$throwable instanceof InvalidArgumentException) {
            return;
        }

        $this->logger->error('Cache error: ' . $throwable->getMessage(), ['exception' => $throwable]);

        $event->setResponse(new JsonResponse(
            ['message' => 'Service temporarily unavailable. Please try again later.'],
            Response::HTTP_SERVICE_UNAVAILABLE,
        ));
    }
}