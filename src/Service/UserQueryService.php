<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\PaginationMeta;
use App\Dto\UserDto;
use App\Dto\UserListResponse;
use App\Entity\User;
use App\Enum\UserSortField;
use App\Repository\UserRepository;
use DateTimeInterface;
use Psr\Cache\InvalidArgumentException;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

final readonly class UserQueryService
{
    private const int CACHE_TTL = 60;

    public function __construct(
        private UserRepository $userRepository,
        private CacheInterface $cache,
    ) {
    }

    /**
     * @throws InvalidArgumentException
     */
    public function getUsers(UserSortField $sortBy, string $direction, int $page, int $limit): UserListResponse
    {
        $key = \sprintf('users_%s_%s_%d_%d', $sortBy->value, $direction, $page, $limit);

        return $this->cache->get($key, function (ItemInterface $item) use ($sortBy, $direction, $page, $limit): UserListResponse {
            $item->expiresAfter(self::CACHE_TTL);

            return $this->fetchUsers($sortBy, $direction, $page, $limit);
        });
    }

    private function fetchUsers(UserSortField $sortBy, string $direction, int $page, int $limit): UserListResponse
    {
        $offset = ($page - 1) * $limit;
        $users = $this->userRepository->findAllSorted($sortBy->value, $direction, $limit, $offset);
        $total = $this->userRepository->countAll();

        return new UserListResponse(
            data: array_map($this->toDto(...), $users),
            meta: new PaginationMeta(
                total: $total,
                page: $page,
                limit: $limit,
                pages: max(1, (int) ceil($total / $limit)),
            ),
        );
    }

    private function toDto(User $user): UserDto
    {
        return new UserDto(
            id: $user->getId() ?? 0,
            firstName: $user->getFirstName() ?? '',
            lastName: $user->getLastName() ?? '',
            ipAddress: $user->getIpAddress() ?? '',
            country: $user->getCountry(),
            phoneNumbers: $user->getPhoneNumbers()->map(static fn ($p) => $p->getPhone())->toArray(),
            createdAt: $user->getCreatedAt()?->format(DateTimeInterface::ATOM),
        );
    }
}
