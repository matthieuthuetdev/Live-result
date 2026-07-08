<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\FusionSportApiClient;
use App\Service\LeagueFavoritesManager;
use App\Service\MatchFavoritesManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class SportsController extends AbstractController
{
    private const LEAGUES_PER_PAGE = 20;
    private const SPORT_LABELS = [
        'football' => 'Football',
        'basketball' => 'Basket',
        'volleyball' => 'Volley-ball',
        'hockey' => 'Hockey sur glace',
    ];

    public function __construct(
        private readonly FusionSportApiClient $fusionSportApiClient,
        private readonly LeagueFavoritesManager $leagueFavoritesManager,
        private readonly MatchFavoritesManager $matchFavoritesManager,
    ) {
    }

    #[Route('/sports', name: 'app_sports')]
    public function index(): Response
    {
        $sportsResponse = $this->fusionSportApiClient->getSports();
        $availableSports = $sportsResponse['sports'] ?? [];
        $sports = [];

        foreach (self::SPORT_LABELS as $sportCode => $label) {
            $sports[] = [
                'code' => $sportCode,
                'name' => $label,
                'is_available' => [] === $availableSports || in_array($sportCode, $availableSports, true),
            ];
        }

        return $this->render('sports/index.html.twig', [
            'sports' => $sports,
            'api_error' => ($sportsResponse['success'] ?? false) ? null : ($sportsResponse['error']['message'] ?? null),
        ]);
    }

    #[Route('/sports/{sport}', name: 'app_sport_show', requirements: ['sport' => 'football|basketball|volleyball|hockey'])]
    public function show(string $sport, Request $request): Response
    {
        $search = trim((string) $request->query->get('q', ''));
        $page = max(1, $request->query->getInt('page', 1));
        $leaguesResponse = $this->fusionSportApiClient->getSportLeagues($sport, 'football' === $sport ? ['current' => 'true'] : []);
        $leagues = $this->normalizeLeagues($sport, $leaguesResponse['leagues'] ?? [], $search);
        $favoriteKeys = $this->leagueFavoritesManager->getFavoriteKeys($this->getUser() instanceof User ? $this->getUser() : null, $request);
        $totalLeagues = count($leagues);
        $totalPages = max(1, (int) ceil($totalLeagues / self::LEAGUES_PER_PAGE));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * self::LEAGUES_PER_PAGE;
        $paginatedLeagues = array_slice($leagues, $offset, self::LEAGUES_PER_PAGE);
        $paginatedLeagues = array_map(function (array $league) use ($favoriteKeys, $sport): array {
            if (($league['unavailable'] ?? false) === true) {
                $league['isFavorite'] = false;

                return $league;
            }

            $payload = $this->leagueFavoritesManager->createPayload($sport, $league['id'], $league['name'], $league['country'], $league['season']);
            $league['leagueKey'] = $payload['leagueKey'];
            $league['isFavorite'] = in_array($payload['leagueKey'], $favoriteKeys, true);

            return $league;
        }, $paginatedLeagues);

        if ([] === $paginatedLeagues && null !== ($leaguesResponse['error']['message'] ?? null)) {
            $paginatedLeagues[] = [
                'id' => 0,
                'name' => self::SPORT_LABELS[$sport] ?? ucfirst($sport),
                'country' => '',
                'logo' => '',
                'season' => null,
                'unavailable' => true,
            ];
        }

        return $this->render('sports/show.html.twig', [
            'sport' => $sport,
            'sport_label' => self::SPORT_LABELS[$sport] ?? ucfirst($sport),
            'search' => $search,
            'leagues' => $paginatedLeagues,
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_leagues' => $totalLeagues,
            'favorite_keys' => $favoriteKeys,
            'updated_at' => $leaguesResponse['updatedAt'] ?? null,
            'api_error' => ($leaguesResponse['success'] ?? false) ? null : ($leaguesResponse['error']['message'] ?? null),
        ]);
    }

    #[Route('/sports/{sport}/league/{leagueId}', name: 'app_sport_league_show', requirements: ['sport' => 'football|basketball|volleyball|hockey', 'leagueId' => '\d+'])]
    public function league(string $sport, int $leagueId, Request $request): Response
    {
        $today = new \DateTimeImmutable('today');
        $leagueName = (string) $request->query->get('name', 'Ligue');
        $season = $request->query->get('season');
        $viewMode = 'favorites' === $request->query->get('view') ? 'favorites' : 'all';

        $filters = ['league' => $leagueId];

        if (null !== $season && '' !== (string) $season) {
            $filters['season'] = (string) $season;
        }

        $matchesResponse = $this->fusionSportApiClient->getSportMatchesByDate($sport, $today, $filters);
        $favoriteLeagueKeys = $this->leagueFavoritesManager->getFavoriteKeys($this->getUser() instanceof User ? $this->getUser() : null, $request);
        $favoriteMatchKeys = $this->matchFavoritesManager->getFavoriteKeys($this->getUser() instanceof User ? $this->getUser() : null, $request);
        $allMatches = $this->decorateMatchesWithFavorites($matchesResponse['matches'] ?? [], $favoriteLeagueKeys, $favoriteMatchKeys);
        $matches = 'favorites' === $viewMode
            ? $this->matchFavoritesManager->filterMatchesByFavorites($allMatches, $favoriteMatchKeys)
            : $allMatches;
        $leaguePayload = $this->leagueFavoritesManager->createPayload($sport, $leagueId, $leagueName, null, is_scalar($season) ? (string) $season : null);

        return $this->render('sports/league.html.twig', [
            'sport' => $sport,
            'sport_label' => self::SPORT_LABELS[$sport] ?? ucfirst($sport),
            'league_id' => $leagueId,
            'league_name' => $leagueName,
            'league_payload' => $leaguePayload,
            'league_is_favorite' => in_array($leaguePayload['leagueKey'], $favoriteLeagueKeys, true),
            'matches' => $matches,
            'view_mode' => $viewMode,
            'today_date' => $today,
            'updated_at' => $matchesResponse['updatedAt'] ?? null,
            'api_error' => ($matchesResponse['success'] ?? false) ? null : ($matchesResponse['error']['message'] ?? null),
        ]);
    }

    /**
     * @param list<array<string, mixed>> $matches
     * @param list<string> $favoriteLeagueKeys
     * @param list<string> $favoriteMatchKeys
     *
     * @return list<array<string, mixed>>
     */
    private function decorateMatchesWithFavorites(array $matches, array $favoriteLeagueKeys, array $favoriteMatchKeys): array
    {
        return array_map(function (array $match) use ($favoriteLeagueKeys, $favoriteMatchKeys): array {
            $leaguePayload = $this->leagueFavoritesManager->createPayloadFromMatch($match);
            $matchPayload = $this->matchFavoritesManager->createPayloadFromMatch($match);
            $match['favoriteLeague'] = $leaguePayload;
            $match['isFavoriteLeague'] = in_array($leaguePayload['leagueKey'], $favoriteLeagueKeys, true);
            $match['favoriteMatch'] = $matchPayload;
            $match['isFavoriteMatch'] = in_array($matchPayload['matchKey'], $favoriteMatchKeys, true);

            return $match;
        }, $matches);
    }

    private function normalizeLeagues(string $sport, array $leagues, string $search): array
    {
        $normalized = [];

        foreach ($leagues as $league) {
            $leagueId = $league['league']['id'] ?? $league['id'] ?? null;
            $name = $league['league']['name'] ?? $league['name'] ?? 'Ligue';
            $countryName = $league['country']['name'] ?? $league['country'] ?? '';
            $logo = $league['league']['logo'] ?? $league['logo'] ?? '';
            $season = $this->extractSeason($league);
            $searchText = strtolower(trim($name.' '.$countryName.' '.$season));

            if (null === $leagueId) {
                continue;
            }

            if ('' !== $search && !str_contains($searchText, strtolower($search))) {
                continue;
            }

            $normalized[] = [
                'id' => (int) $leagueId,
                'name' => (string) $name,
                'country' => is_string($countryName) ? $countryName : '',
                'logo' => is_string($logo) ? $logo : '',
                'season' => $season,
                'unavailable' => false,
            ];
        }

        usort($normalized, fn (array $left, array $right): int => $this->sortLeagues($sport, $left, $right));

        return $normalized;
    }

    private function sortLeagues(?string $sport, array $left, array $right): int
    {
        $leftPriority = $this->leaguePriority($left, $sport);
        $rightPriority = $this->leaguePriority($right, $sport);

        if ($leftPriority !== $rightPriority) {
            return $leftPriority <=> $rightPriority;
        }

        return [$left['country'], $left['name'], $left['season'] ?? ''] <=> [$right['country'], $right['name'], $right['season'] ?? ''];
    }

    private function leaguePriority(array $league, ?string $sport): int
    {
        if ('football' === $sport && 'World Cup' === $league['name'] && in_array($league['season'], ['2026', '2027'], true)) {
            return 0;
        }

        return 10;
    }

    private function extractSeason(array $league): ?string
    {
        if (isset($league['season']) && is_scalar($league['season'])) {
            return (string) $league['season'];
        }

        $seasons = $league['seasons'] ?? [];

        if (!is_array($seasons) || [] === $seasons) {
            return null;
        }

        foreach ($seasons as $season) {
            if (($season['current'] ?? false) === true) {
                return (string) ($season['year'] ?? $season['season'] ?? '');
            }
        }

        $lastSeason = end($seasons);

        if (!is_array($lastSeason)) {
            return null;
        }

        $value = $lastSeason['year'] ?? $lastSeason['season'] ?? null;

        return is_scalar($value) && '' !== (string) $value ? (string) $value : null;
    }
}
