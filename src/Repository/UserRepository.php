<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /** @return list<User> */
    public function findAllSorted(string $sortBy, string $direction, int $limit, int $offset): array
    {
        $query = $this->createQueryBuilder('u')
            ->leftJoin('u.phoneNumbers', 'p')
            ->addSelect('p')
            ->orderBy('u.' . $sortBy, strtoupper($direction))
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery();

        return iterator_to_array(new Paginator($query, fetchJoinCollection: true));
    }

    public function save(User $user): void
    {
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
