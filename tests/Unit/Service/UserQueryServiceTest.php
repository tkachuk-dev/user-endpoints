<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Dto\PaginationMeta;
use App\Dto\UserListResponse;
use App\Entity\PhoneNumber;
use App\Entity\User;
use App\Enum\UserSortField;
use App\Repository\UserRepository;
use App\Service\UserQueryService;
use PHPUnit\Framework\TestCase;
use Psr\Cache\InvalidArgumentException;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

final class UserQueryServiceTest extends TestCase
{
    private function makeUser(string $first, string $last, string $ip): User
    {
        $user = new User();
        $user->setFirstName($first)->setLastName($last)->setIpAddress($ip);

        return $user;
    }

    private function buildPassthroughCache(): TagAwareCacheInterface
    {
        $item = $this->createStub(ItemInterface::class);
        $cache = $this->createStub(TagAwareCacheInterface::class);
        $cache->method('get')->willReturnCallback(
            static fn (string $key, callable $callback) => $callback($item),
        );

        return $cache;
    }

    private function buildService(?TagAwareCacheInterface $cache = null): UserQueryService
    {
        return new UserQueryService(
            $this->createStub(UserRepository::class),
            $cache ?? $this->buildPassthroughCache(),
        );
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testReturnsUserListResponse(): void
    {
        $user = $this->makeUser('Ivan', 'Franko', '1.2.3.4');
        $user->setCountry('Ukraine');

        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([$user]);
        $repo->method('countAll')->willReturn(1);

        $result = new UserQueryService($repo, $this->buildPassthroughCache())
            ->getUsers(UserSortField::FirstName, 'asc', 1, 20);

        self::assertInstanceOf(UserListResponse::class, $result);
        self::assertCount(1, $result->data);
        self::assertSame('Ivan', $result->data[0]->firstName);
        self::assertSame('Ukraine', $result->data[0]->country);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testNullCountryIsMappedToNull(): void
    {
        $user = $this->makeUser('Test', 'User', '0.0.0.0');

        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([$user]);
        $repo->method('countAll')->willReturn(1);

        $result = new UserQueryService($repo, $this->buildPassthroughCache())
            ->getUsers(UserSortField::Id, 'asc', 1, 20);

        self::assertNull($result->data[0]->country);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testNullCreatedAtIsMappedToNull(): void
    {
        $user = $this->makeUser('Test', 'User', '0.0.0.0');

        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([$user]);
        $repo->method('countAll')->willReturn(1);

        $result = new UserQueryService($repo, $this->buildPassthroughCache())
            ->getUsers(UserSortField::Id, 'asc', 1, 20);

        self::assertNull($result->data[0]->createdAt);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testMetaIsPopulatedCorrectly(): void
    {
        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([]);
        $repo->method('countAll')->willReturn(55);

        $result = new UserQueryService($repo, $this->buildPassthroughCache())
            ->getUsers(UserSortField::Id, 'asc', 3, 20);

        self::assertSame(55, $result->meta->total);
        self::assertSame(3, $result->meta->page);
        self::assertSame(20, $result->meta->limit);
        self::assertSame(3, $result->meta->pages);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testPagesIsAtLeastOneWhenTotalIsZero(): void
    {
        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([]);
        $repo->method('countAll')->willReturn(0);

        $result = new UserQueryService($repo, $this->buildPassthroughCache())
            ->getUsers(UserSortField::Id, 'asc', 1, 20);

        self::assertSame(1, $result->meta->pages);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testCacheKeyContainsSortAndPaginationParams(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())
            ->method('get')
            ->with('users_id_asc_1_20')
            ->willReturn(new UserListResponse([], new PaginationMeta(0, 1, 20, 1)));

        new UserQueryService($this->createStub(UserRepository::class), $cache)
            ->getUsers(UserSortField::Id, 'asc', 1, 20);
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testInvalidateDelegatesTagInvalidation(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())
            ->method('invalidateTags')
            ->with(['users_list']);

        $this->buildService($cache)->invalidate();
    }

    /**
     * @throws InvalidArgumentException
     */
    public function testPhoneNumbersAreMappedToDto(): void
    {
        $user = $this->makeUser('Test', 'User', '0.0.0.0');
        $phone = new PhoneNumber();
        $phone->setPhone('+380971234567')->setUser($user);
        $user->addPhoneNumber($phone);

        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([$user]);
        $repo->method('countAll')->willReturn(1);

        $result = new UserQueryService($repo, $this->buildPassthroughCache())
            ->getUsers(UserSortField::Id, 'asc', 1, 20);

        self::assertSame(['+380971234567'], $result->data[0]->phoneNumbers);
    }
}
