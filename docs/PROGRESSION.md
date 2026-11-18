# Progression des questions — 0.4.1-dev

Les trois modes sont reliés aux tentatives persistantes. La difficulté est calculée par le serveur,
puis transmise au fournisseur IA natif pour chaque question initiale. Le modèle choisit la formulation
et analyse la réponse ; il ne choisit pas lui-même le prochain niveau.

| Mode | Première question | Questions suivantes |
|---|---|---|
| Constante | Difficulté choisie par l’enseignant | Même niveau jusqu’à la fin |
| Du facile au difficile | Facile, indépendamment du réglage « Difficulté initiale » | Progression selon la position dans la série, jusqu’à difficile à la dernière question |
| Adaptative | Difficulté choisie par l’enseignant | Ajustement selon les résultats des questions initiales terminées |

Les niveaux portent sur la tâche : **1** restituer/expliquer, **2** appliquer, **3** justifier/transférer.
Le profil de langage reste indépendant. La prévisualisation enseignant utilise le niveau de la première question.

## Mode du facile au difficile

Pour une série de N > 1 questions, la question de rang r reçoit le niveau `1 + floor(2 × (r − 1) / (N − 1))`.
Cette règle déjà présente dans la politique pure est maintenant utilisée dans les sessions.

| Nombre de questions | Niveaux successifs |
|---|---|
| 1 | 1 |
| 2 | 1, 3 |
| 3 | 1, 2, 3 |
| 10 | 1, 1, 1, 1, 1, 2, 2, 2, 2, 3 |

Les réponses ne modifient pas cette progression. Une série de deux questions ne passe pas par le niveau moyen.

## Mode adaptatif

- Deux questions initiales consécutives réussies sans relance **au même niveau** : monter d’un niveau, maximum 3.
- Compréhension encore partielle ou incorrecte à l’épuisement des relances : baisser d’un niveau, minimum 1.
- Réussite après une ou plusieurs relances : conserver le niveau. Cette réussite ne compte pas dans la série sans aide.
- Question non évaluée : conserver le niveau et interrompre la série de réussites. Un incident technique ne compte pas comme un échec.
- Changement de niveau : repartir avec une nouvelle série de réussites. Des résultats obtenus avant ce changement ne sont pas réutilisés.

Une relance ne constitue jamais une nouvelle question initiale. Sa difficulté enregistrée reste celle de la question en cours.
Avec zéro relance autorisée, la première réponse clôt la question et peut déterminer une baisse pour la suivante.
Une réponse partielle avant l’épuisement des relances ne fait pas encore baisser le niveau.

## Reprise, incidents et historique

Le niveau et le compteur n’avancent qu’après l’acceptation de la question suivante. Les générations de remplacement
reçoivent toutes le même niveau proposé. Une panne du fournisseur conserve le dernier niveau réellement présenté ;
une nouvelle soumission valide recalcule la même proposition à partir des résultats persistants.
Les révisions et le verrou utilisateur/activité empêchent une double soumission de provoquer une double progression.

La version ne modifie pas le schéma de la base. Les tentatives constantes existantes gardent leur empreinte et leur niveau.
La difficulté initiale, le mode et le nombre de questions sont fixés pour la tentative. Modifier ces paramètres
bloque sa poursuite et demande une nouvelle tentative ; changer uniquement le profil de langage reste possible.
Il n’est pas nécessaire de réenregistrer les sources pour qu’une nouvelle tentative applique les paramètres enregistrés.

Le rapport enseignant conserve le mode et la **difficulté initiale réellement appliquée** (facile en mode progressif).
Le détail et une nouvelle dernière colonne CSV, « Difficulté de la question », indiquent le niveau de chaque question.
Cette valeur est conservée dans le bilan, même si le dialogue est supprimé en mode Bilan. Une ancienne synthèse
sans cette valeur affiche « Non enregistré ». Les règles de conservation, de purge, de groupes et d’accès restent appliquées.

## Tests ajoutés : entrées et résultats attendus

Les appels IA sont simulés ; aucun crédit API n’est utilisé. Les tests de session vérifient le niveau présent dans
le vrai prompt, la base et les bilans après les actions du parcours, pas seulement le calcul isolé.

| Test PHPUnit | Entrées principales | Résultats attendus |
|---|---|---|
| `sessions_test::test_progression_modes_reach_prompts_and_retained_summaries` | Constante aux niveaux 1/2/3 ; progressive sur 1/2/3/10 questions ; adaptative débutant à 1/2/3 ; réponses correctes sans aide | Constante inchangée ; séries progressives du tableau ; adaptative 1,1,2,2,3,3 ou 2,2,3,3 ou 3,3,3. Niveau dans les prompts, reprise, base, bilan et rapport ; suppression du dialogue en mode Bilan |
| `sessions_test::test_adaptive_progression_counts_root_questions_not_followups` | Départ 2 ; réussite aidée, deux réussites sans aide, question non résolue après deux relances, puis réussites | Niveaux 2,2,2,3,2,2 ; aucune variation pendant les relances ; aide distinguée dans le bilan ; série réinitialisée après chaque changement |
| `sessions_test::test_unsolved_questions_lower_adaptive_level_within_bounds` | Départ 3 ; zéro relance ; réponses partielles puis cas incorrectes | Niveaux 3,2,1,1 ; résultats « à retravailler » ; jamais de niveau 0 |
| `sessions_test::test_adaptive_technical_skip_is_neutral` | Réussite au niveau 2 ou échec au niveau 3, puis trois analyses invalides, puis réussites | Maintien à 2 lors du passage automatique ; résultat non évalué ; pas de répétition de la baisse précédente ; deux nouvelles réussites nécessaires pour monter à 3 |
| `sessions_test::test_progression_commits_only_with_an_accepted_question` | Deux réussites au niveau 1 ; panne de crédit ; deux questions invalides puis une valide ; ancienne révision resoumise | Niveau enregistré 1 après panne, puis 2 ; remplacements demandés au niveau 2 ; ancien formulaire refusé sans appel ; question suivante encore au niveau 2 |
| `sessions_test::test_interrupted_generation_preserves_last_delivered_level` | Progressive sur deux questions ; première facile réussie ; trois générations suivantes invalides | Tentative interrompue ; niveau enregistré 1 ; bilan d’une seule question ; niveau 3 non enregistré |
| `sessions_test::test_progression_settings_are_frozen_for_the_attempt` | Chaque mode ; modification de la difficulté ou du mode après démarrage | `sessionchanged` avant tout appel IA |
| `question_preview_test::test_preview_matches_starting_difficulty_for_each_progression` | Réglage difficulté 3 ; chaque mode | Prompt de prévisualisation : 3 en constante/adaptative, 1 en progressive |
| `question_preview_test::test_changed_progression_invalidates_preview` | Prévisualisation constante à 1, puis passage adaptatif à 1 | Ancien jeton refusé avec `stalesources`, sans appel IA |
| `reports_test::test_question_difficulty_in_report_and_csv` | Tentative adaptative débutant à 2 ; question à 3 ; Bilan et conservation complète | Difficulté initiale moyenne et difficulté de question élevée distinctes ; colonne CSV ajoutée en fin |
| `reports_test::test_legacy_summary_difficulty_remains_unknown` | Bilan ancien sans niveau de question ; activité actuellement à 3 | « Non enregistré » dans le détail et le CSV, sans inventer de niveau historique |

Les tests antérieurs de `progression_policy_test` couvrent aussi les bornes, les preuves invalides et le refus de calcul
au-delà de la dernière question. La matrice et les résultats réellement exécutés figurent dans [VALIDATION.md](VALIDATION.md).

## Essai manuel conseillé

1. Mettre à jour le plugin, enregistrer une activité avec des sources déjà préparées et une progression du facile au difficile.
2. Choisir trois questions et une difficulté initiale difficile. La prévisualisation et la première question doivent être faciles ;
   le rapport doit ensuite indiquer facile, moyen, difficile.
3. Ouvrir une nouvelle tentative adaptative de six questions, départ facile. Réussir les deux premières sans aide :
   la troisième doit viser l’application. Réussir avec aide : le niveau doit être maintenu.
4. Épuiser les relances sur une question : la suivante doit baisser d’un niveau. Recharger entre deux actions pour vérifier la reprise.
5. Consulter le détail enseignant et le CSV. Vérifier le niveau de chaque question et sa distinction avec la difficulté initiale.

Les tests automatisés vérifient les décisions et les données envoyées. La difficulté pédagogique réellement produite
et la justesse de l’analyse nécessitent encore une relecture avec le fournisseur et les contenus du cours.


Depuis 0.4.3, une précision neutre sur le contexte ne compte pas comme une aide ni comme une réponse évaluée.
Les repères pédagogiques facultatifs indiquent les niveaux prévus et appliqués aux enseignants.
Voir [les détails et tests](CLARIFICATIONS_ET_REPERES.md).
