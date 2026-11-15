# Tests

## PHPUnit Moodle

Les tests utilisent les classes de base Moodle et son générateur de données. Ne pas installer une version autonome de PHPUnit dans le plugin : la version doit correspondre à Moodle.

Dans une installation dédiée au développement, configurer `$CFG->phpunit_prefix` et `$CFG->phpunit_dataroot` selon la documentation Moodle, avec une base/dossier de test distincts. Exécuter `composer install` depuis la racine de développement Moodle puis initialiser PHPUnit.

Moodle 4.5, depuis la racine du dépôt Moodle :

```sh
php admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite mod_aicoach_testsuite
```

Moodle 5.3 avec le répertoire `public`, depuis la racine du dépôt Moodle :

```sh
php public/admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite mod_aicoach_testsuite
```

Ne jamais initialiser les tests sur une base de production. La documentation officielle de la version de Moodle reste la référence pour la configuration de l'environnement.

## Suite initiale

- Paramètres valides, manquants, hors limites et fractionnaires.
- Progression constante, progressive, adaptation avec/sans indices, bornes et fin de session.
- Limites de tentatives et reprise d'une tentative en cours.
- Création, modification et suppression d'une instance en base Moodle.
- Inventaire limité au cours et refus d'accès aux apprenants.
- Appel natif avec contexte/utilisateur/prompt exacts, politique IA, usurpation d'utilisateur, échec fournisseur et réponse vide.

Les tests du gestionnaire natif utilisent des mocks PHPUnit. Aucun secret ni compte fournisseur n'est requis. Les cas pédagogiques de `tests/fixtures/coaching_cases.json` sont des exemples synthétiques pour une future évaluation humaine : ils ne sont pas encore une suite de tests d'un modèle réel.

## CI

Le workflow GitHub installe PostgreSQL, PHP, Composer, Moodle, PHPUnit et Moodle Plugin CI. Il exécute lint PHP, règles de codage, contrôle PHPDoc, validation du plugin et PHPUnit. Les branches et versions de PHP sont une matrice cible ; elles ne valent pas preuve de compatibilité tant qu'un run n'est pas vert.

Les actions ont une version majeure explicite ; Dependabot suit leurs évolutions. Le résolveur installe une version 4.5.x ou ultérieure compatible de Moodle Plugin CI. Après le premier run réussi, figer la version/les empreintes si une reproductibilité stricte est requise.

## Vérification locale minimale

`php tools/smoke.php` vérifie les règles pures sans Moodle ni connexion réseau. Ce contrôle ne remplace pas PHPUnit, les tests de base de données, l'installation réelle ou les essais d'interface.

Références : https://moodledev.io/general/development/tools/phpunit et https://moodlehq.github.io/moodle-plugin-ci/.

## Essais réels autorisés

Le propriétaire a préparé une instance Moodle 5.3 avec un fournisseur OpenAI natif et a autorisé l'utilisation de son crédit API pour des essais ciblés. La clé reste dans la configuration Moodle. L'URL et l'accès à cette instance restent à fournir avant un essai connecté. Commencer avec des échanges courts et des contenus fictifs. Cette autorisation ne transforme pas la CI en tests payants.
