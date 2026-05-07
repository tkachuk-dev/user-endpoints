<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Service\IpLocateGeolocatorService;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final class IpLocateGeolocatorServiceTest extends TestCase
{
    public function testReturnsCountryFromApiResponse(): void
    {
        $response = $this->createStub(ResponseInterface::class);
        $response->method('toArray')->willReturn(['country' => 'Ukraine', 'ip' => '8.8.8.8']);

        $httpClient = $this->createMock(HttpClientInterface::class);
        $httpClient->expects($this->once())
            ->method('request')
            ->with('GET', 'https://www.iplocate.io/api/lookup/8.8.8.8')
            ->willReturn($response);

        $service = new IpLocateGeolocatorService($httpClient);

        $this->assertSame('Ukraine', $service->getCountry('8.8.8.8'));
    }

    public function testReturnsNullWhenCountryMissingInResponse(): void
    {
        $response = $this->createStub(ResponseInterface::class);
        $response->method('toArray')->willReturn(['ip' => '8.8.8.8']);

        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willReturn($response);

        $service = new IpLocateGeolocatorService($httpClient);

        $this->assertNull($service->getCountry('8.8.8.8'));
    }

    public function testReturnsNullOnHttpException(): void
    {
        $httpClient = $this->createStub(HttpClientInterface::class);
        $httpClient->method('request')->willThrowException(new RuntimeException('Connection refused'));

        $service = new IpLocateGeolocatorService($httpClient);

        $this->assertNull($service->getCountry('8.8.8.8'));
    }
}
