<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\GuestFavoritesManager;
use App\Service\LeagueFavoritesManager;
use App\Service\MatchFavoritesManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class FavoritesController extends AbstractController
{
    public function __construct(
        private readonly LeagueFavoritesManager $leagueFavoritesManager,
        private readonly MatchFavoritesManager $matchFavoritesManager,
        private readonly GuestFavoritesManager $guestFavoritesManager,
    ) {
    }

    #[Route('/favoris', name: 'app_favorites')]
    public function index(Request $request): Response
    {
        $user = $this->getUser() instanceof User ? $this->getUser() : null;

        return $this->render('favorites/index.html.twig', [
            'favorites' => $this->leagueFavoritesManager->getFavoritesForDisplay($user, $request),
            'favorite_matches' => $this->matchFavoritesManager->getFavoritesForDisplay($user, $request),
            'is_guest_mode' => $this->guestFavoritesManager->isGuestMode($request),
        ]);
    }

    #[Route('/favoris/toggle', name: 'app_favorites_toggle', methods: ['POST'])]
    public function toggle(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return new JsonResponse(['success' => false, 'message' => 'Requete invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $sport = strtolower(trim((string) ($payload['sport'] ?? '')));
        $leagueId = (int) ($payload['leagueId'] ?? 0);
        $leagueName = trim((string) ($payload['leagueName'] ?? ''));
        $leagueCountry = isset($payload['leagueCountry']) ? trim((string) $payload['leagueCountry']) : null;
        $season = isset($payload['season']) ? trim((string) $payload['season']) : null;
        $mode = (string) ($payload['mode'] ?? 'account');

        if ('' === $sport || 0 >= $leagueId || '' === $leagueName) {
            return new JsonResponse(['success' => false, 'message' => 'Donnees de favori incompletes.'], Response::HTTP_BAD_REQUEST);
        }

        if (!$this->isCsrfTokenValid('favorite_league', (string) ($payload['_token'] ?? ''))) {
            return new JsonResponse(['success' => false, 'message' => 'Jeton de securite invalide.'], Response::HTTP_FORBIDDEN);
        }

        $user = $this->getUser() instanceof User ? $this->getUser() : null;

        if (!$user instanceof User && 'guest' !== $mode) {
            return new JsonResponse([
                'success' => false,
                'requiresChoice' => true,
                'message' => 'Choisissez comment sauvegarder vos favoris.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $favoriteLeague = $this->leagueFavoritesManager->createPayload($sport, $leagueId, $leagueName, $leagueCountry, $season);
        $result = $this->leagueFavoritesManager->toggle('guest' === $mode ? null : $user, $request, $favoriteLeague);

        $response = new JsonResponse([
            'success' => true,
            'isFavorite' => $result['isFavorite'],
            'guestMode' => 'guest' === $mode,
            'leagueKey' => $favoriteLeague['leagueKey'],
        ]);

        foreach ($result['response']->headers->getCookies() as $cookie) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }

    #[Route('/favoris/invite/supprimer', name: 'app_guest_favorites_clear', methods: ['POST'])]
    public function clearGuestFavorites(): Response
    {
        $response = $this->redirectToRoute('app_home_page');
        $this->guestFavoritesManager->clear($response);
        $this->addFlash('success', 'Les favoris invites ont bien ete supprimes.');

        return $response;
    }

    #[Route('/favoris/match/toggle', name: 'app_favorite_matches_toggle', methods: ['POST'])]
    public function toggleMatch(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return new JsonResponse(['success' => false, 'message' => 'Requete invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $sport = strtolower(trim((string) ($payload['sport'] ?? '')));
        $matchId = (int) ($payload['matchId'] ?? 0);
        $homeTeamName = trim((string) ($payload['homeTeamName'] ?? ''));
        $awayTeamName = trim((string) ($payload['awayTeamName'] ?? ''));
        $leagueName = isset($payload['leagueName']) ? trim((string) $payload['leagueName']) : null;
        $leagueCountry = isset($payload['leagueCountry']) ? trim((string) $payload['leagueCountry']) : null;
        $matchDate = isset($payload['matchDate']) ? trim((string) $payload['matchDate']) : null;
        $mode = (string) ($payload['mode'] ?? 'account');

        if ('' === $sport || 0 >= $matchId || '' === $homeTeamName || '' === $awayTeamName) {
            return new JsonResponse(['success' => false, 'message' => 'Donnees de favori incompletes.'], Response::HTTP_BAD_REQUEST);
        }

        if (!$this->isCsrfTokenValid('favorite_match', (string) ($payload['_token'] ?? ''))) {
            return new JsonResponse(['success' => false, 'message' => 'Jeton de securite invalide.'], Response::HTTP_FORBIDDEN);
        }

        $user = $this->getUser() instanceof User ? $this->getUser() : null;

        if (!$user instanceof User && 'guest' !== $mode) {
            return new JsonResponse([
                'success' => false,
                'requiresChoice' => true,
                'message' => 'Choisissez comment sauvegarder vos favoris.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $favoriteMatch = $this->matchFavoritesManager->createPayload($sport, $matchId, $homeTeamName, $awayTeamName, $leagueName, $leagueCountry, $matchDate);
        $result = $this->matchFavoritesManager->toggle('guest' === $mode ? null : $user, $request, $favoriteMatch);

        $response = new JsonResponse([
            'success' => true,
            'isFavorite' => $result['isFavorite'],
            'guestMode' => 'guest' === $mode,
            'matchKey' => $favoriteMatch['matchKey'],
        ]);

        foreach ($result['response']->headers->getCookies() as $cookie) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }
}
