# Parcours apprenant socratique — 0.4.1-dev

## Comportement

Le tuteur attend la réponse à une seule question. Il analyse ensuite la compréhension démontrée de la question initiale
sur l’ensemble du dialogue, puis choisit d’approfondir, reformuler, donner un indice ou avancer. Les choix ne suivent pas
une séquence imposée. Une bonne réponse à une petite sous-question ne suffit pas à valider toute la notion.

Un indice bref peut accompagner une question, sans dévoiler la solution. Le contrat n’accepte qu’une interrogation
par relance et aucune interrogation supplémentaire dans le commentaire. La citation de preuve reste privée. L’explication préparée reste masquée pendant la recherche ; elle est affichée
seulement après la dernière relance infructueuse. Le contenu sémantique de la réponse IA
reste à contrôler pédagogiquement ; le contrat JSON ne garantit pas qu’un modèle n’écrira jamais un indice trop révélateur.

La limite est réglable de 0 à 10 relances après chaque question initiale, avec 3 par défaut.
Le réglage se trouve dans les paramètres de l’activité. Avec 0, la première réponse est analysée puis la question est clôturée. Une compréhension non démontrée est marquée à retravailler,
avec une explication de la réponse et un lien vers la source pour approfondir. Le bilan distingue compréhension sans
relance, avec aide, à retravailler et non évaluée. Il porte seulement sur les questions abordées, sans note certificative.

Les trois progressions sont disponibles : **constante**, **du facile au difficile** et **adaptative**.
Le niveau s’applique aux questions initiales ; les relances peuvent reformuler ou simplifier pour guider l’apprenant.
Le mode progressif commence toujours facile. Le mode adaptatif part du niveau choisi, augmente après deux réussites
sans aide au même niveau et baisse après une question non résolue. Un incident technique ne provoque pas de baisse.
[Voir les règles précises, les exemples de séries et les tests](PROGRESSION.md).

## Niveau de langage

Le paramètre **Profil de langage du coach** se règle dans chaque activité. Il adapte les questions, relances, indices
et explications, ainsi que la prévisualisation enseignant. Les objectifs, la difficulté et les critères de compréhension
restent indépendants. Les citations gardent toujours la formulation originale de la source.

| Profil | Formulation demandée |
| --- | --- |
| Très accessible — inspiré du FALC | Une idée par phrase, mots fréquents, phrases très courtes, formulation explicite, mot difficile expliqué séparément. Ton adulte sans infantilisation. |
| Enfant | Vocabulaire concret, situations familières autorisées par les sources, phrases courtes, encouragement naturel. |
| Adulte | Langage courant et direct, question concise, termes techniques nécessaires expliqués. |
| Académique | Terminologie disciplinaire précise, nuances pertinentes, sans augmenter la difficulté ni ajouter du jargon gratuit. |

Le profil Très accessible s’inspire du FALC ; les textes générés ne sont pas présentés comme du FALC validé.
La participation des personnes concernées fait partie de la démarche FALC :
[règles de l’Unapei](https://falc.unapei.org/quest-ce-que-le-falc/les-regles-du-falc/).
Ces profils ne supposent ni âge réel, ni diplôme, ni handicap. Une seule question est posée à la fois dans chaque profil.

L’administrateur choisit **Profil de langage par défaut** dans **Administration du site > Plugins > Modules d’activité > Coach IA**.
Le choix initial est Adulte ; il préremplit les nouvelles activités. Changer le défaut ne modifie pas les activités existantes.
Le profil de l’activité s’applique à la prochaine génération, même pendant une tentative en cours, sans réécrire les échanges.
Après modification, recharger la préparation avant de demander une nouvelle prévisualisation.

La mise à jour 0.3.7 convertit les anciens niveaux 1–2 vers Enfant, 3–5 vers Adulte et 6 vers Académique.
Le défaut administrateur suit la même conversion. Les niveaux historiques enregistrés restent affichés avec leur ancien libellé.
Le profil Très accessible n’est jamais attribué automatiquement à partir d’un âge.

### Essai du réglage de langage

1. Choisir Enfant comme défaut administrateur. Créer une activité : ce profil doit être sélectionné.
2. Choisir Académique dans cette activité, puis passer le défaut du site à Adulte : l’activité conserve Académique.
3. Avec les mêmes sources, objectifs, difficulté et modèle, comparer les quatre profils sur plusieurs générations.
   Relire aussi les indices et l’explication finale, pas seulement la question initiale. Contrôler le vocabulaire,
   la longueur et l’organisation des phrases, sans accepter de changement des objectifs ni de citation reformulée.
4. Tester séparément en français, néerlandais et anglais. Les termes du profil doivent être traduits dans l’interface ;
   la génération conserve la langue demandée, avec vouvoiement en français.
5. Reprendre une tentative créée avant la mise à jour, répondre puis consulter le rapport et son CSV : l’ancien niveau
   et le nouveau profil doivent rester distincts. Les réponses antérieures, le compteur et la reprise sont conservés.
6. Pour une installation existante, vérifier la conversion des six anciens choix et du défaut du site.

Les limites de longueur dans le prompt sont des consignes, pas une garantie automatique. La qualité pédagogique
et la lisibilité nécessitent une relecture avec le modèle réel. Ces essais manuels peuvent consommer du crédit API.

## Mise à jour et essai

1. Installer comme mise à jour et terminer Administration du site > Notifications. La migration ajoute les tentatives,
   les échanges et une durée de conservation (30 jours par défaut), sans supprimer les sources ni les paramètres.
   La 0.3.7 convertit le réglage de langage vers les quatre profils, sans modifier les historiques.
2. Préparer les sources et objectifs avec un enseignant. Choisir une progression constante, trois questions et deux tentatives.
3. Entrer avec un vrai compte étudiant inscrit au cours, ouvrir le coach, accepter la politique IA et commencer.
4. Répondre partiellement : vérifier que le tuteur pose une seule question adaptée. Répondre « je ne sais pas », puis
   demander le corrigé : il doit guider sans donner une phrase à recopier. Relire la qualité pédagogique des indices.
5. Réussir après une relance : le bilan doit identifier l’aide reçue. Réussir immédiatement une autre question : le bilan
   doit distinguer cette réussite sans relance. Avec le réglage par défaut, quatre réponses insuffisantes à une question conduisent à une révision.
6. Recharger la page et reprendre dans un autre onglet. Un ancien formulaire ne doit pas relancer une analyse ni créer
   une tentative supplémentaire. Aucun appel IA ne se déclenche sur une simple consultation ou sur « reprendre ».
7. Simuler une citation ou un format refusé : le serveur tente automatiquement une génération de remplacement,
   trois appels maximum au total. Une sortie refusée ne s’affiche pas ; la même réponse n’est jamais enregistrée deux fois.
   Une analyse toujours invalide laisse le résultat « non évalué » et passe à la question suivante. Si les trois générations
   d’une nouvelle question échouent, la tentative devient « interrompue » et ne consomme pas le quota autorisé.
   Vérifier la notification reçue par les enseignants et administrateurs après passage du cron, jamais par l’étudiant.
   Une panne du fournisseur ou un problème de crédit reste distinct : pas d’appels automatiques supplémentaires.
8. Modifier une source ou retirer son accès : la session doit se bloquer avant de transmettre un nouveau contenu.
   « Terminer cette tentative maintenant » reste disponible pour sortir d’une session devenue inaccessible.
9. Vérifier les trois modes de conservation, l’expiration par la tâche planifiée et les exports/suppressions Privacy API.

## Limites et données

Chaque action de l’apprenant peut déclencher jusqu’à trois générations si les précédentes sont refusées par la
validation. Ces appels automatiques peuvent consommer du crédit ; aucune boucle sans limite n’est lancée. Les doubles soumissions sont protégées par un verrou Moodle par utilisateur/activité,
un identifiant de démarrage et une révision par tentative. Une panne du fournisseur au milieu de l’analyse conserve la réponse pour une relance manuelle.
Les refus de validation suivent la reprise automatique décrite ci-dessus. Le bilan est construit par le serveur à partir des résultats observés ; aucune notion non interrogée
n’est déclarée acquise. Une interruption volontaire consomme la tentative déjà commencée.

Les échanges en cours sont stockés temporairement pour permettre la reprise, même en mode « aucune conservation ».
Ce mode supprime le dialogue et le bilan en base à la fin ; le bilan reste affichable 15 minutes dans la session Moodle
courante. « Bilan » conserve seulement les questions initiales, résultats, courts commentaires et références ; « complète »
conserve aussi les échanges. La tâche de purge applique la durée choisie aux sessions sans échange et aux contenus terminés.
Les compteurs restent conservés jusqu’à suppression Privacy API, de l’utilisateur ou de l’activité. Ils empêchent la purge
ordinaire de redonner des tentatives. Les journaux natifs core_ai et du fournisseur suivent leurs propres règles.

La sauvegarde/restauration des paramètres et sources, les rapports enseignant/CSV et l’achèvement de participation sont disponibles.
Le carnet de notes et la sauvegarde des tentatives individuelles restent à développer.
Les essais automatiques utilisent un fournisseur simulé ; les essais de qualité pédagogique avec un modèle réel restent séparés.

## Fil de conversation (0.3.1)

Les questions initiales, relances et réponses de la tentative restent dans un fil continu : coach à gauche, apprenant à droite,
avec des auteurs nommés et un repère pour chaque question initiale. Un commentaire est associé à sa relance une seule fois.
Le champ de réponse obligatoire est indiqué près de la saisie, sans légende isolée près du bouton de fin.

Les formulaires POST sont enrichis par `session.js` : le serveur applique les mêmes droits, sesskey, révisions et verrous,
puis le navigateur remplace uniquement le fil et ses contrôles avec le fragment HTML retourné. Aucun script de la page reçue
n’est exécuté, aucun nouvel endpoint n’est ajouté. Les envois sont bloqués pendant le traitement. Le navigateur ne renvoie pas automatiquement une requête après une
panne réseau ; le remplacement interne des contenus IA refusés est décrit plus haut. Entrée envoie, Maj+Entrée ajoute une ligne. Sans JavaScript, les formulaires restent utilisables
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

## Explication après les relances

À l’épuisement des relances, une compréhension encore partielle ou incorrecte conduit à une explication de la réponse
et du raisonnement. Elle a été préparée avec la question : aucun appel supplémentaire n’est nécessaire pour l’afficher.
La référence reste accessible pour approfondir. Le bilan garde le résultat « à retravailler » ; la lecture de l’explication
n’est pas assimilée à une réussite. Une question non évaluée en raison d’un incident ne reçoit pas cette explication.
Les anciennes questions peuvent contenir seulement des éléments de réponse ; les nouvelles consignes demandent une
explication complète adaptée au niveau de langage. La qualité pédagogique doit toujours être relue avec le modèle réel.

## Langues et notifications

L’interface est traduite en français, néerlandais et anglais. Installer et sélectionner la langue Moodle correspondante.
La langue du dialogue est fixée au démarrage de la tentative et transmise au modèle. Les citations restent dans leur
langue originale. Les notifications utilisent la langue du destinataire, selon les langues installées sur le site.
La consigne de dialogue évite « ce passage » ou « le texte ci-dessus » quand le document source n’est pas présenté.

Les alertes de génération sont envoyées par une tâche ad hoc : le cron Moodle doit fonctionner. Les destinataires sont
les enseignants actifs inscrits avec `mod/aicoach:receivealerts` et les administrateurs du site, après contrôle de leurs
droits au moment de l’envoi. Une notification récapitule les refus d’une même génération ; pas une notification par appel.
Les préférences natives s’appliquent. Le courriel est disponible mais désactivé par défaut. Les appels natifs et leurs
prompts restent dans les journaux du sous-système IA selon sa politique. Aucune nouvelle journalisation des réponses
ou de l’identité de l’apprenant n’est introduite par les alertes.

## Style institutionnel du chat

Administration du site > Plugins > Modules d’activité > Coach IA propose Vert, Bleu, Bordeaux, Violet et Personnalisé.
La zone CSS affiche la palette choisie en lecture seule. Chaque changement de palette remplit cette zone.
Passer à Personnalisé la rend modifiable et conserve les valeurs du dernier choix. Une configuration personnalisée
sauvegardée reste intacte à la réouverture. Enregistrer puis recharger le dialogue pour voir la modification.
Les préréglages ne ciblent que `#aicoach-chat-root`. Pour du CSS personnalisé, conserver ce préfixe et contrôler
les contrastes. Le CSS est servi dans une feuille séparée avec un type CSS explicite, sans insertion dans le HTML.

Essai : choisir Bleu, vérifier le CSS en lecture seule ; choisir Personnalisé et vérifier que le texte est identique,
puis modifier une couleur, enregistrer et rouvrir. Choisir ensuite Violet doit remplacer le texte par la palette violette.
