# Tests

## PHPUnit Moodle

Les tests utilisent les classes de base Moodle et son générateur de données. Ne pas installer une version autonome de PHPUnit dans le plugin : la version doit correspondre à Moodle.

Les classes de test déclarent leur couverture avec les annotations `@covers` et les attributs PHPUnit équivalents. Moodle 4.5 / PHPUnit 9 et son vérificateur lisent les annotations ; PHPUnit 11 privilégie les attributs. Les attributs précèdent le bloc PHPDoc pour garder ce dernier adjacent à la déclaration de classe, comme l'exige le vérificateur en mode Moodle 4.5. Conserver les deux déclarations synchronisées pendant la prise en charge de Moodle 4.5.

Dans une installation dédiée au développement, configurer `$CFG->phpunit_prefix` et `$CFG->phpunit_dataroot` selon la documentation Moodle, avec une base/dossier de test distincts. Exécuter `composer install` depuis la racine de développement Moodle puis initialiser PHPUnit.

Moodle 4.5 et 5.0, depuis la racine du dépôt Moodle :

```sh
php admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite mod_aicoach_testsuite
```

Moodle 5.1 à 5.3 avec le répertoire `public`, depuis la racine du dépôt Moodle :

```sh
php public/admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite mod_aicoach_testsuite
```

Ne jamais initialiser les tests sur une base de production. La documentation officielle de la version de Moodle reste la référence pour la configuration de l'environnement.

## Suite automatisée

- Sauvegarde/restauration de vrais MBZ et import natif entre cours : paramètres, Page/Livre/PDF,
  fichiers de description, réécriture des liens, sources omises, duplication dans le même cours,
  validation enseignant et exclusion des données des apprenants. [Entrées et sorties attendues](BACKUP_RESTORE.md).
- Dans Chromium : détails transparents du logo sous recoloration monochrome Moodle.

- Cinq styles dans le formulaire d’administration Moodle réel, préréglages distincts et ciblés sur le chat, CSS personnalisé conservé.
- Dans Chromium : CSS en lecture seule avec les palettes, changement de contenu à la sélection, conservation en mode
  Personnalisé et réouverture sans écrasement du CSS enregistré.

- Remplacement automatique des sorties invalides, limite de trois appels, contrôle renouvelé des accès et sources,
  absence de tentative consommée lors d’une interruption, poursuite après une analyse non évaluée.
- Notifications natives aux enseignants autorisés et administrateurs, exclusion des apprenants, comptes suspendus,
  enseignants d’autres cours et droits révoqués ; aucun message pour une activité supprimée.
- Traductions FR/NL/EN complètes avec les mêmes variables ; langue du dialogue transmise à la génération et à l’analyse.
- Explication affichée seulement après des relances infructueuses, sans assimilation à une compréhension démontrée.

- Messages de validation du dialogue : consigne d’administration seulement avec le droit de configuration du site,
  message pédagogique pour les étudiants et enseignants, étape courante conservée et aucun détail privé dans l’alerte.
- Paramètres valides, manquants, hors limites et fractionnaires.
- Six niveaux de langage : validation, stockage, sélecteur réel avec défaut administrateur (initialement 5), transmission aux trois prompts sans
  changement de difficulté, invalidation de l’ancienne prévisualisation, migration et modification en pleine tentative.
- Défaut du site : six valeurs autorisées, repli à 5 si absent/invalide, création avec le défaut courant ou un choix explicite,
  conservation des choix existants lors d’un changement du défaut ou d’une mise à jour sans champ de niveau.
- Progression constante, progressive, adaptation avec/sans indices, bornes et fin de session.
- Limites de tentatives et reprise d'une tentative en cours.
- Création, modification et suppression d'une instance en base Moodle.
- Inventaire limité au cours et refus d'accès aux apprenants.
- Appel natif avec contexte/utilisateur/prompt exacts, politique IA, usurpation d’utilisateur, échec fournisseur et réponse vide.
- Sélection persistante, isolation inter-cours, remplacement et nettoyage lors de la suppression.
- Extraction Page/Livre/PDF, chapitres masqués, restrictions de disponibilité, capacités, suppression de sources et limites de volume.
- Génération enseignant simulée, relecture après modification, jetons expirés ou réutilisés, référence/citation falsifiées et contrat JSON.
- Formulaires Moodle réels : affichage, soumission et erreur de sélection vide.
- Migration du schéma initial et de 0.2.5 vers les tentatives, sans perte des réglages ni des sources.
- Sessions socratiques : une question à la fois, choix des trois types de relance, réussite avec/sans aide, plafond de relances configurable de 0 à 10.
- Reprise, erreurs fournisseur, doubles soumissions, anciens formulaires, limites de tentatives et isolation des utilisateurs.
- Refus du format IA invalide, de la citation inventée et de plusieurs interrogations dans une réponse.
- Citation d’analyse rejetée : réponse conservée, aucune appréciation ni relance comptée, reprise manuelle sans doublon.
- Dialogue français et preuve anglaise : espaces normalisés acceptés, traduction, reformulation et collage refusés.
- Messages apprenant FR/EN selon l’étape (question/analyse), sans rapport d’administration ni diagnostic privé.
- Passage à la question suivante : génération échouée ou répétée refusée, puis reprise à la bonne position sans perte du fil.
- Conservation des dialogues/bilans, purge, export et suppression Privacy API limités aux utilisateurs concernés.

Les tests du gestionnaire natif utilisent des mocks PHPUnit. Aucun secret ni compte fournisseur n'est requis. Les cas pédagogiques de `tests/fixtures/coaching_cases.json` sont des exemples synthétiques pour une future évaluation humaine : ils ne sont pas encore une suite de tests d'un modèle réel.

## CI

Le workflow GitHub installe PostgreSQL, PHP, Composer, Moodle, PHPUnit et Moodle Plugin CI. Il exécute les contrôles de syntaxe PHP et JavaScript, les règles de codage, contrôle PHPDoc, validation du plugin et PHPUnit. Les branches et versions de PHP sont une matrice cible ; elles ne valent pas preuve de compatibilité tant qu'un run n'est pas vert.

| Branche Moodle | Versions PHP testées | Base |
| --- | --- | --- |
| `MOODLE_405_STABLE` (4.5 LTS) | 8.1, 8.2, 8.3 | PostgreSQL 17 |
| `MOODLE_500_STABLE` (5.0) | 8.2, 8.3, 8.4 | PostgreSQL 17 |
| `MOODLE_501_STABLE` (5.1) | 8.2, 8.3, 8.4 | PostgreSQL 17 |
| `MOODLE_502_STABLE` (5.2) | 8.3, 8.4 | PostgreSQL 17 |
| `MOODLE_503_STABLE` (5.3 LTS) | 8.3, 8.4 | PostgreSQL 17 |

Les 13 combinaisons couvrent toutes les versions mineures PHP officiellement compatibles avec chacune de ces branches Moodle. Le workflow installe le dernier correctif disponible de chaque version PHP et le dernier état de la branche Moodle correspondante. PHP 8.4 est pris en charge à partir de Moodle 5.0. PHP 8.5 reste en cours de prise en charge et n'entre pas dans cette matrice. Sources vérifiées le 15 novembre 2026 : [politique PHP](https://moodledev.io/general/development/policies/php) et prérequis Moodle [4.5](https://moodledev.io/general/releases/4.5), [5.0](https://moodledev.io/general/releases/5.0), [5.1](https://moodledev.io/general/releases/5.1), [5.2](https://moodledev.io/general/releases/5.2), [5.3](https://moodledev.io/general/releases/5.3).

Chaque combinaison exécute la suite entière. Un échec n'interrompt pas les autres combinaisons (`fail-fast: false`). Les contrôles restent indépendants après une installation réussie afin qu'un problème de style ne masque pas le résultat des tests.

PHPUnit échoue aussi en présence d’avertissements ou de tests risqués. Avec PHPUnit 11 (Moodle 5.x), les notices et dépréciations sont affichées et bloquantes. La suite utilise la nouvelle API de suppression des activités à partir de Moodle 5.2, avec l’API historique sur les versions précédentes.

Le workflow s'exécute sur les pull requests, les push vers `main` et sur déclenchement manuel. Les branches de travail sont testées par leur pull request, afin d'éviter deux exécutions identiques pour un même push.

Les actions ont une version majeure explicite ; Dependabot suit leurs évolutions. Le résolveur installe une version 4.5.x ou ultérieure compatible de Moodle Plugin CI. Après le premier run réussi, figer la version/les empreintes si une reproductibilité stricte est requise.

## Vérification locale minimale

`php tools/smoke.php` vérifie les règles pures sans Moodle ni connexion réseau. Ce contrôle ne remplace pas PHPUnit, les tests de base de données, l'installation réelle ou les essais d'interface.

Références : https://moodledev.io/general/development/tools/phpunit et https://moodlehq.github.io/moodle-plugin-ci/.

## Essais réels autorisés

Le propriétaire a préparé une instance Moodle 5.3 avec un fournisseur OpenAI natif et a autorisé l'utilisation de son crédit API pour des essais ciblés. La clé reste dans la configuration Moodle. L'URL et l'accès à cette instance restent à fournir avant un essai connecté. Commencer avec des échanges courts et des contenus fictifs. Cette autorisation ne transforme pas la CI en tests payants.

Les PDF de test sont de vrais documents générés en mémoire : tables xref, encodage WinAnsi, streams Flate ou non compressés,
plusieurs pages et images XObject. Les tests couvrent l’extraction accentuée, les numéros de page, les erreurs de lecture/chiffrement,
les bornes de taille/pages/texte/décompression/récursion, le fichier principal, les permissions, la suppression et les révisions.
Un test DOM vérifie que les cases de sélection restent imbriquées dans le panneau de préparation.

Les régressions d’encodage PDF utilisent une table ToUnicode volontairement incomplète, sans embarquer de document utilisateur.
Elles vérifient la préservation des accents, le marquage des glyphes illisibles, les avertissements par page,
le refus au-delà des seuils absolu et relatif, la restauration du réglage global mbstring et le contrôle des citations.

Les tests de présentation du fil vérifient l’ordre des échanges sur plusieurs questions, l’unicité de chaque commentaire,
le rendu échappé des messages et brouillons, la présence d’un seul champ obligatoire et de sesskey dans les formulaires,
et l’absence de nouvelle saisie pendant une analyse à réessayer. Les tests de session couvrent les limites 0 et 10,
la conservation du fil selon le mode choisi et la reprise d’une tentative 0.3.0 après migration.

## Tests du navigateur

Un job Chromium distinct des 13 combinaisons Moodle/PHP exécute `tests/browser` avec Node 22,
Playwright 1.56.1 et Mustache 4.2.0 (dépendances de développement uniquement).
Le serveur isolé charge les vrais gabarits, `session.js` et `styles.css`. Il simule le transport et l’IA :
envoi et révision, double soumission, raccourcis clavier, erreurs HTTP/authentification/contenu, réponse perdue après
acceptation, puis géométrie avec et sans bandeau fixe, bandeau double, mobile et réduction de la fenêtre.
Les scénarios « suivante » vérifient le POST, le compteur 1 → 2, le contenu actualisé, l’échec visible et la reprise explicite.

```sh
cd tests/browser
npm install --ignore-scripts --no-audit --no-fund
npx playwright install chromium
npm test
```

Les tests PHPUnit vérifient séparément les limites, l’atomicité et l’idempotence du remplacement d’une tentative,
la préservation après une panne IA et la présence du bouton selon le plafond. Aucun appel IA réel n’est nécessaire.
