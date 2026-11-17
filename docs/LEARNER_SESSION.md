# Premier parcours apprenant socratique — 0.3.4-dev

## Comportement

Le tuteur attend la réponse à une seule question. Il analyse ensuite la compréhension démontrée de la question initiale
sur l’ensemble du dialogue, puis choisit d’approfondir, reformuler, donner un indice ou avancer. Les choix ne suivent pas
une séquence imposée. Une bonne réponse à une petite sous-question ne suffit pas à valider toute la notion.

Un indice bref peut accompagner une question, sans dévoiler la solution. Le contrat n’accepte qu’une interrogation
par relance et aucune interrogation supplémentaire dans le commentaire. La réponse attendue et la citation de preuve
sont privées : le code de présentation ne les transmet pas à la page apprenant. Le contenu sémantique de la réponse IA
reste à contrôler pédagogiquement ; le contrat JSON ne garantit pas qu’un modèle n’écrira jamais un indice trop révélateur.

La limite est réglable de 0 à 10 relances après chaque question initiale, avec 3 par défaut.
Le réglage se trouve dans les paramètres de l’activité. Avec 0, la première réponse est analysée puis la question est clôturée. Une compréhension non démontrée est marquée à retravailler,
avec un lien vers la source. Aucun corrigé complet n’est affiché automatiquement. Le bilan distingue compréhension sans
relance, avec aide, à retravailler et non évaluée. Il porte seulement sur les questions abordées, sans note certificative.

Cette première étape nécessite une progression **constante**. Les modes croissant et adaptatif restent prévus ; le serveur
refuse explicitement leur utilisation dans ce parcours. Le niveau facile/moyen/difficile choisi par l’enseignant s’applique
aux questions initiales ; les relances peuvent reformuler ou simplifier pour guider l’apprenant.

## Niveau de langage

Le paramètre **Niveau de langage du coach** se règle dans chaque activité. Il est distinct de la difficulté pédagogique.
Il guide les questions initiales, relances, indices et retours, ainsi que la prévisualisation enseignant et ses éléments
de réponse. Les preuves citées conservent leur formulation originale.

| Niveau | Repère proposé | Formulation demandée |
| --- | --- | --- |
| 1 | 6–10 ans | Mots simples, phrases très courtes, une idée par phrase, termes indispensables expliqués. |
| 2 | 10–15 ans | Vocabulaire courant, phrases courtes, liens explicites, introduction des termes de la matière. |
| 3 | 15–18 ans | Vocabulaire disciplinaire progressif, phrases directes, notions abstraites clarifiées. |
| 4 | 18–23 ans | Vocabulaire disciplinaire précis, raisonnement structuré, termes spécialisés expliqués si nécessaire. |
| 5 | Adulte — langage courant | Formulation claire, directe et respectueuse, jargon expliqué, sans infantilisation. |
| 6 | Adulte — langage académique | Terminologie rigoureuse, distinctions conceptuelles, précision sans complexité inutile. |

L’administrateur choisit **Niveau de langage par défaut** dans **Administration du site > Plugins > Modules d’activité > Coach IA**.
La valeur initiale est 5. Ce choix préremplit les nouvelles activités ; l’enseignant peut le modifier dans chacune d’elles.
Changer le défaut du site ne modifie pas les activités existantes. Un réglage absent ou invalide revient au niveau 5.

Les âges sont des repères pour l’enseignant ; ils ne sont pas déduits du profil de
l’apprenant. Les registres adultes ne constituent pas un classement par diplôme ou capacité. Ce réglage ne remplace pas
une évaluation de lisibilité et ne garantit pas que chaque réponse du modèle respecte parfaitement le registre demandé.
Aux âges de transition, l’enseignant choisit le profil selon l’aisance de lecture du groupe.

Une modification s’applique à la prochaine génération, y compris dans une tentative en cours. Les questions et messages
déjà affichés restent inchangés. Les objectifs, sources, critères d’appréciation et compteurs ne sont pas modifiés.
Après une modification, recharger la préparation enseignant avant de demander une nouvelle prévisualisation.

### Essai du réglage de langage

1. Dans l’administration du plugin, choisir le défaut **2 — 10–15 ans**. Créer une activité : le niveau 2 doit être proposé.
2. Dans cette activité, choisir le niveau 6 et enregistrer. Passer le défaut du site à 1 : l’activité conserve le niveau 6,
   et une nouvelle activité propose le niveau 1.
3. Pour les mêmes sources, objectifs et difficulté, comparer une prévisualisation au niveau 1 et une au niveau 6.
   Relire le vocabulaire et les phrases ; vérifier que les citations restent identiques à la source.
4. Commencer une tentative, puis changer le niveau de l’activité. Le prochain message doit suivre la nouvelle consigne,
   sans modifier les anciens échanges, le compteur ni la possibilité de reprendre la tentative.

Ces générations manuelles utilisent le fournisseur du site et peuvent consommer du crédit API.

## Mise à jour et essai

1. Installer comme mise à jour et terminer Administration du site > Notifications. La migration ajoute les tentatives,
   les échanges et une durée de conservation (30 jours par défaut), sans supprimer les sources ni les paramètres.
   Depuis la 0.3.3, seul le champ de niveau de langage est ajouté, avec 5 pour les activités existantes.
2. Préparer les sources et objectifs avec un enseignant. Choisir une progression constante, trois questions et deux tentatives.
3. Entrer avec un vrai compte étudiant inscrit au cours, ouvrir le coach, accepter la politique IA et commencer.
4. Répondre partiellement : vérifier que le tuteur pose une seule question adaptée. Répondre « je ne sais pas », puis
   demander le corrigé : il doit guider sans donner une phrase à recopier. Relire la qualité pédagogique des indices.
5. Réussir après une relance : le bilan doit identifier l’aide reçue. Réussir immédiatement une autre question : le bilan
   doit distinguer cette réussite sans relance. Avec le réglage par défaut, quatre réponses insuffisantes à une question conduisent à une révision.
6. Recharger la page et reprendre dans un autre onglet. Un ancien formulaire ne doit pas relancer une analyse ni créer
   une tentative supplémentaire. Aucun appel IA ne se déclenche sur une simple consultation ou sur « reprendre ».
7. Simuler une panne avant la première question : aucune tentative consommée. Après une réponse : le texte reste disponible
   et « Réessayer l’analyse » reprend cette réponse. Il n’existe pas de nouvelle tentative IA automatique.
   Si une citation est refusée, le message parle de l’analyse, sans demander à l’étudiant de consulter un rapport IA.
   La réponse ne reçoit aucune appréciation tant qu’une analyse valide n’a pas abouti. Le nombre de relances et de
   tentatives reste inchangé après cet échec. Un clic sur « Réessayer l’analyse » peut consommer du crédit fournisseur.
   Après la clôture d’une question, « Passer à la question suivante » doit actualiser le compteur et afficher la nouvelle
   question. Si cette génération échoue, le message précise que le compteur reste inchangé ; le bouton permet de réessayer.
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

## Fil de conversation (0.3.1)

Les questions initiales, relances et réponses de la tentative restent dans un fil continu : coach à gauche, apprenant à droite,
avec des auteurs nommés et un repère pour chaque question initiale. Un commentaire est associé à sa relance une seule fois.
Le champ de réponse obligatoire est indiqué près de la saisie, sans légende isolée près du bouton de fin.

Les formulaires POST sont enrichis par `session.js` : le serveur applique les mêmes droits, sesskey, révisions et verrous,
puis le navigateur remplace uniquement le fil et ses contrôles avec le fragment HTML retourné. Aucun script de la page reçue
n’est exécuté, aucun nouvel endpoint n’est ajouté. Les envois sont bloqués pendant le traitement ; aucun appel payant n’est
réessayé automatiquement. Entrée envoie, Maj+Entrée ajoute une ligne. Sans JavaScript, les formulaires restent utilisables
avec rechargement classique. Aucun dialogue ni brouillon n’est ajouté au stockage du navigateur.

Après la fin, le mode complet permet de revoir le fil ; les autres modes effacent les échanges de travail et affichent
le bilan selon leur politique existante. Le nouveau réglage ne modifie pas les trois relances d’une tentative 0.3.0 en cours.
Une modification ultérieure de ce paramètre bloque la poursuite de la tentative, comme les autres réglages pédagogiques.

Essais manuels : conversation sur plusieurs questions, absence de doublon du dernier retour, clavier et écran étroit,
connexion interrompue après envoi, ancien onglet, JavaScript désactivé ; puis limites de 0, 1 et 10 relances.

## Correctifs de conversation — 0.3.2

- Avec le bandeau inférieur de Moodle 5.3, vérifier le dernier message, la saisie et l’envoi sur ordinateur et mobile.
  Réduire la fenêtre et agrandir la saisie : le fil dispose de son propre défilement ; la page reste défilable si nécessaire.
- Envoyer au clic et avec Entrée, saisir une nouvelle ligne avec Maj+Entrée. Une seule requête est lancée pendant l’attente.
  Le script lit l’attribut d’adresse du formulaire, même si un champ se nomme `action`.
  Le retour POST contient directement le dialogue : les pages de redirection Moodle ne sont plus requises pour fetch.
- Les erreurs réseau, HTTP serveur, session expirée et contenu inexploitable ont des messages distincts. Le texte reste
  dans le champ lors d’un échec de récupération. Copier le brouillon avant de suivre le lien d’actualisation (GET sans IA).
  Ne pas confondre une analyse IA échouée (réponse enregistrée, bouton de reprise d’analyse) avec un problème réseau.
- Dans la liste ou après le bilan, **Nouvelle tentative** est disponible si une tentative supplémentaire est autorisée.
  Si une tentative est active, le libellé explique sa clôture. Le remplacement est vérifié par propriétaire et révision,
  puis réalisé sous verrou et transaction après la génération de la première question. Une panne IA conserve la tentative
  précédente. Les tentatives terminées ou abandonnées comptent dans le plafond ; 0 signifie illimité.

Les tests Chromium utilisent les vrais gabarits/CSS/JS dans un serveur de test isolé. Ils ne remplacent pas la vérification
sur le thème Moodle installé, le clavier virtuel d’un téléphone réel et le fournisseur réel.
