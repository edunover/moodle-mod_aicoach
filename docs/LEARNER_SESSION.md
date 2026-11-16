# Premier parcours apprenant socratique — 0.3.0-dev

## Comportement

Le tuteur attend la réponse à une seule question. Il analyse ensuite la compréhension démontrée de la question initiale
sur l’ensemble du dialogue, puis choisit d’approfondir, reformuler, donner un indice ou avancer. Les choix ne suivent pas
une séquence imposée. Une bonne réponse à une petite sous-question ne suffit pas à valider toute la notion.

Un indice bref peut accompagner une question, sans dévoiler la solution. Le contrat n’accepte qu’une interrogation
par relance et aucune interrogation supplémentaire dans le commentaire. La réponse attendue et la citation de preuve
sont privées : le code de présentation ne les transmet pas à la page apprenant. Le contenu sémantique de la réponse IA
reste à contrôler pédagogiquement ; le contrat JSON ne garantit pas qu’un modèle n’écrira jamais un indice trop révélateur.

La limite est de trois relances après chaque question initiale. Une compréhension non démontrée est marquée à retravailler,
avec un lien vers la source. Aucun corrigé complet n’est affiché automatiquement. Le bilan distingue compréhension sans
relance, avec aide, à retravailler et non évaluée. Il porte seulement sur les questions abordées, sans note certificative.

Cette première étape nécessite une progression **constante**. Les modes croissant et adaptatif restent prévus ; le serveur
refuse explicitement leur utilisation dans ce parcours. Le niveau facile/moyen/difficile choisi par l’enseignant s’applique
aux questions initiales ; les relances peuvent reformuler ou simplifier pour guider l’apprenant.

## Mise à jour et essai

1. Installer comme mise à jour et terminer Administration du site > Notifications. La migration ajoute les tentatives,
   les échanges et une durée de conservation (30 jours par défaut), sans supprimer les sources ni les paramètres.
2. Préparer les sources et objectifs avec un enseignant. Choisir une progression constante, trois questions et deux tentatives.
3. Entrer avec un vrai compte étudiant inscrit au cours, ouvrir le coach, accepter la politique IA et commencer.
4. Répondre partiellement : vérifier que le tuteur pose une seule question adaptée. Répondre « je ne sais pas », puis
   demander le corrigé : il doit guider sans donner une phrase à recopier. Relire la qualité pédagogique des indices.
5. Réussir après une relance : le bilan doit identifier l’aide reçue. Réussir immédiatement une autre question : le bilan
   doit distinguer cette réussite sans relance. Quatre réponses insuffisantes à une question conduisent à une révision.
6. Recharger la page et reprendre dans un autre onglet. Un ancien formulaire ne doit pas relancer une analyse ni créer
   une tentative supplémentaire. Aucun appel IA ne se déclenche sur une simple consultation ou sur « reprendre ».
7. Simuler une panne avant la première question : aucune tentative consommée. Après une réponse : le texte reste disponible
   et « Réessayer l’analyse » reprend cette réponse. Il n’existe pas de nouvelle tentative IA automatique.
8. Modifier une source ou retirer son accès : la session doit se bloquer avant de transmettre un nouveau contenu.
   « Terminer cette tentative maintenant » reste disponible pour sortir d’une session devenue inaccessible.
9. Vérifier les trois modes de conservation, l’expiration par la tâche planifiée et les exports/suppressions Privacy API.

## Limites et données

Chaque action payante est explicite. Les doubles soumissions sont protégées par un verrou Moodle par utilisateur/activité,
un identifiant de démarrage et une révision par tentative. Une panne au milieu de l’analyse conserve la réponse pour une
relance manuelle. Le bilan est construit par le serveur à partir des résultats observés ; aucune notion non interrogée
n’est déclarée acquise. Une interruption volontaire consomme la tentative déjà commencée.

Les échanges en cours sont stockés temporairement pour permettre la reprise, même en mode « aucune conservation ».
Ce mode supprime le dialogue et le bilan en base à la fin ; le bilan reste affichable 15 minutes dans la session Moodle
courante. « Bilan » conserve seulement les questions initiales, résultats, courts commentaires et références ; « complète »
conserve aussi les échanges. La tâche de purge applique la durée choisie aux sessions sans échange et aux contenus terminés.
Les compteurs restent conservés jusqu’à suppression Privacy API, de l’utilisateur ou de l’activité. Ils empêchent la purge
ordinaire de redonner des tentatives. Les journaux natifs core_ai et du fournisseur suivent leurs propres règles.

La sauvegarde/restauration, le carnet de notes, l’achèvement et les rapports enseignant ne sont pas implémentés ici.
Les essais automatiques utilisent un fournisseur simulé ; les essais de qualité pédagogique avec un modèle réel restent séparés.
