<?php

declare(strict_types=1);

namespace App\Enum;

enum UserSortField: string
{
    case Id = 'id';
    case FirstName = 'firstName';
    case LastName = 'lastName';
    case Country = 'country';
    case CreatedAt = 'createdAt';

    public static function tryFromOrDefault(string $value): self
    {
        return self::tryFrom($value) ?? self::Id;
    }
}
