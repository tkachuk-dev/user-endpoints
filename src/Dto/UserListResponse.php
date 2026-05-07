<?php

declare(strict_types=1);

namespace App\Dto;

readonly class UserListResponse
{
    /**
     * @param list<UserDto> $data
     */
    public function __construct(
        public array $data,
        public PaginationMeta $meta,
    ) {
    }
}