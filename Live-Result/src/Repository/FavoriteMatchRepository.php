<?php

namespace App\Repository;

use App\Entity\FavoriteMatch;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FavoriteMatch>
 */
class FavoriteMatchRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FavoriteMatch::class);
    }

    /**
     * @return list<FavoriteMatch>
     */
    public function findOrderedForUser(User $user): array
    {
        return $this->createQueryBuilder('favorite')
            ->andWhere('favorite.user = :user')
            ->setParameter('user', $user)
            ->orderBy('favorite.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<string>
     */
    public function findKeysForUser(User $user): array
    {
        $rows = $this->createQueryBuilder('favorite')
            ->select('favorite.matchKey')
            ->andWhere('favorite.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): string => (string) array_values($row)[0], $rows);
    }

    public function findOneForUserByMatchKey(User $user, string $matchKey): ?FavoriteMatch
    {
        return $this->findOneBy([
            'user' => $user,
            'matchKey' => $matchKey,
        ]);
    }
}
