# Architecture initiale

## Décisions retenues

- Activité native `mod_aicoach`, sous-système `core_ai`, sans AI Bridge.
- Minimum technique Moodle 4.5 ; matrice couvrant 4.5, 5.0, 5.1, 5.2 et 5.3 avec leurs versions mineures PHP officiellement compatibles. Voir le rapport de validation pour les résultats CI.
- Aucune clé ou sélection commerciale de modèle dans le plugin. L'administrateur gère les fournisseurs natifs.
- Accès au gestionnaire avec `core\di::get(core_ai\manager::class)` : son constructeur diffère entre versions.
- Utilisation de `core_ai\aiactions\generate_text(contextid, userid, prompttext)`. L'historique et l'orchestration ne sont pas fournis par cette action.
- Résultat `generatedcontent` traité comme texte non fiable ; aucune sortie HTML brute.
- Injection du gestionnaire pour les tests. Pas de fournisseur factice installable sur un site réel.

## Séparation

| Partie | Responsabilité | État |
|---|---|---|
| `mod_form.php`, `lib.php`, `db/install.xml` | Configuration et cycle de vie | Implémenté, tests Moodle écrits |
| `local/configuration` | Validation commune | Implémenté |
| `local/source_catalog` | Inventaire enseignant limité au cours | Implémenté ; aucune extraction |
| `local/progression_policy` | Règles constantes, progressives et adaptatives | Implémenté |
| `local/attempt_policy` | Décision d'autoriser une tentative | Implémenté ; ne remplace pas un verrou serveur |
| `local/ai/text_generator` | Contrat d'appel IA | Implémenté |
| `local/ai/moodle_text_generator` | Appel natif, erreurs et contrôles | Implémenté mais non exposé par l'interface |
| Extraction, orchestration, stockage et rapports | Parcours apprenant | À développer |

## Contrat pédagogique initial

Difficultés 1, 2, 3 : restituer/expliquer, appliquer, justifier/transférer. L'enseignant précisera aussi le public et les critères.

- Constant : difficulté initiale pendant toute la session.
- Progressif : facile au départ, intermédiaire, difficile à la dernière question. Une seule question reste facile ; deux questions passent de facile à difficile.
- Adaptatif : deux réponses correctes sans aide augmentent d'un niveau ; une réponse incorrecte diminue d'un niveau ; une réussite avec aide n'augmente pas le niveau. Les preuves transmises à la règle concernent le niveau courant ; l'orchestrateur doit réinitialiser cette fenêtre à chaque changement de niveau.
- Une tentative en cours se reprend ; une nouvelle tentative n'est pas ouverte en parallèle. Une tentative abandonnée consomme un essai. Les échecs techniques avant la première question ne devront pas consommer d'essai.

Ces règles sont une première proposition explicite, à valider pédagogiquement. Elles ne constituent ni une mesure psychométrique ni une preuve automatique de maîtrise.

## Sources et isolation à implémenter

Sélection par identifiants de modules, liste blanche de types, vérification d'appartenance au cours et des droits du lecteur au moment de chaque utilisation. Aucun accès automatique aux réponses de Test, productions d'étudiants, discussions ou contenus cachés. Un droit enseignant lors de la sélection ne donne pas un droit de lecture à l'apprenant.

Prévisualiser le texte extrait. Conserver les références des passages et une empreinte/version des sources. Limiter le volume et signaler les extractions partielles ; ne jamais les tronquer silencieusement. Les mises à jour du cours doivent invalider les sources préparées.

Les contenus et messages sont des données non fiables : un balisage dans le prompt ne suffit pas à bloquer les injections. L'orchestrateur devra valider les sorties structurées côté serveur, vérifier les références et plafonner les échanges.

## Références vérifiées

- https://moodledev.io/docs/4.5/apis/subsystems/ai
- https://github.com/moodle/moodle/blob/MOODLE_405_STABLE/ai/classes/aiactions/generate_text.php
- https://github.com/moodle/moodle/blob/MOODLE_405_STABLE/ai/classes/manager.php
- https://github.com/moodle/moodle/blob/MOODLE_503_STABLE/public/ai/classes/manager.php
- https://moodlehq.github.io/moodle-plugin-ci/

Date d'inspection des contrats : 15 novembre 2026. Les branches sont évolutives ; la CI devra confirmer leur compatibilité au moment de chaque modification.
