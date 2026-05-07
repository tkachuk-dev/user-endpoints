<?php

declare(strict_types=1);

namespace App\Tests\Unit\Enum;

use App\Enum\UserSortField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UserSortFieldTest extends TestCase
{
    #[DataProvider('validValues')]
    public function testReturnsMatchingCaseForValidValue(string $value, UserSortField $expected): void
    {
        self::assertSame($expected, UserSortField::tryFromOrDefault($value));
    }

    /** @return array<string, array{string, UserSortField}> */
    public static function validValues(): array
    {
        return [
            'id'        => ['id', UserSortField::Id],
            'firstName' => ['firstName', UserSortField::FirstName],
            'lastName'  => ['lastName', UserSortField::LastName],
            'country'   => ['country', UserSortField::Country],
            'createdAt' => ['createdAt', UserSortField::CreatedAt],
        ];
    }

    #[DataProvider('invalidValues')]
    public function testFallsBackToIdForInvalidValue(string $value): void
    {
        self::assertSame(UserSortField::Id, UserSortField::tryFromOrDefault($value));
    }

    /** @return array<string, array{string}> */
    public static function invalidValues(): array
    {
        return [
            'unknown field' => ['__evil__'],
            'empty string'  => [''],
            'uppercase'     => ['ID'],
            'mixed case'    => ['FirstName'],
            'sql injection' => ["'; DROP TABLE user; --"],
        ];
    }
}