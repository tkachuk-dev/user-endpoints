<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Dto\CreateUserDto;
use App\Entity\PhoneNumber;
use App\Entity\User;
use App\Message\CreateUserMessage;
use App\Message\GeolocateUserMessage;
use App\Repository\UserRepository;
use App\Service\UserQueryService;
use Psr\Cache\InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler]
final readonly class CreateUserMessageHandler
{
    public function __construct(
        private UserRepository $userRepository,
        private UserQueryService $userQueryService,
        private MessageBusInterface $messageBus,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    public function __invoke(CreateUserMessage $message): void
    {
        $user = $this->buildUser($message->createUserDto, $message->ipAddress);
        $this->userRepository->save($user);
        $this->userQueryService->invalidate();

        try {
            $this->messageBus->dispatch(new GeolocateUserMessage(
                $message->ipAddress,
                $user->getId(),
            ));
        } catch (ExceptionInterface $e) {
            $this->logger->error($e->getMessage());
        }
    }

    private function buildUser(CreateUserDto $dto, string $ipAddress): User
    {
        $user = new User();
        $user->setFirstName($dto->firstName);
        $user->setLastName($dto->lastName);
        $user->setIpAddress($ipAddress);

        foreach ($dto->phoneNumbers as $phone) {
            $user->addPhoneNumber(new PhoneNumber()->setPhone($phone));
        }

        return $user;
    }
}
