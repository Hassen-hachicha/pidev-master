# Détection des mots interdits (Bad Words)

## Structure

- **fr.json** : Mots interdits en français
- **tn.json** : Mots interdits en tunisien (derja / Arabizi)

## Format

```json
{
    "description": "Description",
    "words": ["mot1", "mot2", "mot3"]
}
```

## Ajouter des mots

Modifiez les fichiers JSON et ajoutez chaque mot dans le tableau `words`.
La détection est insensible à la casse et gère les accents (é = e).

## Pour un modèle IA

Pour intégrer un vrai modèle d'IA (ML/NLP) :

1. **Perspective API** (Google) - Détection de toxicité
2. **Azure Content Moderator**
3. **Modèle Python** (BERT, etc.) via une API REST

Modifiez `BadWordsDetectionService::getAIToxicityScore()` pour appeler votre API.
