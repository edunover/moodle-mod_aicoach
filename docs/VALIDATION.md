# Vérifications du 16 novembre 2026

## Diagnostics 0.2.3-dev : validation en cours

La version `2026111602` ajoute des diagnostics aux erreurs de validation et du gestionnaire natif et conserve les exceptions dans la page de préparation. Les contrôles de format et de citation restent stricts. Le retour `{}` a un message distinct. Le champ des objectifs est retiré des paramètres de l’activité et reste dans la préparation des sources, avec un test de préservation des objectifs lors de la modification des autres paramètres.

Vérifications locales : 39 fichiers PHP sans erreur de syntaxe, 89 clés FR/EN concordantes, 13 contrôles autonomes réussis. La transcription de la réponse Astra fournie en capture est acceptée par les parseurs 0.2.2 et 0.2.3. Les octets réellement reçus sur le site ne sont pas disponibles : la cause de son rejet reste inconnue. La matrice CI doit encore être exécutée sur ce code. Aucun appel IA réel n’a été effectué pour cette modification.

## Messages IA et citations 0.2.2-dev : 13 combinaisons réussies

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43870589501), sur le commit `b0e14ce2fa5347e7d75be05344307a03d32e4c01` de la [pull request n° 5](https://github.com/edunover/moodle-mod_aicoach/pull/5).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 67 tests, 250 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 67 tests, 254 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 67 tests, 254 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 67 tests, 254 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 67 tests, 254 assertions : OK |

Chaque environnement a réussi l’installation Moodle, l’analyse syntaxique PHP, Moodle Code Checker avec zéro avertissement autorisé, PHPDoc Checker avec zéro avertissement autorisé, la validation de la structure du plugin et PHPUnit. Base de données : PostgreSQL 17.12, runners Ubuntu 24.04.

La suite contient 67 méthodes de test réparties dans 13 fichiers, exécutées sur les 13 environnements : **871 exécutions de tests réussies**. PHPUnit 9.6.34 est utilisé avec Moodle 4.5 ; PHPUnit 11.5.55 avec Moodle 5.0 à 5.2 et PHPUnit 11.5.56 avec Moodle 5.3. Les résumés PHPUnit ne signalent ni échec, ni avertissement, ni notice, ni dépréciation. Les avertissements et tests risqués sont bloquants ; PHPUnit 11 affiche et bloque aussi les notices et dépréciations.

La matrice utilise les derniers correctifs disponibles et les branches stables Moodle. Les versions exactes ci-dessus sont celles observées dans cette exécution, pas un gel des dépendances pour les exécutions suivantes. Voir [la matrice et sa justification](TESTING.md).

## Défauts corrigés

Un échec de crédit API était remplacé par une invitation générique à réessayer. Les messages FR/EN distinguent désormais un crédit épuisé, un quota épuisé, une limitation temporaire, un refus d’authentification, un refus d’accès et les principales erreurs de configuration ou de service. Les détails bruts du fournisseur ne sont pas affichés. Moodle peut masquer la cause d’une erreur : une réponse 429 sans détail suffisant reste décrite comme une limite d’utilisation à vérifier.

Une réponse OpenAI réussie a ensuite été refusée parce que le modèle avait remplacé les sauts de paragraphe par des espaces dans une citation présente dans la source. Le contrôle tolère désormais les différences d’espacement Unicode et restitue l’extrait original. Les mots, accents, casse, ponctuation, continuité du passage et référence de source restent vérifiés. Le prompt précise que la citation doit rester dans la langue originale, même si la question est demandée dans une autre langue.

Les rejets distinguent une référence inconnue, une citation non conforme et une citation trop courte. Aucun nouvel appel IA automatique n’est déclenché après un échec. La version `2026111601` ne change pas le schéma des données.

Huit nouveaux tests couvrent le crédit, les quotas et limites ambiguës, les erreurs courantes, l’absence de divulgation de détails sensibles, les citations multilingues, la restauration des paragraphes et des espaces Unicode, et le rejet des modifications de contenu ou des assemblages de passages disjoints.

## Portée des tests

- Paramètres, progression et limites de tentatives du socle.
- Adaptateur IA natif : identité, capacités, politique IA, contexte et erreurs du fournisseur.
- Sélection persistante des Pages/Livres, objectifs, limites et isolation entre cours.
- Extraction : ordre des chapitres, exclusion des chapitres masqués et de leurs sous-chapitres, droits du lecteur, restrictions d’accès, sources supprimées, vides ou volumineuses.
- Génération enseignant avec IA simulée : sources modifiées depuis la relecture, jetons expirés ou réutilisés, droits de génération, validation du JSON et de la citation.
- Formulaires Moodle : affichage réel, soumission, sélection vide et services après initialisation du thème.
- Citations : différences d’espacement, restitution du texte original et refus des reformulations ou traductions.
- Erreurs du fournisseur : messages fixes et absence de divulgation de détails bruts.
- Migration du schéma initial, préservation des paramètres et déclaration de confidentialité.

Le test de suppression utilise l’API actuelle des actions de format à partir de Moodle 5.2 et l’API historique sur les versions précédentes. La migration `2026111501` est testée sur chaque combinaison.

## Exécuté localement

- Analyse syntaxique PHP 8.4.6 : 37 fichiers, aucune erreur.
- Contrôles autonomes des politiques : 13 vérifications réussies avec `php tools/smoke.php`.
- Reproduction locale de la citation signalée et de cinq variantes d’espacement Unicode : réussie.
- 88 clés de langue concordantes et ordonnées en français et en anglais.
- Inspection des contrats natifs du gestionnaire IA, de la politique utilisateur et de la Privacy API.

Les tests Moodle avec base de données ont été exécutés sur GitHub Actions. L’environnement local ne dispose pas d’une installation Moodle de test ni d’un moteur Docker actif.

## Essais restant à réaliser

Les tests automatisés utilisent un gestionnaire IA simulé et ne consomment aucun crédit API. Le propriétaire a fourni le rapport d’un appel OpenAI réel réussi sur Moodle 5.3 après résolution du manque de crédit. Cette réponse était refusée par l’ancien contrôle de citation ; le cas a été reproduit localement pour préparer ce correctif. La clé API reste dans Moodle.

Le propriétaire a ensuite confirmé, capture à l’appui, un nouvel essai réussi de la 0.2.2-dev sur Moodle 5.3 avec Astra : question, éléments de réponse, citation vérifiée et lien source sont affichés. Le premier rejet de format reste inexpliqué ; la 0.2.3-dev ajoute les diagnostics nécessaires s’il se reproduit. La pertinence pédagogique des questions reste à relire manuellement. [Procédure d’essai enseignant](TEACHER_PREVIEW.md).

Le parcours apprenant, les sessions persistantes, le bilan, la conservation des échanges, la sauvegarde/restauration et l’achèvement restent à développer et à tester. Ces résultats ne constituent pas une validation de production du coach complet.

## Historique et dépôt

Dépôt privé : [edunover/moodle-mod_aicoach](https://github.com/edunover/moodle-mod_aicoach).

La version `0.2.1-dev` avait réussi 59 tests par combinaison dans [l’exécution 43865687427](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43865687427), après correction de l’initialisation du thème. Ces tests sont conservés.

La préparation enseignant `0.2.0-dev` avait réussi 53 tests par combinaison dans [l’exécution 43749375941](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43749375941), sans couvrir l’ordre d’initialisation du thème corrigé ici.

Le socle précédent avait réussi 25 tests par combinaison dans [l’exécution 43744314659](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43744314659), commit `a3eb2d2546f6cded2540004de70afc409f2aecea`, [pull request n° 2](https://github.com/edunover/moodle-mod_aicoach/pull/2).

Ce rapport est mis à jour après l’exécution de référence. Il ne modifie ni le code testé ni le workflow.
