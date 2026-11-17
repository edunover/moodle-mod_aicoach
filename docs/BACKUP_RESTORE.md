# Sauvegarde et restauration — 0.4.0-dev

Le plugin utilise la sauvegarde native Moodle (.mbz), la restauration, **Réutilisation de cours → Importer** et la duplication d’activité.
Ce premier jalon transporte la configuration pédagogique. Il ne constitue pas une sauvegarde complète
des données d’apprentissage du coach.

## Données incluses

Nom de l’activité et du coach, description et fichiers associés, objectifs, limites de tentatives,
nombre de questions, difficulté, progression, profil de langage, relances, politique et durée de conservation,
condition d’achèvement. Les références des sources comportent leur identifiant d’origine, titre et type.
Les paramètres de fournisseur IA, clés API, styles et défauts administratifs appartiennent au site et ne sont pas exportés.

Le contenu des Pages, Livres et Fichiers PDF est transporté par leurs propres sauvegardes Moodle.
Il faut donc les sélectionner avec le coach pour changer de cours ou de site.
Les extraits préparés et les réponses IA de prévisualisation ne sont pas copiés : les sources sont relues après restauration.

Les tentatives, dialogues, bilans individuels, journaux de l’activité et états d’achèvement des élèves sont exclus.
L’option native « données utilisateurs » du coach est verrouillée sur Non, même si elle est activée pour le cours.
Les données des autres activités suivent leurs propres réglages. Le critère d’achèvement du coach est conservé,
mais aucun élève ne reçoit un achèvement hérité sans la tentative qui le justifierait.

## Traitement des sources

| Situation | Comportement |
|---|---|
| Coach et sources restaurés ensemble | Réassociation par les correspondances d’identifiants établies par Moodle, après toutes les activités. |
| Coach seul dupliqué dans le même cours et sur le même site | Réutilisation des sources présentes dans ce cours. |
| Coach seul restauré dans un autre cours ou site | Sources manquantes signalées ; utilisation par les élèves bloquée. |
| Une partie des sources restaurée | Liens valides conservés ; autres sources à revoir par l’enseignant. |
| Ressource de même titre déjà présente ailleurs | Aucune association automatique par titre ou ancien identifiant. |
| Source supprimée, mauvais type ou PDF principal absent | Source à revoir ; aucune référence active invalide créée. |
| Nouvelle copie d’un coach déjà en attente de révision | Les noms des sources manquantes restent signalés ; les anciens identifiants non résolus ne sont pas réutilisés. |

Après une restauration incomplète, ouvrir **Préparer les sources et prévisualiser une question**.
Les noms des sources manquantes apparaissent au-dessus du formulaire. Choisir les sources de remplacement
ou conserver uniquement celles retrouvées, puis **Enregistrer et prévisualiser la source d’information**.
Seul un enseignant autorisé à gérer les activités peut lever ce blocage. Enregistrer une sélection vide
reste possible, mais le coach ne peut pas démarrer sans source.

Les restrictions d’accès aux ressources sont toujours réévaluées pour chaque apprenant.
Une restauration réussie ne contourne ni une activité masquée, ni les droits du cours.
Aucun appel IA n’est effectué pendant la sauvegarde ou la restauration.

## Tests automatisés ajoutés

| Test | Entrées | Résultat attendu |
|---|---|---|
| `test_full_course_restores_configuration_and_later_sources` | Coach placé avant Page, Livre, PDF ; paramètres non par défaut ; fichier et lien dans la description. | Trois nouveaux identifiants dans le cours cible ; textes lisibles ; paramètres et fichier identiques ; lien réécrit ; règle d’achèvement conservée. |
| `test_same_course_duplicate_keeps_existing_sources` | Sauvegarde du coach seul, restauration dans son cours d’origine. | Nouvelle activité, trois références originales conservées, aucune révision requise. |
| `test_other_course_requires_review_and_blocks_learner` | Coach seul dans un autre cours avec une Page de même titre ; accès élève puis enseignant. | Aucune association supposée ; trois noms signalés ; élève et prévisualisation bloqués ; sélection enregistrée par l’enseignant réouvre le coach. |
| `test_partial_restore_keeps_valid_sources_and_missing_labels` | Page décochée lors de la sauvegarde, puis dans un second cas lors de la restauration. | Livre et PDF associés ; Page signalée ; réconciliation répétée sans perte ; validation de la sélection restante réouvre le coach. |
| `test_unresolved_copy_cannot_reconnect_old_foreign_ids` | Coach restauré seul ailleurs, puis dupliqué dans ce nouveau cours. | Aucun ancien identifiant étranger réactivé ; mêmes sources à revoir. |
| `test_learner_data_and_completion_states_are_not_restored` | Tentative terminée, bilan et achèvement natif ; sauvegarde du cours avec utilisateurs. | Paramètres restaurés, aucune tentative ni état d’achèvement pour le nouveau coach ; données originales intactes ; achèvement des autres activités conservé. |
| `test_invalid_mappings_and_deleted_sources_remain_pending` | Correspondances vers autre cours, mauvais type, ID inexistant, coach, PDF sans fichier, Page en suppression. | Aucune source active ; une source à revoir par cas. |
| `test_native_course_import_with_and_without_sources` | Import natif dans un cours existant avec une Page de même titre ; coach avec sources puis coach seul. | Coach présent dans le plan ; trois ressources importées et associées dans le premier cas ; trois sources à revoir dans le second. |
| `test_foreign_site_does_not_reuse_coincidental_source_ids` | Identifiant d’origine égal à celui d’une Page locale, aucune correspondance native et site différent. | Aucun lien créé malgré la coïncidence numérique ; source à revoir. |
| `test_malformed_review_metadata_stays_blocked` | JSON invalide ou listes remplacées par une chaîne/un nombre. | Blocage conservé, aucune activation implicite. |
| `test_restore_upgrade_preserves_existing_configuration` | Schéma 0.3.9 avec sélection et règle d’achèvement. | Nouveau champ vide ; configuration et sélection inchangées. |

## Essais manuels

1. Installer le ZIP sur une instance de test et vérifier qu’un coach existant reste utilisable.
2. Sauvegarder un cours avec son coach, une Page, un Livre et un PDF sélectionnés. Restaurer dans un nouveau cours.
   Vérifier les liens des sources, leurs extraits, le nom du coach, les paramètres et la condition d’achèvement.
3. Dupliquer uniquement le coach dans le même cours : les sources doivent rester sélectionnées.
4. Restaurer uniquement le coach dans un autre cours : l’enseignant doit voir les sources à revoir ;
   l’élève ne doit pas pouvoir ouvrir le dialogue, y compris par URL directe.
5. Sélectionner une source locale de remplacement, enregistrer et vérifier la réouverture côté élève.
6. Répéter avec une seule source omise. Les autres doivent rester sélectionnées.
7. Effectuer un transfert entre deux sites : un numéro d’activité identique sur le site cible ne doit pas suffire à créer un lien.
8. Tester la restauration sans utilisateurs puis avec les utilisateurs du cours : aucun historique ni achèvement d’élève du coach ne doit être restauré.

9. Dans **Réutilisation de cours → Importer**, vérifier que le coach apparaît, le cocher avec ses ressources et importer dans un cours existant. Vérifier la sélection et les extraits.
