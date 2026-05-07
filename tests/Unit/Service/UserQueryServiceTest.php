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

    public function testReturnsUserListResponse(): void
    {
        $user = $this->makeUser('Ivan', 'Franko', '1.2.3.4');
        $user->setCountry('Ukraine');

        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([$user]);
        $repo->method('countAll')->willReturn(1);

        $result = (new UserQueryService($repo, $this->buildPassthroughCache()))
            ->getUsers(UserSortField::FirstName, 'asc', 1, 20);

        $this->assertInstanceOf(UserListResponse::class, $result);
        $this->assertCount(1, $result->data);
        $this->assertSame('Ivan', $result->data[0]->firstName);
        $this->assertSame('Ukraine', $result->data[0]->country);
    }

    public function testMetaIsPopulatedCorrectly(): void
    {
        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([]);
        $repo->method('countAll')->willReturn(55);

        $result = (new UserQueryService($repo, $this->buildPassthroughCache()))
            ->getUsers(UserSortField::Id, 'asc', 3, 20);

        $this->assertSame(55, $result->meta->total);
        $this->assertSame(3, $result->meta->page);
        $this->assertSame(20, $result->meta->limit);
        $this->assertSame(3, $result->meta->pages);
    }

    public function testCacheKeyContainsSortAndPaginationParams(): void
    {
        $repo = $this->createStub(UserRepository::class);

        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())
            ->method('get')
            ->with('users_id_asc_1_20')
            ->willReturn(new UserListResponse([], new PaginationMeta(0, 1, 20, 1)));

        (new UserQueryService($repo, $cache))
            ->getUsers(UserSortField::Id, 'asc', 1, 20);
    }

    public function testInvalidateDelegatesTagInvalidation(): void
    {
        $cache = $this->createMock(TagAwareCacheInterface::class);
        $cache->expects($this->once())
            ->method('invalidateTags')
            ->with(['users_list']);

        (new UserQueryService($this->createStub(UserRepository::class), $cache))
            ->invalidate();
    }

    public function testPhoneNumbersAreMappedToDto(): void
    {
        $user = $this->makeUser('Test', 'User', '0.0.0.0');
        $phone = new PhoneNumber();
        $phone->setPhone('+380971234567')->setUser($user);
        $user->addPhoneNumber($phone);

        $repo = $this->createStub(UserRepository::class);
        $repo->method('findAllSorted')->willReturn([$user]);
        $repo->method('countAll')->willReturn(1);

        $result = (new UserQueryService($repo, $this->buildPassthroughCache()))
            ->getUsers(UserSortField::Id, 'asc', 1, 20);

        $this->assertSame(['+380971234567'], $result->data[0]->phoneNumbers);
    }
}
