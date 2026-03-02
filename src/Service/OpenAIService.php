<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service pour générer des résumés via l'API OpenAI.
 * Nécessite OPENAI_API_KEY dans .env
 */
class OpenAIService
{
    private const API_URL = 'https://api.openai.com/v1/chat/completions';
    private const MODEL = 'gpt-3.5-turbo';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ?string $apiKey = null,
    ) {
    }

    /**
     * Génère un résumé court (2-3 lignes) du contenu fourni.
     */
    public function generateSummary(string $contenu): ?string
    {
        if (!$this->apiKey || trim($this->apiKey) === '') {
            return null;
        }

        $contenu = trim($contenu);
        if ($contenu === '') {
            return null;
        }

        try {
            $response = $this->httpClient->request('POST', self::API_URL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'model' => self::MODEL,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => "Résume ce texte en 2 à 3 lignes maximum, en français. Garde l'essentiel.\n\n" . $contenu,
                        ],
                    ],
                    'max_tokens' => 150,
                ],
                'timeout' => 30,
            ]);

            $data = $response->toArray();
            $content = $data['choices'][0]['message']['content'] ?? null;

            return $content !== null ? trim($content) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
