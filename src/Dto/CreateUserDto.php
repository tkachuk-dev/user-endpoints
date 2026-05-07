<?php

declare(strict_types=1);

namespace App\Dto;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

readonly class CreateUserDto
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 255)]
        public string $firstName,
        #[Assert\NotBlank]
        #[Assert\Length(min: 1, max: 255)]
        public string $lastName,
        #[OA\Property(type: 'array', items: new OA\Items(type: 'string', example: '+380971234567'))]
        #[Assert\NotBlank]
        #[Assert\Count(min: 1, max: 10)]
        #[Assert\Unique]
        #[Assert\All([
            new Assert\NotBlank(),
            new Assert\Regex(
                pattern: '/^\+[1-9]\d{7,14}$/',
                message: 'Phone must be in E.164 format, e.g. +380971234567',
            ),
        ])]
        public array $phoneNumbers,
    ) {
    }
}
