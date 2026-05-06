<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateUserDto;
use App\Message\CreateUserMessage;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    public function __construct(
        private readonly MessageBusInterface $messageBus,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/user', name: 'app_user_list', methods: ['GET'])]
    public function getUserList(): JsonResponse
    {
        return $this->json([]);
    }

    #[Route('/user', name: 'app_user_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload] CreateUserDto $createUserDto,
        Request $request,
    ): JsonResponse {
        try {
            $this->messageBus->dispatch(new CreateUserMessage($createUserDto, $request->getClientIp()));
        } catch (ExceptionInterface $e) {
            $this->logger->error('Message dispatch failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return $this->json(
                ['message' => 'Service temporarily unavailable. Please try again later.'],
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        return $this->json(['message' => 'Accepted'], Response::HTTP_ACCEPTED);
    }
}
