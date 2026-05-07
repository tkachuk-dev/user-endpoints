<?php

declare(strict_types=1);

namespace App\Contract;

interface IpGeolocatorInterface
{
    public function getCountry(string $ipAddress): ?string;
}