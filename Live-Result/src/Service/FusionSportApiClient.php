<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class FusionSportApiClient
{
    private const CACHE_TTL = 900;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(string:FUSIONSPORT_API_BASE_URL)%')]
        private readonly string $baseUrl,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    public function getSports(): array
    {
        return $this->cachedRequest('/api/sports');
    }

    public function getSportLeagues(string $sport, array $filters = []): array
    {
        return $this->cachedRequest(sprintf('/api/%s/leagues', $sport), $filters);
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

    private function cachedRequest(string $path, array $query = []): array
    {
        $cacheFile = $this->cacheFile($path, $query);

        if (is_file($cacheFile) && filemtime($cacheFile) >= (time() - self::CACHE_TTL)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);

            if (is_array($cached)) {
                return $cached;
            }
        }

        $response = $this->request($path, $query);

        if (($response['success'] ?? false) === true) {
            $this->writeCache($cacheFile, $response);

            return $response;
        }

        if (is_file($cacheFile)) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);

            if (is_array($cached)) {
                return $cached;
            }
        }

        return $response;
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
                return $this->errorResponse($payload['error']['message'] ?? 'L\'API FusionSport a renvoyé une erreur.');
            }

            if (!is_array($payload) || ($payload['success'] ?? false) !== true) {
                return $this->errorResponse($payload['error']['message'] ?? 'Réponse API invalide.');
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

    private function cacheFile(string $path, array $query): string
    {
        $cacheDir = $this->projectDir.'/var/cache/fusionsport';

        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0777, true);
        }

        return $cacheDir.'/'.sha1($path.'?'.http_build_query($query)).'.json';
    }

    private function writeCache(string $cacheFile, array $payload): void
    {
        file_put_contents($cacheFile, json_encode($payload, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR));
    }
}
