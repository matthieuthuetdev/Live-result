<?php

namespace App\Service;

use App\Entity\FavoriteMatch;
use App\Entity\User;
use App\Repository\FavoriteMatchRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class MatchFavoritesManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FavoriteMatchRepository $favoriteMatchRepository,
        private readonly GuestFavoritesManager $guestFavoritesManager,
    ) {
    }

    /**
     * @return list<string>
     */
    public function getFavoriteKeys(?User $user, Request $request): array
    {
        if ($user instanceof User) {
            return $this->favoriteMatchRepository->findKeysForUser($user);
        }

        return $this->guestFavoritesManager->getFavoriteMatchKeys($request);
    }

    /**
     * @return list<array{sport:string,matchId:int,homeTeamName:string,awayTeamName:string,leagueName:?string,leagueCountry:?string,matchDate:?string,matchKey:string}>
     */
    public function getFavoritesForDisplay(?User $user, Request $request): array
    {
        if ($user instanceof User) {
            return array_map(
                static fn (FavoriteMatch $favorite): array => [
                    'sport' => $favorite->getSport(),
                    'matchId' => $favorite->getMatchId(),
                    'homeTeamName' => $favorite->getHomeTeamName(),
                    'awayTeamName' => $favorite->getAwayTeamName(),
                    'leagueName' => $favorite->getLeagueName(),
                    'leagueCountry' => $favorite->getLeagueCountry(),
                    'matchDate' => $favorite->getMatchDate(),
                    'matchKey' => $favorite->getMatchKey(),
                ],
                $this->favoriteMatchRepository->findOrderedForUser($user),
            );
        }

        return $this->guestFavoritesManager->getFavoriteMatches($request);
    }

    /**
     * @param array{sport:string,matchId:int,homeTeamName:string,awayTeamName:string,leagueName:?string,leagueCountry:?string,matchDate:?string,matchKey:string} $favoriteMatch
     *
     * @return array{isFavorite:bool,response:Response}
     */
    public function toggle(?User $user, Request $request, array $favoriteMatch): array
    {
        $response = new Response();
        $matchKey = FavoriteMatch::buildMatchKey($favoriteMatch['sport'], $favoriteMatch['matchId']);

        if ($user instanceof User) {
            $favorite = $this->favoriteMatchRepository->findOneForUserByMatchKey($user, $matchKey);

            if ($favorite instanceof FavoriteMatch) {
                $this->entityManager->remove($favorite);
                $isFavorite = false;
            } else {
                $favorite = (new FavoriteMatch())
                    ->setUser($user)
                    ->setSport($favoriteMatch['sport'])
                    ->setMatchId($favoriteMatch['matchId'])
                    ->setMatchKey($matchKey)
                    ->setHomeTeamName($favoriteMatch['homeTeamName'])
                    ->setAwayTeamName($favoriteMatch['awayTeamName'])
                    ->setLeagueName($favoriteMatch['leagueName'])
                    ->setLeagueCountry($favoriteMatch['leagueCountry'])
                    ->setMatchDate($favoriteMatch['matchDate']);

                $this->entityManager->persist($favorite);
                $isFavorite = true;
            }

            $this->entityManager->flush();

            return [
                'isFavorite' => $isFavorite,
                'response' => $response,
            ];
        }

        $result = $this->guestFavoritesManager->toggleMatch($request, $favoriteMatch);
        $this->guestFavoritesManager->applyFavoriteMatchCookies($response, $result['favorites']);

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
            $matchKey = $this->createPayloadFromMatch($match)['matchKey'];

            return isset($favoriteMap[$matchKey]);
        }));
    }

    /**
     * @param array<string, mixed> $match
     *
     * @return array{sport:string,matchId:int,homeTeamName:string,awayTeamName:string,leagueName:?string,leagueCountry:?string,matchDate:?string,matchKey:string}
     */
    public function createPayloadFromMatch(array $match): array
    {
        $sport = strtolower(trim((string) ($match['sport'] ?? '')));
        $matchId = (int) ($match['id'] ?? 0);
        $homeTeam = is_array($match['homeTeam'] ?? null) ? $match['homeTeam'] : [];
        $awayTeam = is_array($match['awayTeam'] ?? null) ? $match['awayTeam'] : [];
        $league = is_array($match['league'] ?? null) ? $match['league'] : [];

        return $this->createPayload(
            $sport,
            $matchId,
            (string) ($homeTeam['name'] ?? 'Equipe 1'),
            (string) ($awayTeam['name'] ?? 'Equipe 2'),
            isset($league['name']) ? (string) $league['name'] : null,
            isset($league['country']) ? (string) $league['country'] : null,
            isset($match['date']) ? (string) $match['date'] : null,
        );
    }

    /**
     * @return array{sport:string,matchId:int,homeTeamName:string,awayTeamName:string,leagueName:?string,leagueCountry:?string,matchDate:?string,matchKey:string}
     */
    public function createPayload(string $sport, int $matchId, string $homeTeamName, string $awayTeamName, ?string $leagueName = null, ?string $leagueCountry = null, ?string $matchDate = null): array
    {
        return [
            'sport' => strtolower(trim($sport)),
            'matchId' => $matchId,
            'homeTeamName' => trim($homeTeamName),
            'awayTeamName' => trim($awayTeamName),
            'leagueName' => null !== $leagueName && '' !== trim($leagueName) ? trim($leagueName) : null,
            'leagueCountry' => null !== $leagueCountry && '' !== trim($leagueCountry) ? trim($leagueCountry) : null,
            'matchDate' => null !== $matchDate && '' !== trim($matchDate) ? trim($matchDate) : null,
            'matchKey' => FavoriteMatch::buildMatchKey($sport, $matchId),
        ];
    }
}
