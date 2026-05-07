<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateUserDto;
use App\Dto\UserListQueryDto;
use App\Enum\UserSortField;
use App\Message\CreateUserMessage;
use App\Service\UserQueryService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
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
        private readonly UserQueryService $userQueryService,
    ) {
    }

    #[Route('/user', name: 'app_user_list', methods: ['GET'])]
    #[OA\Get(
        path: '/user',
        summary: 'Get list of users',
        parameters: [
            new OA\Parameter(
                name: 'sortBy',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'string',
                    default: 'id',
                    enum: ['id', 'firstName', 'lastName', 'country', 'createdAt'],
                ),
            ),
            new OA\Parameter(
                name: 'direction',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'string', default: 'asc', enum: ['asc', 'desc']),
            ),
            new OA\Parameter(
                name: 'page',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 1, minimum: 1),
            ),
            new OA\Parameter(
                name: 'limit',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'integer', default: 20, maximum: 100, minimum: 1),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Paginated list of users',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(type: 'object')),
                        new OA\Property(
                            property: 'meta',
                            properties: [
                                new OA\Property(property: 'total', type: 'integer'),
                                new OA\Property(property: 'page', type: 'integer'),
                                new OA\Property(property: 'limit', type: 'integer'),
                                new OA\Property(property: 'pages', type: 'integer'),
                            ],
                            type: 'object',
                        ),
                    ],
                    type: 'object',
                ),
            ),
            new OA\Response(response: 422, description: 'Validation error'),
        ],
    )]
    public function getUserList(
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)] UserListQueryDto $query = new UserListQueryDto(),
    ): JsonResponse {
        return $this->json(
            $this->userQueryService->getUsers(
                UserSortField::from($query->sortBy),
                $query->direction,
                $query->page,
                $query->limit,
            ),
        );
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
