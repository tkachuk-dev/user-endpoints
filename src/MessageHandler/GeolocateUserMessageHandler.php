<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Contract\IpGeolocatorInterface;
use App\Message\GeolocateUserMessage;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class GeolocateUserMessageHandler
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $em,
        private IpGeolocatorInterface $geolocator,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(GeolocateUserMessage $message): void
    {
        $user = $this->userRepository->find($message->userId);
        if (!$user) {
            $this->logger->warning('User not found for geolocation', ['userId' => $message->userId]);

            return;
        }

        $country = $this->geolocator->getCountry($message->ipAddress);
        if (!$country) {
            $this->logger->warning('Could not determine country for IP', ['ip' => $message->ipAddress]);

            return;
        }

        $user->setCountry($country);
        $this->em->flush();
    }
}
