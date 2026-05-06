<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Dto\CreateUserDto;
use App\Entity\PhoneNumber;
use App\Entity\User;
use App\Message\CreateUserMessage;
use App\Message\GeolocateUserMessage;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final readonly class CreateUserMessageHandler
{
    public function __construct(
        private EntityManagerInterface $em,
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(CreateUserMessage $message): void
    {
        $user = $this->createUser($message->createUserDto, $message->ipAddress);
        try {
            $this->messageBus->dispatch(new GeolocateUserMessage(
                $message->ipAddress,
                $user->getId(),
            ));
        } catch (ExceptionInterface $e) {
            $this->logger->error($e->getMessage());
        }
    }

    private function createUser(CreateUserDto $createUserDto, string $ipAddress): User
    {
        $user = new User();
        $user->setFirstName($createUserDto->firstName);
        $user->setLastName($createUserDto->lastName);
        $user->setIpAddress($ipAddress);

        foreach ($createUserDto->phoneNumbers as $phone) {
            $user->addPhoneNumber(
                new PhoneNumber()->setPhone($phone),
            );
        }

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }
}
