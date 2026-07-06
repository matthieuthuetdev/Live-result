<?php

namespace App\Service;

use App\Entity\FavoriteLeague;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class GuestFavoritesManager
{
    public const FAVORITES_COOKIE = 'live_result_guest_favorite_leagues';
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

    public function clear(Response $response): void
    {
        $response->headers->clearCookie(self::FAVORITES_COOKIE, '/');
        $response->headers->clearCookie(self::MODE_COOKIE, '/');
    }
}
