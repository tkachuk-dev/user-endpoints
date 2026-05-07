<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateUserDto;
use App\Enum\UserSortField;
use App\Message\CreateUserMessage;
use App\Repository\UserRepository;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Messenger\Exception\ExceptionInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Users')]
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
    #[OA\Post(
        path: '/user',
        summary: 'Create a new user',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: new Model(type: CreateUserDto::class)),
        ),
        responses: [
            new OA\Response(response: 202, description: 'Accepted — user will be created asynchronously'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 503, description: 'Service unavailable'),
        ],
    )]
    public function create(
        #[MapRequestPayload] CreateUserDto $createUserDto,
        Request $request,
    ): JsonResponse {
        try {
            $this->messageBus->dispatch(new CreateUserMessage(
                $createUserDto,
                $request->getClientIp() ?? '',
            ));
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
