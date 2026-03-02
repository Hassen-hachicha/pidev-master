<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Service pour l'IA Hugging Face : prédiction du nombre de messages et suggestion du prochain sujet.
 * Utilise l'API Inference de Hugging Face (modèles FLAN-T5).
 *
 * Nécessite HUGGINGFACE_TOKEN dans .env (token gratuit sur huggingface.co/settings/tokens)
 */
class HuggingFaceAIService
{
    private const MODEL = 'google/flan-t5-base';
    private const API_URL = 'https://api-inference.huggingface.co/models/';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly ?string $hfToken = null,
    ) {
    }

    /**
     * Prédit le nombre de messages pour un nouveau sujet (titre + catégorie).
     * Fallback : moyenne historique par catégorie si l'API échoue.
     *
     * @param array{categorie: string, avg_messages: float, total: int} $stats Stats par catégorie
     */
    public function predictMessageCount(string $titre, string $categorie, array $stats = []): int
    {
        $fallback = (int) round($stats['avg_messages'] ?? 5);

        if (!$this->hfToken || trim($this->hfToken) === '') {
            return $fallback;
        }

        try {
            $prompt = sprintf(
                "For a gaming forum topic titled \"%s\" in category \"%s\", predict how many reply messages it will get in the first month. Reply with only one number between 0 and 100.",
                substr($titre, 0, 100),
                substr($categorie, 0, 50)
            );

            $response = $this->httpClient->request('POST', self::API_URL . self::MODEL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->hfToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'inputs' => $prompt,
                    'parameters' => [
                        'max_new_tokens' => 10,
                        'return_full_text' => false,
                    ],
                ],
                'timeout' => 15,
            ]);

            $data = $response->toArray();
            if (isset($data['error'])) {
                return $fallback;
            }
            $first = \is_array($data) && isset($data[0]) ? $data[0] : $data;
            $text = $first['generated_text'] ?? '';

            // Extraire un nombre
            if (preg_match('/\d+/', $text, $m)) {
                $n = (int) $m[0];
                return max(0, min(100, $n));
            }
        } catch (\Throwable $e) {
            // En cas d'erreur, utiliser le fallback
        }

        return $fallback;
    }

    /**
     * Suggère le prochain sujet idéal à partir des sujets existants.
     *
     * @param string[] $titres Titres des sujets existants (max 15 pour ne pas surcharger)
     */
    public function suggestNextSubject(array $titres): ?string
    {
        if (!$this->hfToken || trim($this->hfToken) === '') {
            return null;
        }

        $list = array_slice(array_filter(array_map('trim', $titres)), 0, 15);
        $listStr = empty($list) ? 'none yet' : implode(', ', $list);

        try {
            $prompt = sprintf(
                "Tu es un assistant pour un forum de jeux vidéo.\n".
                "Voici quelques titres de sujets déjà existants : %s.\n".
                "Propose UN SEUL nouveau titre de sujet (thème gaming) qui intéresserait la même communauté.\n".
                "- La réponse doit être en français.\n".
                "- Maximum 70 caractères.\n".
                "- Même style que les titres existants (pas de phrase longue, pas d'explication).\n".
                "Réponds uniquement avec le titre, sans guillemets ni texte autour.",
                $listStr
            );

            $response = $this->httpClient->request('POST', self::API_URL . self::MODEL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->hfToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'inputs' => $prompt,
                    'parameters' => [
                        'max_new_tokens' => 50,
                        'return_full_text' => false,
                    ],
                ],
                'timeout' => 20,
            ]);

            $data = $response->toArray();
            if (isset($data['error'])) {
                return null;
            }
            $first = \is_array($data) && isset($data[0]) ? $data[0] : $data;
            $text = trim($first['generated_text'] ?? '');

            return $text !== '' ? $text : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
