<?php

declare(strict_types=1);

namespace App\Tests\Unit\MessageHandler;

use App\Contract\IpGeolocatorInterface;
use App\Entity\User;
use App\Message\GeolocateUserMessage;
use App\MessageHandler\GeolocateUserMessageHandler;
use App\Repository\UserRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class GeolocateUserMessageHandlerTest extends TestCase
{
    private function buildHandler(
        UserRepository $repo,
        IpGeolocatorInterface $geolocator,
        LoggerInterface $logger,
    ): GeolocateUserMessageHandler {
        return new GeolocateUserMessageHandler($repo, $geolocator, $logger);
    }

    private function makeUser(): User
    {
        $user = new User();
        $user->setFirstName('Test')->setLastName('User')->setIpAddress('0.0.0.0');

        return $user;
    }

    public function testSetsCountryAndSavesUser(): void
    {
        $user = $this->makeUser();

        $repo = $this->createMock(UserRepository::class);
        $repo->method('find')->willReturn($user);
        $repo->expects($this->once())->method('save')->with($user);

        $geolocator = $this->createStub(IpGeolocatorInterface::class);
        $geolocator->method('getCountry')->willReturn('United States');

        ($this->buildHandler($repo, $geolocator, $this->createStub(LoggerInterface::class)))(
            new GeolocateUserMessage('8.8.8.8', 42),
        );

        $this->assertSame('United States', $user->getCountry());
    }

    public function testLogsWarningWhenUserNotFound(): void
    {
        $repo = $this->createMock(UserRepository::class);
        $repo->method('find')->willReturn(null);
        $repo->expects($this->never())->method('save');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with('User not found for geolocation', ['userId' => 99]);

        ($this->buildHandler($repo, $this->createStub(IpGeolocatorInterface::class), $logger))(
            new GeolocateUserMessage('1.2.3.4', 99),
        );
    }

    public function testLogsWarningWhenCountryNotResolved(): void
    {
        $user = $this->makeUser();

        $repo = $this->createMock(UserRepository::class);
        $repo->method('find')->willReturn($user);
        $repo->expects($this->never())->method('save');

        $geolocator = $this->createStub(IpGeolocatorInterface::class);
        $geolocator->method('getCountry')->willReturn(null);

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with('Could not determine country for IP', ['ip' => '0.0.0.0']);

        ($this->buildHandler($repo, $geolocator, $logger))(
            new GeolocateUserMessage('0.0.0.0', 1),
        );

        $this->assertNull($user->getCountry());
    }
}
