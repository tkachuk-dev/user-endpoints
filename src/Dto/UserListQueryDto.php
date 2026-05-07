<?php

declare(strict_types=1);

namespace App\Dto;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

readonly class UserListQueryDto
{
    public function __construct(
        #[Assert\Choice(choices: ['id', 'firstName', 'lastName', 'country', 'createdAt'])]
        public string $sortBy = 'id',
        #[Assert\Choice(choices: ['asc', 'desc'])]
        public string $direction = 'asc',
        #[OA\Property(type: 'integer', default: 1, minimum: 1)]
        #[Assert\Positive]
        public int $page = 1,
        #[OA\Property(type: 'integer', default: 20, maximum: 100, minimum: 1)]
        #[Assert\Range(min: 1, max: 100)]
        public int $limit = 20,
    ) {
    }
}
