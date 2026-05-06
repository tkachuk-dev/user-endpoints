<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\CreateUserDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final class UserController extends AbstractController
{
    #[Route('/user', name: 'app_user_list', methods: ['GET'])]
    public function getUserList(): JsonResponse
    {
        return $this->json([
            'message' => 'Welcome to your new controller!',
            'path' => 'src/Controller/UserController.php',
        ]);
    }

    #[Route('/user', name: 'app_user_create', methods: ['POST'])]
    public function createUser(
        #[MapRequestPayload] CreateUserDto $createUserDto,
    ): JsonResponse {
        return $this->json([]);
    }
}
