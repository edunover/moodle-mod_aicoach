# Vérifications du 15 novembre 2026

## Préparation enseignant 0.2.0-dev — validation en cours

53 tests sont préparés. La syntaxe des 35 fichiers PHP et les formats XML/JSON/YAML ont été contrôlés localement. La matrice Moodle complète doit encore confirmer cette nouvelle tranche. Les résultats ci-dessous concernent le socle précédent.


## GitHub Actions : 13 combinaisons réussies

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43744314659), sur le commit `a3eb2d2546f6cded2540004de70afc409f2aecea`.

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 25 tests, 56 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 25 tests, 57 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 25 tests, 57 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 25 tests, 57 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 25 tests, 57 assertions : OK |

Chaque environnement a réussi l'installation Moodle, l'analyse syntaxique PHP, Moodle Code Checker avec zéro avertissement autorisé, PHPDoc Checker avec zéro avertissement autorisé, la validation de la structure du plugin et PHPUnit. Base de données : PostgreSQL 17.12, runners Ubuntu 24.04.

La suite contient 25 méthodes de test réparties dans 6 fichiers, exécutées sur les 13 environnements : **325 exécutions de tests réussies**. PHPUnit 9.6.34 est utilisé avec Moodle 4.5 ; PHPUnit 11.5.55 avec Moodle 5.0 à 5.2 et PHPUnit 11.5.56 avec Moodle 5.3. Les résumés PHPUnit ne signalent ni échec ni dépréciation.

La matrice utilise les derniers correctifs disponibles et les branches stables Moodle. Les versions exactes ci-dessus sont celles observées dans cette exécution, pas un gel des dépendances pour les exécutions suivantes. Voir [la matrice et sa justification](TESTING.md).

## Exécuté localement

- Analyse syntaxique PHP 8.4.6 : 23 fichiers, aucune erreur.
- Contrôles autonomes des politiques : 13 vérifications réussies avec `php tools/smoke.php`.
- Lecture structurée XML, JSON et YAML, contrôle des 13 combinaisons : réussis.
- Vérification des annotations et attributs de couverture des 6 classes de test par réflexion PHP.
- Inspection des contrats natifs `generate_text`, de sa réponse et du gestionnaire IA dans le code Moodle 4.5 et 5.3.

Les tests Moodle avec base de données ont été exécutés sur GitHub Actions. L'environnement local ne dispose pas d'une installation Moodle de test ni d'un moteur Docker actif.

## Portée de la validation

Les tests couvrent le socle : validation des paramètres, politiques de progression et de tentatives, cycle de vie en base de données, inventaire limité au cours et contrôles de l'adaptateur IA natif. Le gestionnaire IA est simulé ; aucun appel OpenAI ni consommation de crédit API n'a eu lieu.

La sélection/extraction des sources, le dialogue, les sessions persistantes, le bilan et la conservation des échanges restent à développer. Les essais d'interface, de mise à jour, de sauvegarde/restauration et les essais pédagogiques avec un fournisseur réel restent à réaliser. Ces résultats ne constituent donc pas une validation de production du coach complet.

## État GitHub

Dépôt privé : [edunover/moodle-mod_aicoach](https://github.com/edunover/moodle-mod_aicoach). Les modifications et leur validation sont regroupées dans la [pull request n° 2](https://github.com/edunover/moodle-mod_aicoach/pull/2).

Ce rapport et l'état de la feuille de route sont ajoutés après l'exécution de référence ; ils ne modifient ni le code testé ni le workflow.
