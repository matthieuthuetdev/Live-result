<?php

namespace App\Controller;

use App\Service\FusionSportApiClient;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomePageController extends AbstractController
{
    private const SPORT_LABELS = [
        'hockey' => 'Hockey sur glace',
        'football' => 'Football',
        'basketball' => 'Basket',
        'volleyball' => 'Volley-ball',
    ];

    private const SPORT_DESCRIPTIONS = [
        'hockey' => 'Les matchs de hockey en direct remontent ici depuis l’API agrégatrice.',
        'football' => 'Les affiches de football en direct s’affichent automatiquement.',
        'basketball' => 'Les rencontres de basket en cours sont chargées depuis FusionSport.',
        'volleyball' => 'Les matchs de volley en direct apparaissent ici dès qu’ils existent.',
    ];

    public function __construct(
        private readonly FusionSportApiClient $fusionSportApiClient,
    ) {
    }

    #[Route('/', name: 'app_home_page')]
    public function index(): Response
    {
        $liveMatchesResponse = $this->fusionSportApiClient->getLiveMatches();

        return $this->render('home_page/index.html.twig', [
            'sports' => $this->buildSportsSummary($liveMatchesResponse['matches'] ?? []),
            'api_error' => $liveMatchesResponse['success'] ? null : ($liveMatchesResponse['error']['message'] ?? 'API indisponible.'),
            'updated_at' => $liveMatchesResponse['updatedAt'] ?? null,
        ]);
    }

    private function buildSportsSummary(array $matches): array
    {
        $sports = [];

        foreach (self::SPORT_LABELS as $sportCode => $label) {
            $sports[$sportCode] = [
                'code' => $sportCode,
                'name' => $label,
                'description' => self::SPORT_DESCRIPTIONS[$sportCode],
                'count' => 0,
                'previewMatches' => [],
            ];
        }

        foreach ($matches as $match) {
            $sportCode = $match['sport'] ?? null;

            if (!isset($sports[$sportCode])) {
                continue;
            }

            ++$sports[$sportCode]['count'];

            if (count($sports[$sportCode]['previewMatches']) < 3) {
                $sports[$sportCode]['previewMatches'][] = $match;
            }
        }

        return array_values($sports);
    }
}
