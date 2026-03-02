<?php

namespace App\Service;

use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Service de détection des mots interdits (bad words) en français et tunisien.
 * Utilise des listes de mots + normalisation pour détecter les variations (accents, leetspeak, etc.)
 *
 * Pour un vrai modèle IA (ML/NLP), vous pouvez :
 * - Intégrer l'API Perspective (Google) pour la toxicité
 * - Appeler un modèle Python (BERT, etc.) via une API REST
 * - Utiliser Azure Content Moderator
 */
class BadWordsDetectionService
{
    private array $frenchWords = [];
    private array $tunisianWords = [];
    private array $patterns = []; // Regex pour variations (ex: 4=a, 3=e, 0=o)
    private string $projectDir;

    public function __construct(KernelInterface $kernel)
    {
        $this->projectDir = $kernel->getProjectDir();
        $this->loadWordLists();
    }

    private function loadWordLists(): void
    {
        $basePath = $this->projectDir . '/config/badwords';

        if (is_file($basePath . '/fr.json')) {
            $data = json_decode(file_get_contents($basePath . '/fr.json'), true);
            $this->frenchWords = $data['words'] ?? [];
        }

        if (is_file($basePath . '/tn.json')) {
            $data = json_decode(file_get_contents($basePath . '/tn.json'), true);
            $this->tunisianWords = $data['words'] ?? [];
        }
    }

    /**
     * Normalise le texte pour la détection (minuscules, sans accents, sans caractères spéciaux).
     */
    public function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = $this->removeAccents($text);
        // Leetspeak français + Arabizi tunisien (3=ع, 5=خ, 7=ح, 9=ص, etc.)
        $text = str_replace(['4', '0', '1', '8'], ['a', 'o', 'i', 'b'], $text);
        // Garder lettres, chiffres (Arabizi) et espaces
        $text = preg_replace('/[^a-z0-9\s]/u', '', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    private function removeAccents(string $string): string
    {
        $unwanted = ['à', 'á', 'â', 'ã', 'ä', 'å', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï', 'ò', 'ó', 'ô', 'õ', 'ö', 'ù', 'ú', 'û', 'ü', 'ý', 'ÿ', 'ç', 'ñ', 'œ', 'æ'];
        $wanted = ['a', 'a', 'a', 'a', 'a', 'a', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'u', 'y', 'y', 'c', 'n', 'oe', 'ae'];

        return str_replace($unwanted, $wanted, $string);
    }

    /**
     * Vérifie si le texte contient des mots interdits.
     */
    public function containsBadWords(string $text): bool
    {
        return !empty($this->detectBadWords($text));
    }

    /**
     * Retourne la liste des mots interdits détectés dans le texte.
     *
     * @return array<string> Mots détectés
     */
    public function detectBadWords(string $text): array
    {
        $found = [];
        $normalized = $this->normalize($text);
        $words = array_merge($this->frenchWords, $this->tunisianWords);

        foreach ($words as $badWord) {
            $normalizedBad = $this->normalize($badWord);
            if ($normalizedBad === '' || strlen($normalizedBad) < 2) {
                continue;
            }
            // Détection par mot entier (avec limites de mot \b)
            $pattern = '/\b' . preg_quote($normalizedBad, '/') . '\b/u';
            if (preg_match($pattern, $normalized)) {
                $found[] = $badWord;
            }
        }

        return array_unique($found);
    }

    /**
     * Point d'extension pour intégrer une API IA (ex: Perspective API).
     * Retourne un score de toxicité 0-1 si configuré.
     */
    public function getAIToxicityScore(string $text): ?float
    {
        // TODO: Intégrer Perspective API ou autre
        // $apiKey = $_ENV['PERSPECTIVE_API_KEY'] ?? null;
        // if ($apiKey) { ... }
        return null;
    }
}
