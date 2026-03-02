<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service pour récupérer des données depuis Wikipedia et Google.
 */
class WikipediaGoogleService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ?string $googleApiKey = null,
        private readonly ?string $googleCx = null,
    ) {
    }

    /**
     * Recherche sur Wikipedia et retourne le premier paragraphe (extrait).
     *
     * @param string $query Le titre ou sujet à rechercher
     * @return array{extract: string, title: string, thumbnail: ?string} Données Wikipedia
     */
    public function getWikipedia(string $query): array
    {
        $query = trim($query);
        if ('' === $query) {
            return ['extract' => '', 'title' => '', 'thumbnail' => null];
        }

        try {
            // 1. Recherche pour trouver le titre exact de l'article
            $searchUrl = 'https://en.wikipedia.org/w/api.php?' . http_build_query([
                'action' => 'opensearch',
                'search' => $query,
                'limit' => 1,
                'format' => 'json',
            ]);

            $searchResponse = $this->httpClient->request('GET', $searchUrl, [
                'headers' => ['User-Agent' => 'SymfonyForumApp/1.0'],
            ]);
            $searchData = $searchResponse->toArray();

            $title = (!empty($searchData[1][0])) ? $searchData[1][0] : $query;
            $title = str_replace(' ', '_', $title);

            // 2. Récupérer le résumé (premier paragraphe) via l'API REST
            $summaryUrl = 'https://en.wikipedia.org/api/rest_v1/page/summary/' . rawurlencode($title);
            $summaryResponse = $this->httpClient->request('GET', $summaryUrl, [
                'headers' => ['User-Agent' => 'SymfonyForumApp/1.0'],
            ]);
            $summaryData = $summaryResponse->toArray();

            $extract = $summaryData['extract'] ?? '';
            $thumbnail = $summaryData['thumbnail']['source'] ?? null;

            return [
                'extract' => $extract,
                'title' => $summaryData['title'] ?? $title,
                'thumbnail' => $thumbnail,
            ];
        } catch (\Throwable $e) {
            return [
                'extract' => 'Aucune description trouvée sur Wikipedia pour "' . $query . '".',
                'title' => $query,
                'thumbnail' => null,
            ];
        }
    }

    /**
     * Recherche des images sur Google via l'API Custom Search.
     * Nécessite GOOGLE_API_KEY et GOOGLE_CX dans .env
     *
     * @param string $query Terme de recherche
     * @param int $count Nombre d'images à retourner (max 10)
     * @return array<string> URLs des images
     */
    public function getGoogle(string $query, int $count = 5): array
    {
        $query = trim($query);
        if ('' === $query) {
            return [];
        }

        if (!$this->googleApiKey || !$this->googleCx) {
            // Fallback : utiliser l'image Wikipedia si disponible
            $wiki = $this->getWikipedia($query);
            if ($wiki['thumbnail']) {
                return [$wiki['thumbnail']];
            }
            return [];
        }

        try {
            $url = 'https://www.googleapis.com/customsearch/v1?' . http_build_query([
                'key' => $this->googleApiKey,
                'cx' => $this->googleCx,
                'q' => $query,
                'searchType' => 'image',
                'num' => min($count, 10),
            ]);

            $response = $this->httpClient->request('GET', $url);
            $data = $response->toArray();

            $images = [];
            foreach ($data['items'] ?? [] as $item) {
                $link = $item['link'] ?? null;
                if ($link) {
                    $images[] = $link;
                }
            }

            return $images;
        } catch (\Throwable $e) {
            // Fallback Wikipedia thumbnail
            $wiki = $this->getWikipedia($query);
            return $wiki['thumbnail'] ? [$wiki['thumbnail']] : [];
        }
    }
}
