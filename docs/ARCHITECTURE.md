# Architecture — 0.4.0-dev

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
| `local/source_catalog` | Inventaire enseignant limité au cours | Implémenté, sélection Pages/Livres/PDF persistante |
| `local/progression_policy` | Règles constantes, progressives et adaptatives | Trois modes reliés aux sessions ; progression entre questions initiales, preuves persistantes |
| `local/attempt_policy` | Décision d'autoriser une tentative | Implémenté ; ne remplace pas un verrou serveur |
| `local/ai/text_generator` | Contrat d'appel IA | Implémenté |
| `local/ai/moodle_text_generator` | Appel natif, erreurs et contrôles | Utilisé par la prévisualisation et le dialogue |
| `source_selection`, `source_material`, `question_preview` | Préparation, extraction et question enseignant | Implémenté |
| `local/learner_access` | Droits actuels, sources et paramètres figés par empreinte | Implémenté |
| `local/session_ai` | Une question, puis analyse et choix de relance socratique | Implémenté ; sorties structurées et citation vérifiées |
| `local/sessions` | Verrou par utilisateur/activité, tentatives, révisions, reprise et bilan | Implémenté |
| `classes/privacy/provider`, `task/purge_history` | Export, suppression et durée de conservation | Implémenté |
| `session.php`, `local/conversation`, templates | Fil continu et saisie unique, formulaires POST et sesskey | Implémenté ; essais visuels à réaliser |
| `session.js` | Envoi sans navigation, remplacement du seul fil, clavier et focus | Amélioration progressive sans stockage navigateur |
| `local/teacher_report`, `report.php`, `export.php` | Rapports enseignant et CSV avec contrôle des droits | Implémenté |
| `completion/custom_completion` | Achèvement natif par tentative complète | Implémenté |
| `backup/moodle2`, `local/source_restore` | Paramètres, sources et réassociation après restauration/import | Implémenté ; données des apprenants exclues |

## Contrat pédagogique initial

Difficultés 1, 2, 3 : restituer/expliquer, appliquer, justifier/transférer. L'enseignant précisera aussi le public et les critères.

- Constant : difficulté initiale pendant toute la session.
- Progressif : facile au départ, intermédiaire, difficile à la dernière question. Une seule question reste facile ; deux questions passent de facile à difficile.
- Adaptatif : deux réponses correctes sans aide augmentent d'un niveau ; une réponse incorrecte diminue d'un niveau ; une réussite avec aide n'augmente pas le niveau. Les preuves transmises à la règle concernent le niveau courant ; l'orchestrateur doit réinitialiser cette fenêtre à chaque changement de niveau.
- Une tentative en cours se reprend ; une nouvelle tentative n'est pas ouverte en parallèle. Une tentative abandonnée consomme un essai. Les échecs techniques avant la première question ne consomment pas d'essai.

Les modes progressif et adaptatif sont définis par les règles pures, mais ne sont pas encore disponibles dans le parcours apprenant. Ces règles restent à valider pédagogiquement. Elles ne constituent ni une mesure psychométrique ni une preuve automatique de maîtrise.

## Sources et isolation

Sélection par identifiants de modules, liste blanche de types, vérification d'appartenance au cours et des droits du lecteur au moment de chaque utilisation. Aucun accès automatique aux réponses de Test, productions d'étudiants, discussions ou contenus cachés. Un droit enseignant lors de la sélection ne donne pas un droit de lecture à l'apprenant.

La préparation enseignant conserve les références des modules et reconstruit le texte à chaque affichage/appel. Une empreinte du texte, des objectifs, de la difficulté et de la langue invalide les prévisualisations périmées. Les limites de volume sont bloquantes, sans troncature. Un jeton de session personnel et à usage unique évite de répéter un appel après double soumission. Les sorties JSON sont bornées et la citation doit correspondre exactement à une source ; le lien est construit par Moodle. La pertinence pédagogique reste soumise à relecture humaine.

Les contenus et messages sont des données non fiables : un balisage dans le prompt ne suffit pas à bloquer les injections. L'orchestrateur valide les sorties structurées côté serveur, vérifie les références et plafonne les échanges.

## Références vérifiées

- https://moodledev.io/docs/4.5/apis/subsystems/ai
- https://github.com/moodle/moodle/blob/MOODLE_405_STABLE/ai/classes/aiactions/generate_text.php
- https://github.com/moodle/moodle/blob/MOODLE_405_STABLE/ai/classes/manager.php
- https://github.com/moodle/moodle/blob/MOODLE_503_STABLE/public/ai/classes/manager.php
- https://moodlehq.github.io/moodle-plugin-ci/

Date d'inspection des contrats : 15 novembre 2026. Les branches sont évolutives ; la CI devra confirmer leur compatibilité au moment de chaque modification.

PDF : `local/pdf_source` utilise l’API des fichiers Moodle et le lecteur isolé déclaré dans `thirdpartylibs.xml`.
Le contenu reste en mémoire pour la requête, sans corpus persistant. Les empreintes de fichiers participent au snapshot
mais ne sont pas transmises au fournisseur IA. Le lecteur n’ouvre ni URL ni alias de dépôt et ne traite pas les images/OCR.

Depuis 0.3.1, `maxfollowups` (0–10, défaut 3) est conservé sur l’activité et sur chaque tentative.
Le contrôle compare ce paramètre séparément de l’empreinte antérieure, afin de préserver la reprise des tentatives 0.3.0.
Les données affichées comprennent tous les échanges autorisés de la tentative, sans corrigés ni citations privées.
