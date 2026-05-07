<?php

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber;

use App\EventSubscriber\ExceptionSubscriber;
use PHPUnit\Framework\TestCase;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Throwable;

final class ExceptionSubscriberTest extends TestCase
{
    private function makeEvent(Throwable $exception): ExceptionEvent
    {
        return new ExceptionEvent(
            $this->createStub(HttpKernelInterface::class),
            new Request(),
            HttpKernelInterface::MAIN_REQUEST,
            $exception,
        );
    }

    private function makeCacheException(string $message = 'cache error'): InvalidArgumentException
    {
        return new class ($message) extends \InvalidArgumentException implements InvalidArgumentException {
        };
    }

    public function testSubscribesToKernelException(): void
    {
        $events = ExceptionSubscriber::getSubscribedEvents();

        self::assertArrayHasKey(KernelEvents::EXCEPTION, $events);
    }

    public function testReturns503OnCacheException(): void
    {
        $subscriber = new ExceptionSubscriber($this->createStub(LoggerInterface::class));
        $event = $this->makeEvent($this->makeCacheException());

        $subscriber->onKernelException($event);

        self::assertInstanceOf(JsonResponse::class, $event->getResponse());
        self::assertSame(503, $event->getResponse()->getStatusCode());
    }

    public function testResponseBodyContainsMessage(): void
    {
        $subscriber = new ExceptionSubscriber($this->createStub(LoggerInterface::class));
        $event = $this->makeEvent($this->makeCacheException());

        $subscriber->onKernelException($event);

        $body = json_decode($event->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertArrayHasKey('message', $body);
    }

    public function testLogsErrorOnCacheException(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('error');

        $subscriber = new ExceptionSubscriber($logger);
        $subscriber->onKernelException($this->makeEvent($this->makeCacheException('redis down')));
    }

    public function testIgnoresNonCacheExceptions(): void
    {
        $subscriber = new ExceptionSubscriber($this->createStub(LoggerInterface::class));
        $event = $this->makeEvent(new RuntimeException('unrelated'));

        $subscriber->onKernelException($event);

        self::assertNull($event->getResponse());
    }
}
