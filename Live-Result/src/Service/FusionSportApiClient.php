<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class FusionSportApiClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(string:FUSIONSPORT_API_BASE_URL)%')]
        private readonly string $baseUrl,
    ) {
    }

    public function getSports(): array
    {
        return $this->request('/api/sports');
    }

    public function getSportLeagues(string $sport, array $filters = []): array
    {
        return $this->request(sprintf('/api/%s/leagues', $sport), $filters);
    }

    public function getLiveMatches(): array
    {
        return $this->request('/api/matches/live');
    }

    public function getMatchesByDate(\DateTimeInterface $date): array
    {
        return $this->request('/api/matches/date/'.$date->format('Y-m-d'));
    }

    public function getSportMatchesByDate(string $sport, \DateTimeInterface $date, array $filters = []): array
    {
        return $this->request(sprintf('/api/%s/matches/date/%s', $sport, $date->format('Y-m-d')), $filters);
    }

    public function getSportMatch(string $sport, int|string $id): array
    {
        return $this->request(sprintf('/api/%s/matches/%s', $sport, $id));
    }

    private function request(string $path, array $query = []): array
    {
        try {
            $response = $this->httpClient->request('GET', $this->buildUrl($path), [
                'query' => $query,
                'verify_peer' => !$this->isLocalHttps(),
                'verify_host' => !$this->isLocalHttps(),
            ]);
            $payload = $response->toArray(false);

            if ($response->getStatusCode() >= 400) {
                return $this->errorResponse($payload['error']['message'] ?? 'L\'API FusionSport a renvoye une erreur.');
            }

            if (!is_array($payload) || ($payload['success'] ?? false) !== true) {
                return $this->errorResponse($payload['error']['message'] ?? 'Reponse API invalide.');
            }

            return $payload;
        } catch (ExceptionInterface) {
            return $this->errorResponse('Impossible de joindre l\'API FusionSport pour le moment.');
        }
    }

    private function buildUrl(string $path): string
    {
        return rtrim($this->baseUrl, '/').'/'.ltrim($path, '/');
    }

    private function isLocalHttps(): bool
    {
        $parts = parse_url($this->baseUrl);
        $host = $parts['host'] ?? null;
        $scheme = $parts['scheme'] ?? null;

        return $scheme === 'https' && in_array($host, ['127.0.0.1', 'localhost'], true);
    }

    private function errorResponse(string $message): array
    {
        return [
            'success' => false,
            'error' => [
                'message' => $message,
            ],
        ];
    }
}
