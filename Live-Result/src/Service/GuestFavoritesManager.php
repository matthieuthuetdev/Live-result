<?php

namespace App\Service;

use App\Entity\FavoriteLeague;
use App\Entity\FavoriteMatch;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class GuestFavoritesManager
{
    public const FAVORITES_COOKIE = 'live_result_guest_favorite_leagues';
    public const MATCHES_COOKIE = 'live_result_guest_favorite_matches';
    public const MODE_COOKIE = 'live_result_guest_mode';

    /**
     * @return list<array{sport:string,leagueId:int,leagueName:string,leagueCountry:?string,season:?string,leagueKey:string}>
     */
    public function getFavorites(Request $request): array
    {
        $rawCookie = $request->cookies->get(self::FAVORITES_COOKIE);

        if (!is_string($rawCookie) || '' === $rawCookie) {
            return [];
        }

        try {
            $favorites = json_decode($rawCookie, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        if (!is_array($favorites)) {
            return [];
        }

        $normalized = [];

        foreach ($favorites as $favorite) {
            if (!is_array($favorite)) {
                continue;
            }

            $sport = strtolower(trim((string) ($favorite['sport'] ?? '')));
            $leagueId = (int) ($favorite['leagueId'] ?? 0);
            $leagueName = trim((string) ($favorite['leagueName'] ?? ''));
            $season = isset($favorite['season']) ? trim((string) $favorite['season']) : null;
            $country = isset($favorite['leagueCountry']) ? trim((string) $favorite['leagueCountry']) : null;

            if ('' === $sport || 0 >= $leagueId || '' === $leagueName) {
                continue;
            }

            $normalized[] = [
                'sport' => $sport,
                'leagueId' => $leagueId,
                'leagueName' => $leagueName,
                'leagueCountry' => '' !== (string) $country ? $country : null,
                'season' => '' !== (string) $season ? $season : null,
                'leagueKey' => FavoriteLeague::buildLeagueKey($sport, $leagueId, $season),
            ];
        }

        return array_values($normalized);
    }

    public function isGuestMode(Request $request): bool
    {
        return '1' === $request->cookies->get(self::MODE_COOKIE);
    }

    /**
     * @return list<string>
     */
    public function getFavoriteKeys(Request $request): array
    {
        return array_map(
            static fn (array $favorite): string => $favorite['leagueKey'],
            $this->getFavorites($request),
        );
    }

    /**
     * @return list<array{sport:string,matchId:int,homeTeamName:string,awayTeamName:string,leagueName:?string,leagueCountry:?string,matchDate:?string,matchKey:string}>
     */
    public function getFavoriteMatches(Request $request): array
    {
        $rawCookie = $request->cookies->get(self::MATCHES_COOKIE);

        if (!is_string($rawCookie) || '' === $rawCookie) {
            return [];
        }

        try {
            $favorites = json_decode($rawCookie, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        if (!is_array($favorites)) {
            return [];
        }

        $normalized = [];

        foreach ($favorites as $favorite) {
            if (!is_array($favorite)) {
                continue;
            }

            $sport = strtolower(trim((string) ($favorite['sport'] ?? '')));
            $matchId = (int) ($favorite['matchId'] ?? 0);
            $homeTeamName = trim((string) ($favorite['homeTeamName'] ?? ''));
            $awayTeamName = trim((string) ($favorite['awayTeamName'] ?? ''));
            $leagueName = isset($favorite['leagueName']) ? trim((string) $favorite['leagueName']) : null;
            $leagueCountry = isset($favorite['leagueCountry']) ? trim((string) $favorite['leagueCountry']) : null;
            $matchDate = isset($favorite['matchDate']) ? trim((string) $favorite['matchDate']) : null;

            if ('' === $sport || 0 >= $matchId || '' === $homeTeamName || '' === $awayTeamName) {
                continue;
            }

            $normalized[] = [
                'sport' => $sport,
                'matchId' => $matchId,
                'homeTeamName' => $homeTeamName,
                'awayTeamName' => $awayTeamName,
                'leagueName' => '' !== (string) $leagueName ? $leagueName : null,
                'leagueCountry' => '' !== (string) $leagueCountry ? $leagueCountry : null,
                'matchDate' => '' !== (string) $matchDate ? $matchDate : null,
                'matchKey' => FavoriteMatch::buildMatchKey($sport, $matchId),
            ];
        }

        return array_values($normalized);
    }

    /**
     * @return list<string>
     */
    public function getFavoriteMatchKeys(Request $request): array
    {
        return array_map(
            static fn (array $favorite): string => $favorite['matchKey'],
            $this->getFavoriteMatches($request),
        );
    }

    /**
     * @param array{sport:string,leagueId:int,leagueName:string,leagueCountry:?string,season:?string} $favoriteLeague
     *
     * @return array{favorites:list<array{sport:string,leagueId:int,leagueName:string,leagueCountry:?string,season:?string,leagueKey:string}>,isFavorite:bool}
     */
    public function toggle(Request $request, array $favoriteLeague): array
    {
        $favorites = $this->getFavorites($request);
        $leagueKey = FavoriteLeague::buildLeagueKey($favoriteLeague['sport'], $favoriteLeague['leagueId'], $favoriteLeague['season']);
        $favoritesByKey = [];

        foreach ($favorites as $favorite) {
            $favoritesByKey[$favorite['leagueKey']] = $favorite;
        }

        $isFavorite = !isset($favoritesByKey[$leagueKey]);

        if ($isFavorite) {
            $favoritesByKey[$leagueKey] = [
                'sport' => $favoriteLeague['sport'],
                'leagueId' => $favoriteLeague['leagueId'],
                'leagueName' => $favoriteLeague['leagueName'],
                'leagueCountry' => $favoriteLeague['leagueCountry'],
                'season' => $favoriteLeague['season'],
                'leagueKey' => $leagueKey,
            ];
        } else {
            unset($favoritesByKey[$leagueKey]);
        }

        return [
            'favorites' => array_values($favoritesByKey),
            'isFavorite' => $isFavorite,
        ];
    }

    /**
     * @param array{sport:string,matchId:int,homeTeamName:string,awayTeamName:string,leagueName:?string,leagueCountry:?string,matchDate:?string} $favoriteMatch
     *
     * @return array{favorites:list<array{sport:string,matchId:int,homeTeamName:string,awayTeamName:string,leagueName:?string,leagueCountry:?string,matchDate:?string,matchKey:string}>,isFavorite:bool}
     */
    public function toggleMatch(Request $request, array $favoriteMatch): array
    {
        $favorites = $this->getFavoriteMatches($request);
        $matchKey = FavoriteMatch::buildMatchKey($favoriteMatch['sport'], $favoriteMatch['matchId']);
        $favoritesByKey = [];

        foreach ($favorites as $favorite) {
            $favoritesByKey[$favorite['matchKey']] = $favorite;
        }

        $isFavorite = !isset($favoritesByKey[$matchKey]);

        if ($isFavorite) {
            $favoritesByKey[$matchKey] = [
                'sport' => $favoriteMatch['sport'],
                'matchId' => $favoriteMatch['matchId'],
                'homeTeamName' => $favoriteMatch['homeTeamName'],
                'awayTeamName' => $favoriteMatch['awayTeamName'],
                'leagueName' => $favoriteMatch['leagueName'],
                'leagueCountry' => $favoriteMatch['leagueCountry'],
                'matchDate' => $favoriteMatch['matchDate'],
                'matchKey' => $matchKey,
            ];
        } else {
            unset($favoritesByKey[$matchKey]);
        }

        return [
            'favorites' => array_values($favoritesByKey),
            'isFavorite' => $isFavorite,
        ];
    }

    /**
     * @param list<array{sport:string,leagueId:int,leagueName:string,leagueCountry:?string,season:?string,leagueKey:string}> $favorites
     */
    public function applyFavoritesCookies(Response $response, array $favorites, bool $enableGuestMode = true): void
    {
        $expiresAt = new \DateTimeImmutable('+10 years');

        $response->headers->setCookie(new Cookie(
            self::FAVORITES_COOKIE,
            json_encode(array_values($favorites), \JSON_THROW_ON_ERROR),
            $expiresAt,
            '/',
            null,
            false,
            false,
            false,
            Cookie::SAMESITE_LAX,
        ));

        if ($enableGuestMode) {
            $response->headers->setCookie(new Cookie(
                self::MODE_COOKIE,
                '1',
                $expiresAt,
                '/',
                null,
                false,
                false,
                false,
                Cookie::SAMESITE_LAX,
            ));
        }
    }

    /**
     * @param list<array{sport:string,matchId:int,homeTeamName:string,awayTeamName:string,leagueName:?string,leagueCountry:?string,matchDate:?string,matchKey:string}> $favorites
     */
    public function applyFavoriteMatchCookies(Response $response, array $favorites, bool $enableGuestMode = true): void
    {
        $expiresAt = new \DateTimeImmutable('+10 years');

        $response->headers->setCookie(new Cookie(
            self::MATCHES_COOKIE,
            json_encode(array_values($favorites), \JSON_THROW_ON_ERROR),
            $expiresAt,
            '/',
            null,
            false,
            false,
            false,
            Cookie::SAMESITE_LAX,
        ));

        if ($enableGuestMode) {
            $response->headers->setCookie(new Cookie(
                self::MODE_COOKIE,
                '1',
                $expiresAt,
                '/',
                null,
                false,
                false,
                false,
                Cookie::SAMESITE_LAX,
            ));
        }
    }

    public function clear(Response $response): void
    {
        $response->headers->clearCookie(self::FAVORITES_COOKIE, '/');
        $response->headers->clearCookie(self::MATCHES_COOKIE, '/');
        $response->headers->clearCookie(self::MODE_COOKIE, '/');
    }
}
