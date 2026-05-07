<?php

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler;

use App\Dto\CreateUserDto;
use App\Entity\User;
use App\Message\CreateUserMessage;
use App\Message\GeolocateUserMessage;
use App\MessageHandler\CreateUserMessageHandler;
use App\Repository\UserRepository;
use App\Service\UserQueryService;
use PHPUnit\Framework\TestCase;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use ReflectionProperty;
use stdClass;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\TransportException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

final class CreateUserMessageHandlerTest extends TestCase
{
    private function makeQueryService(?TagAwareCacheInterface $cache = null): UserQueryService
    {
        return new UserQueryService(
            $this->createStub(UserRepository::class),
            $cache ?? $this->createStub(TagAwareCacheInterface::class),
        );
    }

    private function buildHandler(
        UserRepository $repo,
        UserQueryService $queryService,
        MessageBusInterface $bus,
        LoggerInterface $logger,
    ): CreateUserMessageHandler {
        return new CreateUserMessageHandler($repo, $queryService, $bus, $logger);
    }

    private function stubRepoWithId(int $id): UserRepository
    {
        $repo = $this->createStub(UserRepository::class);
        $repo->method('save')->willReturnCallback(static function (User $user) use ($id): void {
            new ReflectionProperty($user, 'id')->setValue($user, $id);
        });

        return $repo;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testCreatesUserAndDispatchesGeolocateMessage(): void
    {
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects($this->once())
            ->method('dispatch')
            ->with(self::callback(
                static fn (GeolocateUserMessage $msg) => '8.8.8.8' === $msg->ipAddress && 1 === $msg->userId,
            ))
            ->willReturn(new Envelope(new stdClass()));

        ($this->buildHandler(
            $this->stubRepoWithId(1),
            $this->makeQueryService(),
            $bus,
            $this->createStub(LoggerInterface::class),
        ))(new CreateUserMessage(new CreateUserDto('John', 'Doe', ['+380971234567']), '8.8.8.8'));
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testInvalidatesCacheAfterSave(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())
            ->method('invalidateTags')
            ->with(['users_list']);

        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturn(new Envelope(new stdClass()));

        ($this->buildHandler(
            $this->stubRepoWithId(1),
            $this->makeQueryService($cache),
            $bus,
            $this->createStub(LoggerInterface::class),
        ))(new CreateUserMessage(new CreateUserDto('John', 'Doe', ['+380971234567']), '1.2.3.4'));
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testLogsErrorWhenDispatchFails(): void
    {
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willThrowException(new TransportException('Redis unavailable'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('error')
            ->with(self::stringContains('Redis unavailable'));

        ($this->buildHandler(
            $this->stubRepoWithId(2),
            $this->makeQueryService(),
            $bus,
            $logger,
        ))(new CreateUserMessage(new CreateUserDto('Jane', 'Doe', ['+380971234568']), '1.2.3.4'));
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testBuildsUserWithCorrectData(): void
    {
        $capturedUser = null;
        $repo = $this->createStub(UserRepository::class);
        $repo->method('save')->willReturnCallback(static function (User $user) use (&$capturedUser): void {
            $capturedUser = $user;
            new ReflectionProperty($user, 'id')->setValue($user, 5);
        });

        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturn(new Envelope(new stdClass()));

        ($this->buildHandler(
            $repo,
            $this->makeQueryService(),
            $bus,
            $this->createStub(LoggerInterface::class),
        ))(new CreateUserMessage(new CreateUserDto('Ivan', 'Petrenko', ['+380501234567']), '192.168.1.1'));

        self::assertSame('Ivan', $capturedUser->getFirstName());
        self::assertSame('Petrenko', $capturedUser->getLastName());
        self::assertSame('192.168.1.1', $capturedUser->getIpAddress());
        self::assertCount(1, $capturedUser->getPhoneNumbers());
    }
}
