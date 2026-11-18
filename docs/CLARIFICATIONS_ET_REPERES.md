# 0.4.3-dev — demandes de précision et repères pédagogiques

## Comportement attendu

Une demande de précision sur le contexte ne constitue pas, à elle seule, une preuve de mauvaise compréhension.
Le coach répond concrètement dans son message, puis reprend la question en cours. Il peut préciser un scénario
hypothétique cohérent avec les sources, sans donner la solution ni le raisonnement à la place de l’apprenant.

Exemple :

- Coach : « Vous voulez présenter un petit contenu sur téléphone. Quel outil Moodle choisiriez-vous ? »
- Apprenant : « Un texte ? Une vidéo ? »
- Réponse attendue : « Imaginez un court texte présentant une formation, avec deux paragraphes.
  Quel outil Moodle choisiriez-vous pour le présenter sur téléphone ? »

Le prompt demande aussi de définir suffisamment le contexte dès la question initiale.
Si la demande révèle une conception erronée, porte sur la notion évaluée ou réclame le corrigé,
le coach conserve sa démarche socratique : approfondissement, reformulation ou indice.
La classification reste une décision du modèle. Les tests simulés vérifient son traitement par le plugin,
pas la pertinence sémantique de chaque réponse d’un fournisseur réel.

Le coach évalue uniquement la demande explicite de la question initiale. Si la question demande de nommer
un outil Moodle, « page » peut constituer une réponse complète. Il valide alors immédiatement, sans ajouter
une demande d’avantage ou de justification présente uniquement dans le corrigé privé. Une question demandant
explicitement un raisonnement continue à nécessiter ce raisonnement. Les objectifs supplémentaires appartiennent
à une nouvelle question initiale, avec son propre compteur. Le prompt ne doit pas créer de critères cachés.

Le contrat `move=clarify, assessment=notassessed` ne consomme pas de relance et ne modifie pas l’évaluation précédente,
le compteur de questions ou la progression. Il reste possible avec zéro relance autorisée ou après la dernière relance.
Une réussite précédée uniquement de précisions de contexte reste sans aide pédagogique.
Une aide déjà apportée reste comptabilisée. Une nouvelle question n’est jamais imposée par la clarification.
La citation interne reste vérifiée, et seul `clarify` autorise à reprendre la question à l’identique.

Le dialogue enregistré et affiché reste complet. Si le prompt dépasse sa limite de 60 000 octets,
seules les plus anciennes clarifications peuvent être omises de l’envoi au modèle.
Les réponses évaluées, le dernier exemple concret, le message en attente et la source restent conservés.
Si ces éléments indispensables dépassent encore la limite, la requête reste bloquée par la limite existante.

## Paramètre « Afficher les repères pédagogiques »

Case dans les paramètres de l’activité, sous « Progression des questions », désactivée par défaut.
L’activation et la désactivation prennent effet dès le prochain affichage, sans refaire la préparation des sources
ni interrompre une tentative. La sauvegarde/restauration conserve ce réglage. Les anciennes sauvegardes utilisent zéro.

Seuls les utilisateurs ayant `mod/aicoach:viewreports` voient les repères dans leur dialogue de test.
Les données de repérage ne sont pas envoyées dans la vue d’un étudiant, même si le réglage est actif.
Les enseignants peuvent ainsi tester sous leur propre compte ; le rôle étudiant conserve le chat habituel.

- Près de chaque question : difficulté effective, de 1 à 3, et profil de langage appliqué lors de sa génération.
- Après le résultat et l’explication éventuelle : maintien, hausse ou baisse, avec les niveaux et le mode de progression.
- Avant de générer la suivante : « Prochaine question prévue » ; après une génération acceptée : « Question suivante ».
- Dernière question : « Fin de tentative : aucune question suivante » ; aucune promotion fictive n’est annoncée.

Exemples : `Difficulté : 2/3 — Moyenne · Langage : Adulte` et
`Prochaine question prévue : niveau supérieur (2/3 → 3/3) · Progression : Adaptative`.
En progression constante ou progressive, la mention du mode évite d’attribuer le choix du niveau à la réponse.
Les décisions viennent de la même politique serveur que la génération, sans nouvel appel IA.
Le profil historique ne change pas lorsqu’un enseignant modifie le réglage ; les anciennes générations dont
le profil n’est pas enregistré indiquent « Non enregistré ».
Les bilans conservés suivent le même réglage d’affichage et la même politique de conservation.

## Tests ajoutés et complétés

| Test | Entrées / scénario | Résultat attendu |
| --- | --- | --- |
| `sessions_test::test_context_examples_do_not_spend_followups` | FR/NL/EN ; zéro relance ; deux demandes de contexte, puis réponse correcte | Toujours question 1 ; zéro relance ; pas d’évaluation prématurée ; réussite sans aide |
| `test_correct_short_answer_has_no_hidden_criteria` | Question de choix d’outil ; réponse « page » ; corrigé privé plus détaillé ; décision correcte simulée | Consigne contre les critères cachés dans le prompt ; question clôturée ; zéro relance ; réussite sans aide ; aucune deuxième question |
| `test_clarification_preserves_assessment_and_adaptive_evidence` | Niveau 2 adaptatif ; indice ; clarification à la limite ; réussite, puis deux réussites sans aide | Aide conservée ; difficultés 2, 2, 2, 3 |
| `test_clarification_retry_is_revision_safe` | Erreur fournisseur ; reprise ; ancien numéro de révision | Texte conservé une fois ; zéro relance consommée ; ancien formulaire rejeté sans appel IA |
| `test_clarification_contract_and_question_repeat` | Clarify neutre avec citation ; évaluations correct/partial/incorrect ; deux questions ; citation absente ; répétition avec hint | Seul le contrat neutre valide peut reprendre la question ; autres cas rejetés |
| `test_clarification_context_keeps_substantive_answers` | Une réponse évaluée, 40 précisions longues, message en attente | Prompt ≤ 60 000 octets ; réponse évaluée, dernier exemple et message courant présents ; historique original intact |
| `test_stop_after_clarification_is_not_assessed` | Précision seule puis arrêt | Tentative abandonnée ; zéro question évaluée ; bilan non évalué |
| `test_teaching_markers_are_staff_only_and_live` | Étudiant puis enseignant ; profil adulte → académique ; activation → désactivation | Aucun repère étudiant ; profils historiques corrects ; disparition immédiate sans invalider la tentative |
| `test_teaching_transition_matches_committed_progression` | Constant 2→2 ; progressif 1→3 ; adaptatif partiel 2→1 ; échec de génération puis reprise | Prévision conservée après échec ; niveau appliqué uniquement avec la suivante acceptée ; fin explicite |
| `test_teaching_adaptive_promotion_after_neutral_clarification` | Adaptatif niveau 2 ; précision neutre ; deux réussites sans aide | Aucune décision pendant la précision ; hausse prévue puis appliquée vers 3 |
| `test_teaching_markers_upgrade_defaults_off` | Migration depuis 0.4.2 ; réexécution avec valeur activée | Valeur initiale 0 ; réexécution conserve 1 |
| `conversation_test::test_teaching_markers_in_thread_and_summary` | Dialogue complet puis bilan seul | Repères lisibles dans les deux affichages ; pas de prochaine difficulté inventée en fin |
| `lib_test::test_lifecycle` (complété) | Création ; coche ; décoche | Valeurs persistées 0 → 1 → 0 |
| `backup_restore_test` (complété) | Activité avec repères activés | Réglage conservé dans l’activité restaurée |
| Chromium : repères après envoi et pied de page fixe | Écran 390×844 ; envoi puis suivante | Texte lisible sans débordement ; bouton au-dessus du bandeau ; actualisation sans rechargement |
| Chromium : dialogue ordinaire | Repères absents du contexte | Aucun élément de repérage dans le DOM |

## Essai manuel conseillé

1. Mettre à jour depuis 0.4.2 et activer les repères dans une activité de test.
2. Sous le compte enseignant, demander un exemple concret du contexte puis répondre réellement à la question.
   Vérifier que la précision est fournie et ne consomme aucune relance.
3. En adaptatif, obtenir deux réussites sans aide, puis une réponse insuffisante après épuisement des relances.
   Comparer les repères aux difficultés des questions suivantes et au rapport.
4. Modifier le profil de langage pendant la tentative : les nouvelles interventions prennent le nouveau profil,
   les anciennes conservent leur étiquette.
5. Se connecter comme étudiant : vérifier l’absence des repères. Désactiver puis réactiver la case sous le compte enseignant.
6. Répéter les échanges en français, néerlandais et anglais avec le fournisseur IA configuré.
