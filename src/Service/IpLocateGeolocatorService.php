<?php

declare(strict_types=1);

namespace App\Service;

use App\Contract\IpGeolocatorInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

final readonly class IpLocateGeolocatorService implements IpGeolocatorInterface
{
    private const string API_URL = 'https://www.iplocate.io/api/lookup/%s';

    public function __construct(private HttpClientInterface $httpClient)
    {
    }

    public function getCountry(string $ipAddress): ?string
    {
        try {
            $response = $this->httpClient->request('GET', \sprintf(self::API_URL, $ipAddress));
            $data = $response->toArray();

            return $data['country'] ?? null;
        } catch (Throwable) {
            return null;
        }
    }
}
