# AI Coach — activité Moodle

Socle de développement du dépôt privé [edunover/moodle-mod_aicoach](https://github.com/edunover/moodle-mod_aicoach).
Composant : `mod_aicoach` · version : `0.1.0-dev` · auteur : Christophe Coussement / EDUNOVER.

**État : échafaudage de développement, pas un coach utilisable par les apprenants.**
Les résultats des contrôles sont visibles dans [GitHub Actions](https://github.com/edunover/moodle-mod_aicoach/actions). Consulter le rapport de validation pour distinguer les vérifications exécutées des tests encore à réaliser.

## Objectif

L'enseignant sélectionne les contenus pertinents du cours et valide les objectifs. Le coach conduit une session de questions/réponses, adapte la difficulté et produit un bilan de compréhension par notion, avec références aux sources. Évaluation formative, sans note certificative automatique.

## Déjà présent

- Structure d'activité Moodle, table de configuration, capacités et interfaces FR/EN.
- Paramètres : objectifs, tentatives, nombre de questions, difficulté, progression, conservation prévue.
- Inventaire des activités du cours réservé aux enseignants. Pages et Livres identifiés comme premières sources à développer.
- Adaptateur `core_ai`, action native `generate_text`, injection de dépendance et contrôles d'identité, de capacité, de politique IA et de contexte.
- Politiques pures de progression et d'autorisation de tentative, testables indépendamment du fournisseur.
- Tests PHPUnit unitaires et d'intégration Moodle ; doubles du gestionnaire IA, aucun appel payant.
- CI GitHub Actions : 13 combinaisons couvrant Moodle 4.5 LTS, 5.0, 5.1, 5.2 et 5.3 LTS avec toutes leurs versions mineures PHP officiellement compatibles, sur PostgreSQL 17. [Matrice détaillée](docs/TESTING.md) et [résultats](docs/VALIDATION.md).

## Pas encore implémenté

Sélection persistante et extraction des sources, écran de dialogue, sessions et compteurs atomiques, analyse structurée des réponses, bilan, conservation des échanges, export/suppression des données apprenantes, sauvegarde/restauration et règles d'achèvement. Ces fonctions ne sont pas annoncées comme disponibles dans l'interface.

## Dépendances

| Usage | Dépendance | Installation |
|---|---|---|
| Exécution | Moodle 4.5 minimum, PHP compatible avec la version cible | Installation Moodle habituelle |
| Appels IA futurs | Au moins un fournisseur natif `aiprovider_*` activé pour `generate_text` | Administration du site ; clés et modèle gérés par Moodle |
| Tests Moodle | PHPUnit et dépendances de la version de Moodle | `composer install` à la racine de développement Moodle |
| Contrôles CI | `moodlehq/moodle-plugin-ci` `^4.5` | Installé automatiquement par le workflow, hors du plugin |
| Base de test CI | PostgreSQL 17 | Service éphémère du workflow |

Aucun AI Bridge, SDK OpenAI, bibliothèque HTTP ou service vectoriel n'est requis par ce socle. Aucun `aiprovider_*` particulier n'est imposé dans `version.php` : le fournisseur est choisi par l'administrateur. `core_ai` est un sous-système du cœur, pas un plugin à déclarer dans `$plugin->dependencies`.

La conversation ChatGPT ayant servi au développement n'est pas un fournisseur accessible par Moodle. Les réponses de référence et les doubles de test sont synthétiques. Un fournisseur réel et ses conditions d'accès seront nécessaires pour un essai connecté.

## Installation de développement

1. Utiliser une instance Moodle de test et des données fictives.
2. Placer ce dépôt dans le répertoire `mod/aicoach` du code web Moodle : `mod/aicoach` jusqu'à Moodle 5.0, `public/mod/aicoach` avec la structure récente.
3. Lancer la mise à niveau Moodle (interface d'administration ou CLI de la version installée).
4. Ajouter l'activité **Coach IA** à un cours. Ses paramètres et son inventaire enseignant sont disponibles ; aucun dialogue IA n'est lancé.

Le nom du dossier installé doit être `aicoach`, pas `moodle-mod_aicoach`.

## Documents

- [Architecture et décisions](docs/ARCHITECTURE.md)
- [Plan de développement et critères d'acceptation](docs/ROADMAP.md)
- [Tests et environnement](docs/TESTING.md)
- [Données et confidentialité](docs/PRIVACY.md)
- [Mise en place du dépôt GitHub privé](docs/GITHUB_SETUP.md)
- [Vérifications réellement exécutées](docs/VALIDATION.md)

## Licence

GNU GPL version 3 ou ultérieure. La confidentialité du dépôt GitHub est indépendante de cette licence. Voir [COPYING.txt](COPYING.txt).
