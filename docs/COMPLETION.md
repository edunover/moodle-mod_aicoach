# Achèvement de l’activité — préparation 0.3.8-dev

## Réglage enseignant

Activer le suivi d’achèvement dans le cours, puis ouvrir **Paramètres → Achèvement d’activité** dans le coach.
Choisir le suivi automatique et cocher **Avoir terminé au moins une tentative**. Le libellé du choix de suivi
peut varier selon la version de Moodle. La case n’ajoute pas de note au carnet de notes.

Le suivi manuel et l’absence de suivi restent disponibles. La mise à jour du plugin n’active pas cette règle
sur les activités existantes. Les modifications après participation respectent le verrouillage et le
recalcul habituels de Moodle. Une tentative complète antérieure satisfait la règle lors de ce recalcul.

## Ce qui compte

| Situation | Condition satisfaite |
| --- | --- |
| Toutes les questions de la tentative sont terminées | Oui |
| Des réponses restent à retravailler après les relances autorisées | Oui, si la tentative est complète |
| Une seule question est terminée sur les dix prévues | Non |
| Une réponse ou une relance est en attente | Non |
| Arrêt volontaire, remplacement d’une tentative en cours ou expiration | Non |
| Échec technique entraînant l’état « interrompue » | Non |
| Une question non évaluée a été dépassée, puis la tentative est menée à son terme | Oui, si son état final est « terminée » |
| Une tentative complète est suivie d’un abandon ou d’une interruption | Oui, grâce à la tentative complète antérieure |
| Le nombre de questions est changé après une tentative complète | Oui : le nombre prévu pour cette tentative fait foi |
| Le dialogue et le bilan ont été purgés | Oui, les métadonnées de participation restent présentes |
| Une autre personne ou une autre activité a une tentative complète | Non |

Une interruption technique n’est pas convertie en réussite pédagogique ni en achèvement de participation.
Les réponses non évaluées restent identifiées dans le bilan. Cette règle constate une séance menée à son
terme ; elle ne mesure ni la qualité de l’effort ni la maîtrise des notions.

Le résultat est enregistré par l’API native de Moodle, et utilisable dans le suivi du cours et une restriction
d’accès conditionnée par l’achèvement du coach. Aucun appel IA supplémentaire n’est nécessaire.
L’achèvement reste soumis aux actions explicites de l’enseignant et aux mécanismes natifs de réinitialisation
ou de suppression des données. La purge ordinaire du dialogue n’est pas une réinitialisation du suivi.

## Essai manuel sur Moodle

1. Créer un coach à deux questions, une relance maximum, suivi automatique et condition cochée.
2. Se connecter comme étudiant. Vérifier l’indication de la condition dans le cours et l’état non achevé.
3. Répondre à la première question, y compris à une relance : l’activité reste non achevée.
4. Terminer les deux questions, éventuellement avec des notions à retravailler : vérifier l’état achevé
   dans le cours et dans le rapport d’achèvement de l’enseignant.
5. Restreindre une autre activité à l’achèvement du coach : vérifier qu’elle devient accessible.
6. Sur une autre activité identique, arrêter la tentative avant la fin : elle reste non achevée.
7. Refaire l’essai en conservation « aucune », puis « bilan » et « complète » : même résultat d’achèvement.
8. Démarrer puis arrêter une seconde tentative après une première complète : l’achèvement reste acquis.
9. Sur une activité en suivi manuel, terminer une tentative : Moodle conserve le choix manuel.
10. Mettre à jour une ancienne installation : vérifier que ses réglages d’achèvement restent inchangés.

## Tests automatisés ajoutés

| Test | Entrées | Résultat attendu |
| --- | --- | --- |
| `completion_test::test_attempt_states_and_question_count` | États active, abandoned, expired, interrupted ; completed avec 0/0, 9/10 ou 10/10 | Seul completed 10/10 satisfait la règle ; un abandon ultérieur et le passage du réglage courant à 20 questions ne l’annulent pas |
| `completion_test::test_owner_and_activity_scope` | Tentatives d’un autre étudiant ou d’un autre coach | Non achevé jusqu’à la présence d’une tentative complète pour le bon étudiant et le bon coach |
| `completion_test::test_cached_information_and_descriptions` | Suivi automatique, manuel, désactivé ; règle cochée/décochée | Métadonnées et descriptions natives cohérentes ; description du cours conservée |
| `completion_test::test_unknown_rule_is_rejected` | Identifiant de règle inconnu | Exception de programmation |
| `completion_test::test_native_recalculation_of_historical_completion` | Tentative complète sans dialogue ni bilan conservés | Recalcul natif : état achevé en base |
| `sessions_test::test_finished_attempt_updates_native_completion` | Bonne réponse ou réponse partielle ; aucune/bilan/complète ; zéro relance | Six scénarios : état achevé enregistré, aucun élément de note créé |
| `sessions_test::test_completion_waits_for_last_question` | Deux questions, dont une avec relance | État non achevé jusqu’à la fermeture de la dernière question |
| `sessions_test::test_stopped_or_interrupted_does_not_complete` | Arrêt volontaire, trois analyses invalides ou trois générations suivantes invalides | Tentative abandonnée/interrompue, activité non achevée |
| `sessions_test::test_completion_respects_native_tracking_choices` | Suivi désactivé ou manuel ; règle décochée ; suivi du cours désactivé | Aucun achèvement automatique écrit |
| `sessions_test::test_completion_survives_purge_and_later_attempt` | Tentative complète, purge après deux jours, nouvelle tentative arrêtée | Dialogue et bilan effacés, achèvement conservé même après recalcul |
| `mod_form_test::test_completion_form_default_and_existing_choice` | Nouvelle activité ; valeur existante 0 ou 1 | Case proposée cochée, valeur enregistrée respectée |
| `mod_form_test::test_completion_form_postprocessing` | Règle cochée/décochée, modes automatique/manuel/aucun, verrouillage ; champs simples ou suffixés | Zéro explicite si désactivation ; réglage verrouillé préservé ; suffixe respecté |
| `upgrade_test::test_completion_upgrade_does_not_enable_existing_activities` | Schéma 2026111704, activités avec trois modes de suivi | Champ ajouté à zéro, modes inchangés ; réexécution sans perte |

Les appels IA de ces tests sont simulés. Les résultats de la matrice Moodle/PHP sont consignés dans
[VALIDATION.md](VALIDATION.md) après exécution ; cette liste n’est pas une déclaration de réussite des tests.
