# Vérifications du 16 novembre 2026

## Correctif de préparation enseignant 0.2.1-dev : 13 combinaisons réussies

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43865687427), sur le commit `47b5ea6edb54f3f2baf64869fe3b09818c618a82` de la [pull request n° 4](https://github.com/edunover/moodle-mod_aicoach/pull/4).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 59 tests, 153 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 59 tests, 157 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 59 tests, 157 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 59 tests, 157 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 59 tests, 157 assertions : OK |

Chaque environnement a réussi l’installation Moodle, l’analyse syntaxique PHP, Moodle Code Checker avec zéro avertissement autorisé, PHPDoc Checker avec zéro avertissement autorisé, la validation de la structure du plugin et PHPUnit. Base de données : PostgreSQL 17.12, runners Ubuntu 24.04.

La suite contient 59 méthodes de test réparties dans 13 fichiers, exécutées sur les 13 environnements : **767 exécutions de tests réussies**. PHPUnit 9.6.34 est utilisé avec Moodle 4.5 ; PHPUnit 11.5.55 avec Moodle 5.0 à 5.2 et PHPUnit 11.5.56 avec Moodle 5.3. Les résumés PHPUnit ne signalent ni échec, ni avertissement, ni notice, ni dépréciation. Les avertissements et tests risqués sont bloquants ; PHPUnit 11 affiche et bloque aussi les notices et dépréciations.

La matrice utilise les derniers correctifs disponibles et les branches stables Moodle. Les versions exactes ci-dessus sont celles observées dans cette exécution, pas un gel des dépendances pour les exécutions suivantes. Voir [la matrice et sa justification](TESTING.md).

## Défaut corrigé

L’écran de préparation pouvait rappeler `require_login($courseid)` après l’initialisation du thème par le rendu. Moodle refusait alors de réaffecter le cours à la page et levait « The theme has already been set up ».

Le contrôleur effectue la connexion au cours et au module avant le rendu. Les vérifications répétées d’authentification, d’accès au cours, de disponibilité et de capacités ne changent plus le cours ni le thème de la page. Le jeton de génération est préparé avant l’en-tête. La version `2026111600` ne change pas le schéma des données.

Six nouveaux tests forcent l’initialisation réelle du thème : formulaire sans sélection, sauvegarde et extraction d’une Page et d’un Livre, prévisualisation via l’adaptateur IA natif avec gestionnaire simulé, puis refus des accès anonyme, non inscrit, suspendu et à un cours masqué. Le cours, le contexte et le thème sont vérifiés après les opérations autorisées.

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

- Analyse syntaxique PHP 8.4.6 : 37 fichiers, aucune erreur.
- Contrôles autonomes des politiques : 13 vérifications réussies avec `php tools/smoke.php`.
- Lecture structurée XML, JSON et YAML : réussie.
- 75 clés de langue concordantes et ordonnées en français et en anglais.
- Inspection des contrats natifs du gestionnaire IA, de la politique utilisateur et de la Privacy API.

Les tests Moodle avec base de données ont été exécutés sur GitHub Actions. L’environnement local ne dispose pas d’une installation Moodle de test ni d’un moteur Docker actif.

## Essais restant à réaliser

Le gestionnaire IA est simulé dans les tests ; **aucun appel OpenAI ni consommation de crédit API n’a eu lieu**. L’URL et l’accès à l’instance Moodle 5.3 préparée par le propriétaire restent nécessaires pour l’essai réel autorisé. La clé API reste dans Moodle.

Le propriétaire a commencé les essais manuels sur Moodle 5.3 et signalé le défaut traité ici. Le correctif doit encore être retesté sur son instance, puis les questions générées relues pour leur pertinence pédagogique. [Procédure d’essai enseignant](TEACHER_PREVIEW.md).

Le parcours apprenant, les sessions persistantes, le bilan, la conservation des échanges, la sauvegarde/restauration et l’achèvement restent à développer et à tester. Ces résultats ne constituent pas une validation de production du coach complet.

## Historique et dépôt

Dépôt privé : [edunover/moodle-mod_aicoach](https://github.com/edunover/moodle-mod_aicoach).

La préparation enseignant `0.2.0-dev` avait réussi 53 tests par combinaison dans [l’exécution 43749375941](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43749375941), sans couvrir l’ordre d’initialisation du thème corrigé ici.

Le socle précédent avait réussi 25 tests par combinaison dans [l’exécution 43744314659](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43744314659), commit `a3eb2d2546f6cded2540004de70afc409f2aecea`, [pull request n° 2](https://github.com/edunover/moodle-mod_aicoach/pull/2).

Ce rapport est mis à jour après l’exécution de référence. Ils ne modifient ni le code testé ni le workflow.
