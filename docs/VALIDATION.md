# Vérifications du 15 novembre 2026

## Préparation enseignant 0.2.0-dev : 13 combinaisons réussies

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43749375941), sur le commit `1a61a3191d65aaa552ea29c39bdba10d0c566aff` de la [pull request n° 3](https://github.com/edunover/moodle-mod_aicoach/pull/3).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 53 tests, 135 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 53 tests, 139 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 53 tests, 139 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 53 tests, 139 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 53 tests, 139 assertions : OK |

Chaque environnement a réussi l’installation Moodle, l’analyse syntaxique PHP, Moodle Code Checker avec zéro avertissement autorisé, PHPDoc Checker avec zéro avertissement autorisé, la validation de la structure du plugin et PHPUnit. Base de données : PostgreSQL 17.12, runners Ubuntu 24.04.

La suite contient 53 méthodes de test réparties dans 12 fichiers, exécutées sur les 13 environnements : **689 exécutions de tests réussies**. PHPUnit 9.6.34 est utilisé avec Moodle 4.5 ; PHPUnit 11.5.55 avec Moodle 5.0 à 5.2 et PHPUnit 11.5.56 avec Moodle 5.3. Les résumés PHPUnit ne signalent ni échec, ni avertissement, ni notice, ni dépréciation. Les avertissements et tests risqués sont bloquants ; PHPUnit 11 affiche et bloque aussi les notices et dépréciations.

La matrice utilise les derniers correctifs disponibles et les branches stables Moodle. Les versions exactes ci-dessus sont celles observées dans cette exécution, pas un gel des dépendances pour les exécutions suivantes. Voir [la matrice et sa justification](TESTING.md).

## Portée des tests

- Paramètres, progression et limites de tentatives du socle.
- Adaptateur IA natif : identité, capacités, politique IA, contexte et erreurs du fournisseur.
- Sélection persistante des Pages/Livres, objectifs, limites et isolation entre cours.
- Extraction : ordre des chapitres, exclusion des chapitres masqués et de leurs sous-chapitres, droits du lecteur, restrictions d’accès, sources supprimées, vides ou volumineuses.
- Génération enseignant avec IA simulée : sources modifiées depuis la relecture, jetons expirés ou réutilisés, droits de génération, validation du JSON et de la citation.
- Formulaires Moodle : affichage réel, soumission et sélection vide.
- Migration du schéma initial, préservation des paramètres et déclaration de confidentialité.

Le test de suppression utilise l’API actuelle des actions de format à partir de Moodle 5.2 et l’API historique sur les versions précédentes. La migration `2026111501` est testée sur chaque combinaison.

## Exécuté localement

- Analyse syntaxique PHP 8.4.6 : 35 fichiers, aucune erreur.
- Contrôles autonomes des politiques : 13 vérifications réussies avec `php tools/smoke.php`.
- Lecture structurée XML, JSON et YAML : réussie.
- 75 clés de langue concordantes et ordonnées en français et en anglais.
- Inspection des contrats natifs du gestionnaire IA, de la politique utilisateur et de la Privacy API.

Les tests Moodle avec base de données ont été exécutés sur GitHub Actions. L’environnement local ne dispose pas d’une installation Moodle de test ni d’un moteur Docker actif.

## Essais restant à réaliser

Le gestionnaire IA est simulé dans les tests ; **aucun appel OpenAI ni consommation de crédit API n’a eu lieu**. L’URL et l’accès à l’instance Moodle 5.3 préparée par le propriétaire restent nécessaires pour l’essai réel autorisé. La clé API reste dans Moodle.

L’interface complète doit encore être parcourue sur cette instance, puis les questions générées relues pour leur pertinence pédagogique. [Procédure d’essai enseignant](TEACHER_PREVIEW.md).

Le parcours apprenant, les sessions persistantes, le bilan, la conservation des échanges, la sauvegarde/restauration et l’achèvement restent à développer et à tester. Ces résultats ne constituent pas une validation de production du coach complet.

## Historique et dépôt

Dépôt privé : [edunover/moodle-mod_aicoach](https://github.com/edunover/moodle-mod_aicoach).

Le socle précédent avait réussi 25 tests par combinaison dans [l’exécution 43744314659](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43744314659), commit `a3eb2d2546f6cded2540004de70afc409f2aecea`, [pull request n° 2](https://github.com/edunover/moodle-mod_aicoach/pull/2).

Ce rapport et les mises à jour des documents de tests et de feuille de route sont ajoutés après l’exécution de référence. Ils ne modifient ni le code testé ni le workflow.
