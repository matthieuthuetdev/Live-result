<?php

namespace App\Repository;

use App\Entity\FavoriteLeague;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<FavoriteLeague>
 */
class FavoriteLeagueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FavoriteLeague::class);
    }

    /**
     * @return list<FavoriteLeague>
     */
    public function findOrderedForUser(User $user): array
    {
        return $this->createQueryBuilder('favorite')
            ->andWhere('favorite.user = :user')
            ->setParameter('user', $user)
            ->orderBy('favorite.sport', 'ASC')
            ->addOrderBy('favorite.leagueName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<string>
     */
    public function findKeysForUser(User $user): array
    {
        $rows = $this->createQueryBuilder('favorite')
            ->select('favorite.leagueKey')
            ->andWhere('favorite.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): string => (string) array_values($row)[0], $rows);
    }

    public function findOneForUserByLeagueKey(User $user, string $leagueKey): ?FavoriteLeague
    {
        return $this->findOneBy([
            'user' => $user,
            'leagueKey' => $leagueKey,
        ]);
    }
}
