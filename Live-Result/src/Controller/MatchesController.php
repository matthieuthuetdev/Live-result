<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\LeagueFavoritesManager;
use App\Service\FusionSportApiClient;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MatchesController extends AbstractController
{
    private const SPORT_LABELS = [
        'football' => 'Football',
        'basketball' => 'Basket',
        'volleyball' => 'Volley-ball',
        'hockey' => 'Hockey sur glace',
    ];

    public function __construct(
        private readonly FusionSportApiClient $fusionSportApiClient,
        private readonly LeagueFavoritesManager $leagueFavoritesManager,
    ) {
    }

    #[Route('/matches', name: 'app_matches')]
    public function index(Request $request): Response
    {
        $today = new \DateTimeImmutable('today');
        $viewMode = 'favorites' === $request->query->get('view') ? 'favorites' : 'all';
        $liveMatchesResponse = $this->fusionSportApiClient->getLiveMatches();
        $todayMatchesResponse = $this->fusionSportApiClient->getMatchesByDate($today);
        $favoriteKeys = $this->leagueFavoritesManager->getFavoriteKeys($this->getUser() instanceof User ? $this->getUser() : null, $request);

        $liveMatches = $this->decorateMatchesWithFavorites($liveMatchesResponse['matches'] ?? [], $favoriteKeys);
        $todayMatches = $this->decorateMatchesWithFavorites($todayMatchesResponse['matches'] ?? [], $favoriteKeys);

        if ('favorites' === $viewMode) {
            $liveMatches = $this->leagueFavoritesManager->filterMatchesByFavorites($liveMatches, $favoriteKeys);
            $todayMatches = $this->leagueFavoritesManager->filterMatchesByFavorites($todayMatches, $favoriteKeys);
        }

        $featuredMatch = $liveMatches[0] ?? $todayMatches[0] ?? null;

        return $this->render('matches/index.html.twig', [
            'live_matches_by_sport' => $this->groupMatchesBySport($liveMatches),
            'featured_match' => $featuredMatch,
            'view_mode' => $viewMode,
            'today_date' => $today,
            'live_updated_at' => $liveMatchesResponse['updatedAt'] ?? null,
            'today_updated_at' => $todayMatchesResponse['updatedAt'] ?? null,
            'api_errors' => $this->collectErrors($liveMatchesResponse, $todayMatchesResponse),
            'today_matches' => $todayMatches,
        ]);
    }

    #[Route('/matches/{sport}/{id}', name: 'app_match_show', requirements: ['sport' => 'football|basketball|volleyball|hockey', 'id' => '\d+'])]
    public function show(string $sport, int $id, Request $request): Response
    {
        $today = new \DateTimeImmutable('today');
        $viewMode = 'favorites' === $request->query->get('view') ? 'favorites' : 'all';
        $matchResponse = $this->fusionSportApiClient->getSportMatch($sport, $id);
        $todayMatchesResponse = $this->fusionSportApiClient->getSportMatchesByDate($sport, $today);
        $favoriteKeys = $this->leagueFavoritesManager->getFavoriteKeys($this->getUser() instanceof User ? $this->getUser() : null, $request);

        $match = $matchResponse['match'] ?? null;
        $relatedMatches = $this->decorateMatchesWithFavorites($todayMatchesResponse['matches'] ?? [], $favoriteKeys);

        if (!is_array($match) || [] === $match) {
            throw $this->createNotFoundException('Match introuvable.');
        }

        $match = $this->decorateMatchesWithFavorites([$match], $favoriteKeys)[0];
        $relatedMatches = array_values(array_filter(
            $relatedMatches,
            static fn (array $relatedMatch): bool => ($relatedMatch['id'] ?? null) !== $id
        ));

        if ('favorites' === $viewMode) {
            $relatedMatches = $this->leagueFavoritesManager->filterMatchesByFavorites($relatedMatches, $favoriteKeys);
        }

        return $this->render('matches/show.html.twig', [
            'api_errors' => $this->collectErrors($matchResponse, $todayMatchesResponse),
            'match' => $match,
            'related_matches' => $relatedMatches,
            'sport_label' => self::SPORT_LABELS[$sport] ?? ucfirst($sport),
            'view_mode' => $viewMode,
            'today_date' => $today,
            'updated_at' => $matchResponse['updatedAt'] ?? ($todayMatchesResponse['updatedAt'] ?? null),
        ]);
    }

    private function collectErrors(array ...$responses): array
    {
        $errors = [];

        foreach ($responses as $response) {
            if (($response['success'] ?? false) !== true && isset($response['error']['message'])) {
                $errors[] = $response['error']['message'];
            }
        }

        return array_values(array_unique($errors));
    }

    private function groupMatchesBySport(array $matches): array
    {
        $groups = [];

        foreach ($matches as $match) {
            $sportCode = $match['sport'] ?? 'other';

            if (!isset($groups[$sportCode])) {
                $groups[$sportCode] = [
                    'code' => $sportCode,
                    'label' => self::SPORT_LABELS[$sportCode] ?? ucfirst($sportCode),
                    'matches' => [],
                ];
            }

            $groups[$sportCode]['matches'][] = $match;
        }

        return array_values($groups);
    }

    /**
     * @param list<array<string, mixed>> $matches
     * @param list<string> $favoriteKeys
     *
     * @return list<array<string, mixed>>
     */
    private function decorateMatchesWithFavorites(array $matches, array $favoriteKeys): array
    {
        return array_map(function (array $match) use ($favoriteKeys): array {
            $payload = $this->leagueFavoritesManager->createPayloadFromMatch($match);
            $match['favoriteLeague'] = $payload;
            $match['isFavoriteLeague'] = in_array($payload['leagueKey'], $favoriteKeys, true);

            return $match;
        }, $matches);
    }
}
