<?php

declare(strict_types=1);

namespace App\Dto;

readonly class PaginationMeta
{
    public function __construct(
        public int $total,
        public int $page,
        public int $limit,
        public int $pages,
    ) {
    }
}