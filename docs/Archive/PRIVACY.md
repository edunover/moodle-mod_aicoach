# Données et confidentialité — 0.3.6-dev

La configuration de l’activité et la sélection des sources restent dans `aicoach` et `aicoach_sources`.
Le corpus complet n’est pas copié en base par le module. La préparation enseignant reste sans historique de prévisualisations.

## Sessions apprenantes

`aicoach_attempts` contient le propriétaire, le numéro et l’état de tentative, les paramètres figés, les contrôles de reprise,
les dates et le bilan éventuel. `aicoach_turns` contient les questions, les explications préparées, les réponses de l’apprenant,
les retours du coach, la preuve interne et les indications d’aide. Ces données de travail permettent la reprise après interruption.

- Aucune conservation : suppression du dialogue et du bilan en base à la fin ; affichage temporaire du bilan pendant 15 minutes
  dans la session Moodle courante, limité aux cinq derniers bilans.
- Bilan : conservation des questions initiales, résultats, commentaires synthétiques, explications montrées et références,
  sans dialogue complet.
- Complète : conservation du dialogue et du bilan.

Le travail en cours est temporairement stocké dans les trois modes. La durée choisie s’applique après la dernière action,
y compris aux tentatives inactives ; la tâche quotidienne purge les contenus échus. Elle conserve les compteurs, propriétaires,
dates et états minimaux afin d’appliquer le nombre de tentatives autorisé. La suppression Privacy API supprime aussi ces compteurs.
Les exports et suppressions sont limités au propriétaire et aux contextes approuvés. Supprimer l’activité efface ses deux tables de session.

L’explication préparée reste cachée pendant la recherche socratique. Elle est montrée après épuisement des relances sans
réponse correcte, puis suit le mode de conservation choisi. Une réponse non analysée ne reçoit pas cette explication ni
une appréciation antérieure. Une séance interrompue par des générations invalides conserve ses résultats disponibles,
mais ne consomme pas le quota de tentatives.

## Sous-système IA natif

Le texte autorisé des sources, les objectifs, la question et les réponses de l’apprenant sont transmis au générateur natif
avec l’utilisateur et le contexte Moodle courants. Les fournisseurs et modèles sont configurés par l’administrateur.
La politique native doit être acceptée avant un appel. Le module n’ajoute ni nom ni adresse électronique au prompt.
Les sources et les réponses peuvent contenir des données personnelles ; l’interface explique le traitement et la conservation.

core_ai détient ses propres journaux de prompts/réponses et de consentement. Il gère leur export et suppression.
Le réglage de conservation du module ne désactive ni ces journaux ni la conservation éventuelle chez le fournisseur.
Le module ne supprime jamais directement les tables IA partagées.

## Notifications aux enseignants et administrateurs

Un incident de validation crée une tâche différée avec l’activité, la date, l’étape, le nombre de générations refusées,
un motif fixe et l’issue de la reprise. Elle ne contient ni identifiant d’apprenant, ni réponse, ni citation ou prompt.
Le cron vérifie les droits actuels avant de notifier les enseignants inscrits autorisés et les administrateurs du site.
Les notifications relèvent de `core_message`, qui conserve le destinataire et le message et gère leur export et suppression.
Les préférences Moodle s’appliquent : notification sur le site par défaut, courriel facultatif.

## Sources, diagnostics et affichage

Les sources sont relues avec les droits actuels de l’apprenant, sans héritage des autorisations enseignant. Les modifications
de contenu, configuration ou accès bloquent la poursuite. Les fichiers PDF sont lus localement ; seul le texte est transmis.
Les binaires et pièces jointes ne sont pas envoyés au fournisseur.

Les diagnostics développeur conservent des motifs, mesures, versions et traces sans arguments. Ils ne recopient ni les sources,
ni les dialogues, ni les clés ou messages bruts du fournisseur. Leur affichage suit Moodle et exige `moodle/site:config`.

La préparation mémorise dans sessionStorage des positions et états d’affichage, par onglet/utilisateur/activité, consommés
au retour et ignorés après dix minutes. Aucun contenu de source, réponse ou jeton n’y est enregistré.

Le fil de conversation 0.3.1 n’ajoute aucune conservation locale : ni dialogue ni brouillon dans localStorage ou sessionStorage.
Il affiche les échanges de travail de la tentative active. Une fois terminée, seule la conservation complète permet de relire
le fil ; les autres modes gardent leur comportement antérieur. La limite de relances est un paramètre de tentative exporté
avec les autres réglages.

## Consultation et export enseignant — 0.3.6

La capacité `mod/aicoach:viewreports` autorise le rapport et son CSV dans le contexte de l’activité. Elle est attribuée
aux rôles enseignant, enseignant non éditeur et gestionnaire ; les administrateurs disposent de leurs droits habituels.
Le contrôle du cours et des groupes séparés s’applique au tableau, au détail et au téléchargement, y compris si un identifiant
est modifié dans l’URL. Les étudiants conservent uniquement l’accès à leurs propres tentatives par le parcours apprenant.

Le rapport ne conserve aucune copie supplémentaire. Sans conservation, il n’expose que les informations générales,
même si une tentative en cours dispose encore de données temporaires pour sa reprise. En mode bilan, il n’expose pas
le dialogue temporaire. En mode complet, les échanges sont disponibles jusqu’à expiration ; le contrôle de durée
s’applique dès la lecture, même si la purge n’a pas encore tourné. Aucun prompt, citation de contrôle ou corrigé privé
non montré à l’apprenant n’est exporté. Le fichier CSV téléchargé relève ensuite de la conservation par son destinataire.

Les niveaux de langage utilisés par les générations validées sont stockés dans `aicoach_attempts.languagelevels`,
exportés et supprimés avec la tentative via la Privacy API. Les anciennes périodes non enregistrées restent inconnues.
Le nom du coach est un paramètre de l’activité et ne modifie ni les réponses ni les appréciations.
