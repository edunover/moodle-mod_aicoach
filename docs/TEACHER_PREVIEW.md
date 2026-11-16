# Essai de la préparation enseignant — 0.2.2-dev

Utiliser une instance de test avec des contenus fictifs. Aucun essai réel n’est déclenché par l’installation, l’enregistrement de la sélection ou l’affichage du texte.

## Préparation

1. Installer ou mettre à jour `mod_aicoach`, puis terminer la mise à niveau Moodle.
2. Vérifier qu’un fournisseur du sous-système IA natif est activé pour la génération de texte dans ce contexte. La clé reste dans Moodle.
3. Dans un cours, créer une Page contenant quelques paragraphes et un Livre de deux chapitres. Ajouter également un chapitre masqué pour vérifier son exclusion.
4. Ajouter une activité Coach IA. Renseigner les objectifs pédagogiques et la difficulté initiale.

## Vérification du correctif 0.2.1-dev

Depuis `0.2.0-dev`, installer le nouveau ZIP comme mise à jour et terminer **Administration du site > Notifications**. Ne pas désinstaller le module : la sélection et les objectifs existants doivent rester présents.

Ouvrir la préparation une première fois sans source, puis sélectionner ensemble une Page et un Livre. Enregistrer, recharger l’écran et demander une question. Aucune erreur « The theme has already been set up » ne doit apparaître. Refaire l’essai avec la politique IA déjà acceptée pour vérifier l’affichage du bouton de génération.

## Parcours enseignant

1. Ouvrir l’activité, puis **Préparer les sources et prévisualiser une question**.
2. Cocher la Page et le Livre dans leurs sections. Les autres activités sont affichées sans case à cocher.
3. Cliquer sur **Enregistrer et prévisualiser le texte**. Déplier chaque passage et comparer son texte à la source.
4. Vérifier les objectifs enregistrés et le niveau de difficulté affichés. Les modifications du formulaire doivent être enregistrées avant la génération.
5. Lire et accepter la politique IA native si elle n’a pas encore été acceptée.
6. Cliquer sur **Générer une question à partir du texte vérifié**. Cette action peut consommer du crédit fournisseur.
7. Vérifier la pertinence de la question, des éléments de réponse et de la citation. Le lien de source doit ouvrir la Page ou le chapitre correspondant.

La question est une prévisualisation enseignant et n’est pas enregistrée par le module. Les journaux du sous-système IA et les règles du fournisseur s’appliquent. La vérification automatique de la citation ne garantit pas la pertinence pédagogique de la question.

## Messages d’erreur et citations — 0.2.2-dev

Un manque de crédit confirmé par le fournisseur indique désormais qu’un rechargement est nécessaire. Les quotas, limites temporaires, refus d’authentification et erreurs de configuration ont des messages distincts. Une réponse 429 sans détail reste décrite comme une limite d’utilisation à vérifier : le Coach ne peut pas retrouver une cause masquée par Moodle. Les détails techniques bruts ne sont jamais affichés dans l’activité.

Pour un cours multilingue, demander une question en français à partir d’une source anglaise. La question et les éléments de réponse doivent être en français, mais la citation affichée doit reprendre le texte anglais original. Une IA qui remplace un saut de paragraphe par un espace est désormais acceptée, avec restitution des sauts de paragraphe de la source. Le prompt l’indique explicitement. Une traduction ou une reformulation est toujours refusée.

Le rejet distingue maintenant une référence inconnue, une citation absente du texte après uniformisation des espaces et une citation de moins de cinq caractères. Pour analyser un rejet, consulter la réponse générée dans le rapport d’utilisation IA et comparer les champs `sourceid` et `quote` au texte transmis. La précision des nouveaux messages ne garantit pas que le modèle respectera toujours la consigne ; seuls les espaces et retours à la ligne peuvent différer. Le Coach restitue l’extrait original, sans accepter les reformulations, traductions ou assemblages de passages disjoints. Aucun nouvel appel payant automatique n’a été ajouté.

## Essais complémentaires

- Recharger la page après la génération ou soumettre à nouveau le même formulaire : le jeton déjà utilisé doit être refusé, sans nouvel appel IA.
- Modifier le texte de la Page dans un autre onglet après la prévisualisation, puis utiliser l’ancien bouton de génération : demander une nouvelle vérification sans appel IA.
- Supprimer une source sélectionnée : signaler la source indisponible, puis permettre l’enregistrement d’une nouvelle sélection.
- Se connecter comme étudiant : la préparation et la génération enseignant doivent être interdites, y compris par URL directe.
- Retirer à un enseignant le droit de lire la Page : refuser son extraction et sa génération.
- Utiliser une source vide, composée uniquement d’une image ou trop volumineuse : expliquer le problème sans troncature silencieuse.

## Limites de cette version

Maximum 20 sources, 100 passages et 40 000 octets de corpus sérialisé. Les chapitres masqués et leurs sous-chapitres sont toujours exclus. Les chapitres vides sont ignorés ; un Livre sans texte exploitable est refusé. Les fichiers, médias et pages externes ne sont pas téléchargés. Les filtres dynamiques ne sont pas exécutés ; vérifier notamment les contenus multilingues dans la prévisualisation.

La préparation utilise les droits de l’enseignant connecté. Elle ne constitue pas une autorisation de transmettre ces mêmes contenus à un apprenant. Le futur parcours apprenant devra utiliser ses propres droits à chaque requête.

## État des essais connectés

L’utilisation du crédit OpenAI pour des essais courts est autorisée. L’URL et l’accès à l’instance Moodle 5.3 restent nécessaires pour exécuter cette procédure sur le site préparé par le propriétaire. Aucun appel réel n’est annoncé comme vérifié tant que cet essai n’a pas eu lieu.
