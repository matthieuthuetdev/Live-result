<?php

namespace App\Service;

use App\Entity\FavoriteLeague;
use App\Entity\User;
use App\Repository\FavoriteLeagueRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class LeagueFavoritesManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FavoriteLeagueRepository $favoriteLeagueRepository,
        private readonly GuestFavoritesManager $guestFavoritesManager,
    ) {
    }

    /**
     * @return list<string>
     */
    public function getFavoriteKeys(?User $user, Request $request): array
    {
        if ($user instanceof User) {
            return $this->favoriteLeagueRepository->findKeysForUser($user);
        }

        return $this->guestFavoritesManager->getFavoriteKeys($request);
    }

    /**
     * @return list<array{sport:string,leagueId:int,leagueName:string,leagueCountry:?string,season:?string,leagueKey:string}>
     */
    public function getFavoritesForDisplay(?User $user, Request $request): array
    {
        if ($user instanceof User) {
            return array_map(
                static fn (FavoriteLeague $favorite): array => [
                    'sport' => $favorite->getSport(),
                    'leagueId' => $favorite->getLeagueId(),
                    'leagueName' => $favorite->getLeagueName(),
                    'leagueCountry' => $favorite->getLeagueCountry(),
                    'season' => $favorite->getSeason(),
                    'leagueKey' => $favorite->getLeagueKey(),
                ],
                $this->favoriteLeagueRepository->findOrderedForUser($user),
            );
        }

        return $this->guestFavoritesManager->getFavorites($request);
    }

    /**
     * @param array{sport:string,leagueId:int,leagueName:string,leagueCountry:?string,season:?string} $favoriteLeague
     *
     * @return array{isFavorite:bool,response:Response}
     */
    public function toggle(?User $user, Request $request, array $favoriteLeague): array
    {
        $response = new Response();
        $leagueKey = FavoriteLeague::buildLeagueKey($favoriteLeague['sport'], $favoriteLeague['leagueId'], $favoriteLeague['season']);

        if ($user instanceof User) {
            $favorite = $this->favoriteLeagueRepository->findOneForUserByLeagueKey($user, $leagueKey);

            if ($favorite instanceof FavoriteLeague) {
                $this->entityManager->remove($favorite);
                $isFavorite = false;
            } else {
                $favorite = (new FavoriteLeague())
                    ->setUser($user)
                    ->setSport($favoriteLeague['sport'])
                    ->setLeagueId($favoriteLeague['leagueId'])
                    ->setLeagueKey($leagueKey)
                    ->setLeagueName($favoriteLeague['leagueName'])
                    ->setLeagueCountry($favoriteLeague['leagueCountry'])
                    ->setSeason($favoriteLeague['season']);

                $this->entityManager->persist($favorite);
                $isFavorite = true;
            }

            $this->entityManager->flush();

            return [
                'isFavorite' => $isFavorite,
                'response' => $response,
            ];
        }

        $result = $this->guestFavoritesManager->toggle($request, $favoriteLeague);
        $this->guestFavoritesManager->applyFavoritesCookies($response, $result['favorites']);

        return [
            'isFavorite' => $result['isFavorite'],
            'response' => $response,
        ];
    }

    /**
     * @param list<array<string, mixed>> $matches
     * @param list<string> $favoriteKeys
     *
     * @return list<array<string, mixed>>
     */
    public function filterMatchesByFavorites(array $matches, array $favoriteKeys): array
    {
        if ([] === $favoriteKeys) {
            return [];
        }

        $favoriteMap = array_fill_keys($favoriteKeys, true);

        return array_values(array_filter($matches, function (array $match) use ($favoriteMap): bool {
            $leagueKey = $this->createPayloadFromMatch($match)['leagueKey'];

            return isset($favoriteMap[$leagueKey]);
        }));
    }

    /**
     * @param array<string, mixed> $match
     *
     * @return array{sport:string,leagueId:int,leagueName:string,leagueCountry:?string,season:?string,leagueKey:string}
     */
    public function createPayloadFromMatch(array $match): array
    {
        $sport = strtolower(trim((string) ($match['sport'] ?? '')));
        $league = is_array($match['league'] ?? null) ? $match['league'] : [];
        $leagueId = (int) ($league['id'] ?? 0);
        $season = isset($league['season']) && '' !== trim((string) $league['season']) ? (string) $league['season'] : null;

        return $this->createPayload(
            $sport,
            $leagueId,
            (string) ($league['name'] ?? 'Ligue'),
            isset($league['country']) ? (string) $league['country'] : null,
            $season,
        );
    }

    /**
     * @return array{sport:string,leagueId:int,leagueName:string,leagueCountry:?string,season:?string,leagueKey:string}
     */
    public function createPayload(string $sport, int $leagueId, string $leagueName, ?string $leagueCountry = null, ?string $season = null): array
    {
        $normalizedSeason = null !== $season && '' !== trim($season) ? trim($season) : null;

        return [
            'sport' => strtolower(trim($sport)),
            'leagueId' => $leagueId,
            'leagueName' => trim($leagueName),
            'leagueCountry' => null !== $leagueCountry && '' !== trim($leagueCountry) ? trim($leagueCountry) : null,
            'season' => $normalizedSeason,
            'leagueKey' => FavoriteLeague::buildLeagueKey($sport, $leagueId, $normalizedSeason),
        ];
    }
}
