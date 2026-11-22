# AI Coach — activité Moodle

Socle de développement du dépôt privé [edunover/moodle-mod_aicoach](https://github.com/edunover/moodle-mod_aicoach).
Composant : `mod_aicoach` · version : `0.4.13-dev.2` · auteur : Christophe Coussement / EDUNOVER.

**État : préparation enseignant et parcours socratique avec progression constante, croissante ou adaptative. Version de développement.**
Les résultats des contrôles sont visibles dans [GitHub Actions](https://github.com/edunover/moodle-mod_aicoach/actions). Consulter le rapport de validation pour distinguer les vérifications exécutées des tests encore à réaliser.

## Contrôle de la bêta d’évaluation

Le serveur Moodle vérifie la présence de [aicoach.txt](https://edunover-sandbox.eu/aicoach.txt) par une requête HTTPS HEAD. Si le serveur refuse cette méthode avec un HTTP 405 ou 501, Moodle vérifie la même adresse avec GET. Un fichier vide convient. Le serveur EDUNOVER reçoit l’adresse IP de la connexion et un agent utilisateur générique. La requête ne contient aucune donnée de cours, de tentative ou d’utilisateur.

Un HTTP 200 ouvre la bêta. Renommer ou retirer le fichier (404 ou 410) la bascule en lecture seule au prochain contrôle. Moodle partage la vérification entre les utilisateurs du site pendant une minute. Une erreur de transport, une réponse 408, 429 ou 5xx conserve l’autorisation au maximum quinze minutes après le dernier succès. Une absence confirmée annule ce délai. Une première connexion sans succès, une redirection ou tout autre statut ferme les écritures. Lorsque l’activité est en lecture seule, ouvrir à nouveau sa page d’accueil déclenche une nouvelle vérification, même dans la minute. Un HTTP 200 rétablit les commandes. Si la vérification échoue, l’administrateur du site voit le statut HTTP ou le numéro d’erreur cURL disponible.

En lecture seule, les enseignants autorisés consultent les rapports et les exports et les apprenants retrouvent leurs propres résultats. Une soumission depuis une page ouverte avant la fermeture ne modifie pas les données. Le contrôle est appliqué à l’affichage et aux opérations serveur, dont la sauvegarde des sources, les tentatives et la génération IA.

## Objectif

L'enseignant sélectionne les contenus pertinents du cours et valide les objectifs. Le coach conduit une session de questions/réponses, adapte la difficulté et produit un bilan de compréhension par notion, avec références aux sources. Évaluation formative, sans note certificative automatique.

## Déjà présent

- Parcours apprenant : une question à la fois ; analyse avant choix d’approfondissement, reformulation, indice ou progression.
- Précisions et exemples de contexte fournis à la demande, sans consommer de relance ni évaluer prématurément la compréhension.
- Repères pédagogiques facultatifs pour les enseignants : difficulté et profil appliqués, maintien/hausse/baisse du niveau suivant. Voir [les règles et tests](docs/CLARIFICATIONS_ET_REPERES.md).
- De 0 à 10 relances maximum par question initiale, 3 par défaut ; explication disponible uniquement après des relances infructueuses ; citation de contrôle gardée en interne.
- Quatre profils de langage : Très accessible (inspiré du FALC), Enfant, Adulte et Académique ; consignes et exemples distincts, défaut Adulte configurable par l’administrateur.
- Tentatives persistantes, reprise après interruption, réponse conservée si son analyse échoue, verrous et contrôles de révision.
- Bilan des seules questions abordées, distinguant réussite autonome, réussite avec aide, révision et absence d’évaluation.
- Conservation aucune/bilan/complète après la tentative, données de travail temporaires, purge et Privacy API.
- Fil de discussion continu inspiré des messageries : bulles du coach et de l’apprenant, envoi sans rechargement.
- Position et panneaux conservés dans la préparation après soumission ; les erreurs restent prioritaires.
- Logo SVG au trait fin : robot simplifié dans une bulle de dialogue, dans le sélecteur d’activités et le chat ; visage et fond transparents pour rester lisibles après recoloration par Moodle.
- Structure d'activité Moodle, table de configuration, capacités et interfaces FR/NL/EN.
- Paramètres : tentatives, nombre de questions, difficulté, trois progressions actives (constante, du facile au difficile, adaptative), mode et durée de conservation. Les objectifs sont saisis dans la préparation des sources.
- Sélection persistante des Pages, Livres, Zones texte et média, entrées approuvées de Glossaire, pages de Leçon et de Wiki, champs de fiches de Base de données, Fichiers PDF, DOCX ou PPTX et PDF choisis individuellement dans les Dossiers, avec les icônes natives de Moodle et les états de visibilité. Les sections et sous-sections suivent l’ordre du cours.
- Panneaux repliables de prévisualisation des sources et de la question, avec références aux Pages, aux Zones texte et média, aux entrées du Glossaire, aux documents Word, aux diapositives, aux chapitres et aux pages des PDF.
- Une question IA de prévisualisation, ses éléments de réponse et une citation vérifiée dans la source.
- Chaque nouvelle question doit nommer le sujet nécessaire à sa compréhension. Si le nom est lui-même la réponse attendue, le coach fournit les indices tirés de la source.
- Vérification des droits, refus des sources modifiées depuis la prévisualisation, protection contre les doubles soumissions et consentement IA natif.
- Adaptateur `core_ai`, action native `generate_text`, injection de dépendance et contrôles d'identité, de capacité, de politique IA et de contexte.
- Politiques pures de progression et d'autorisation de tentative, testables indépendamment du fournisseur.
- Tests PHPUnit unitaires et d'intégration Moodle ; doubles du gestionnaire IA, aucun appel payant.
- CI GitHub Actions : 13 combinaisons couvrant Moodle 4.5 LTS, 5.0, 5.1, 5.2 et 5.3 LTS avec toutes leurs versions mineures PHP officiellement compatibles, sur PostgreSQL 17. [Matrice détaillée](docs/TESTING.md) et [résultats](docs/VALIDATION.md).

## Sauvegarde et restauration — 0.4.0-dev

La sauvegarde native Moodle inclut les paramètres, les objectifs, la description et ses fichiers,
ainsi que la sélection des sources. Pour transporter leur contenu, sélectionner aussi les Pages,
Livres, Zones texte et média, Glossaires, Fichiers et Dossiers dans la sauvegarde et la restauration du cours.

Les sources restaurées sont réassociées avec leurs nouveaux identifiants. La duplication du coach
seul dans le même cours conserve les sources existantes. Dans un autre cours, les sources absentes
sont signalées à l’enseignant et le coach reste indisponible aux élèves jusqu’à l’enregistrement
d’une nouvelle sélection. Aucune correspondance n’est devinée à partir des titres.

Ce premier lot ne sauvegarde ni les tentatives, ni les dialogues, ni les états d’achèvement des élèves.
La condition d’achèvement configurée est conservée. [Comportements et tests](docs/BACKUP_RESTORE.md).

## Achèvement automatique — 0.3.8-dev

Dans **Paramètres → Achèvement d’activité**, choisir le suivi automatique et la condition
**Avoir terminé au moins une tentative**. L’apprenant doit parcourir toutes les questions de la tentative.
Il n’a pas besoin de trouver toutes les bonnes réponses : le critère porte sur sa participation.
Les tentatives arrêtées volontairement, expirées ou interrompues techniquement ne valident pas cette condition.
Une tentative complète antérieure compte aussi ; une nouvelle tentative ne remet pas l’achèvement à zéro.
La purge de l’historique ne supprime pas les métadonnées nécessaires à ce suivi.

Le résultat alimente l’achèvement natif de Moodle et ses restrictions d’accès, sans créer de note.
La mise à jour laisse inchangés les réglages des activités existantes. Pour une nouvelle activité,
la case est proposée cochée si l’enseignant choisit le suivi automatique ; le suivi lui-même reste un choix Moodle.
[Configuration, cas limites et essais manuels](docs/COMPLETION.md).

## Quatre profils de langage — 0.3.7-dev

Les profils remplacent les six repères précédents. Ils pilotent la prévisualisation, les questions, relances, indices
et explications, indépendamment de la difficulté. Le profil Très accessible applique des consignes inspirées du FALC ;
il ne garantit pas une validation FALC. Les exemples de style ne constituent pas de nouvelles sources pédagogiques.

La migration `2026111704` convertit les activités et le défaut du site : anciens niveaux 1–2 vers Enfant,
3–5 vers Adulte, 6 vers Académique. Très accessible reste un choix explicite. Les anciens niveaux enregistrés
par tentative ne sont pas réécrits ; ils restent lisibles dans le rapport et le CSV, y compris dans une tentative reprise.
Les nouveaux profils ont des identifiants distincts des anciens niveaux. Les échanges et sources sont conservés.

Les consignes sont contrôlées automatiquement ; la différence de formulation produite par le modèle doit être vérifiée
sur les mêmes objectifs et sources. Voir [l’essai des quatre profils](docs/LEARNER_SESSION.md#niveau-de-langage).

## Rapport enseignant et CSV — 0.3.6-dev

L’activité propose **Résultats** aux enseignants autorisés et administrateurs. La liste paginée affiche l’apprenant,
la tentative, son état, les dates, la progression réalisée, la difficulté initiale, les niveaux de langage utilisés,
la politique de progression et le mode de conservation. Le détail présente le bilan et, en conservation complète,
le dialogue. Les groupes séparés imposés par le cours sont respectés, sauf droit de consulter tous les groupes.

L’export CSV utilise le même périmètre et les mêmes règles de conservation. Il contient une ligne par question,
ou une ligne d’informations générales si le contenu n’est plus disponible. Format UTF-8 avec BOM, séparateur point-virgule,
champs échappés et protection contre les formules de tableur. L’export porte sur tous les résultats accessibles,
pas seulement la page affichée ; depuis un détail, il porte sur cette seule tentative.

La difficulté initiale réellement appliquée et la progression proviennent de la tentative. Depuis la 0.4.1,
le détail et la dernière colonne CSV donnent aussi la difficulté de chaque question conservée dans le bilan.
[Les règles de progression et les exemples de séries](docs/PROGRESSION.md) précisent le comportement des trois modes. Les niveaux de langage réellement utilisés sont mémorisés
à partir de cette version ; les valeurs historiques inconnues restent « Non enregistré ». Un changement de niveau
pendant le dialogue ajoute le nouveau niveau, sans réécrire les précédents. Les contenus non conservés ou expirés
ne sont pas reconstruits depuis les données temporaires ou les journaux IA.

Le champ **Nom du coach** dans les paramètres de l’activité personnalise l’en-tête et les auteurs des bulles,
indépendamment du titre de l’activité. Vide, il utilise le libellé par défaut FR/NL/EN. Il n’altère pas le rôle de l’IA.
La mise à niveau `2026111703` ajoute ce champ et l’historique des niveaux, et enregistre `mod/aicoach:viewreports`.
Voir [les essais du rapport](docs/TEACHER_REPORT.md).

## Pas encore implémenté

Progression croissante/adaptative dans le parcours apprenant et sauvegarde des tentatives et dialogues. Les sources URL, H5P et Forum sont décrites ci-dessous.

## Dépendances

| Usage | Dépendance | Installation |
|---|---|---|
| Exécution | Moodle 4.5 minimum, PHP compatible avec la version cible | Installation Moodle habituelle |
| Prévisualisation et dialogue IA | Au moins un fournisseur natif `aiprovider_*` activé pour `generate_text` | Administration du site ; clés et modèle gérés par Moodle |
| Tests Moodle | PHPUnit et dépendances de la version de Moodle | `composer install` à la racine de développement Moodle |
| Contrôles CI | `moodlehq/moodle-plugin-ci` `^4.5` | Installé automatiquement par le workflow, hors du plugin |
| Base de test CI | PostgreSQL 17 | Service éphémère du workflow |

Aucun AI Bridge, SDK OpenAI, bibliothèque HTTP ou service vectoriel n'est requis par ce socle. Aucun `aiprovider_*` particulier n'est imposé dans `version.php` : le fournisseur est choisi par l'administrateur. `core_ai` est un sous-système du cœur, pas un plugin à déclarer dans `$plugin->dependencies`.

La conversation ChatGPT ayant servi au développement n'est pas un fournisseur accessible par Moodle. Les réponses de référence et les doubles de test sont synthétiques. Un fournisseur réel et ses conditions d'accès seront nécessaires pour un essai connecté.

## Installation de développement

1. Utiliser une instance Moodle de test et des données fictives.
2. Placer ce dépôt dans le répertoire `mod/aicoach` du code web Moodle : `mod/aicoach` jusqu'à Moodle 5.0, `public/mod/aicoach` avec la structure récente.
3. Lancer la mise à niveau Moodle (interface d'administration ou CLI de la version installée).
4. Ajouter l’activité **Coach IA** à un cours, puis ouvrir **Préparer les sources et prévisualiser une question**.
5. Sélectionner les ressources à utiliser, renseigner les objectifs et enregistrer. Vérifier le texte affiché.
6. Accepter la politique IA native si nécessaire, puis demander une question. Cet appel utilise le fournisseur Moodle et peut consommer du crédit.
7. Choisir une progression (constante, du facile au difficile ou adaptative). Avec un compte étudiant inscrit, ouvrir **Ouvrir le coach**, puis démarrer une tentative.
   Voir le [scénario d’essai socratique](docs/LEARNER_SESSION.md) pour la reprise, les relances et le bilan.

La mise à jour **0.3.5-dev** ajoute la traduction complète FR/NL/EN et remplace automatiquement les générations
refusées, avec trois appels au maximum par génération. Les citations restent strictement vérifiées. Une question
refusée n’est jamais affichée ni comptée ; une analyse toujours invalide est classée « non évaluée » et le coach
passe automatiquement à la suivante. Si aucune nouvelle question valide n’est obtenue, la séance est interrompue
avec son bilan disponible, sans consommer le quota de tentatives.

Une notification Moodle est mise en file pour les enseignants inscrits disposant de `mod/aicoach:receivealerts` et
les administrateurs du site. Le cron la remet selon les préférences de notification : cloche activée par défaut,
courriel désactivé par défaut. Elle contient l’activité, l’étape, le nombre de refus et leur motif, sans identité,
réponse ou source d’un apprenant. Les erreurs de fournisseur, crédit ou accès ne provoquent pas ces appels automatiques.

Le dialogue parle des notions à comprendre ensemble, sans supposer que l’apprenant voit le passage source.
Après la dernière relance infructueuse, le coach affiche l’explication préparée avec la question et le raisonnement,
puis laisse la source accessible pour approfondir. Ce résultat reste « à retravailler », jamais « acquis ».
L’explication reste masquée pendant la recherche et n’est pas affichée pour une réponse non évaluée par suite d’une erreur.

L’administration propose cinq styles de chat : Vert, Bleu, Bordeaux, Violet et Personnalisé. Le CSS de chaque
palette est visible en lecture seule ; Personnalisé le rend éditable en conservant la dernière palette sélectionnée.
Le CSS personnalisé est sauvegardé et s’applique à toutes les conversations du site après rechargement.

Aucun changement de schéma ; remplacer les fichiers puis terminer **Administration du site > Notifications** pour
installer la capacité et le fournisseur de notifications. Les remplacements automatiques peuvent consommer du crédit IA.
La version ne prétend pas identifier la cause exacte du rejet signalé : il faut pour cela la réponse et le prompt du rapport IA.

La mise à jour **0.3.4-dev** ajoute **Niveau de langage du coach** aux paramètres de l’activité et capitalise « Arrêtée ».
Le choix guide le vocabulaire et la formulation, sans changer les objectifs, la difficulté ni les critères de compréhension.
La prévisualisation enseignant et le dialogue utilisent la même consigne. Les citations restent recopiées et vérifiées.
Le réglage **Niveau de langage par défaut**, dans l’administration du plugin, préremplit les nouvelles activités.
Sa valeur initiale est 5 ; l’enseignant peut choisir un autre niveau. Les activités existantes conservent leur choix.
La migration ajoute `languagelevel`, avec 5 (adulte, langage courant) pour les activités existantes. Après remplacement
des fichiers, terminer **Administration du site > Notifications**. Les tentatives restent reprenables ; un changement
de niveau s’applique aux prochains messages sans réécrire les échanges antérieurs. [Profils actuels et conversion](docs/LEARNER_SESSION.md#niveau-de-langage).

La mise à jour **0.3.3-dev** adapte les erreurs de validation au parcours étudiant : une analyse refusée est distinguée
d’une question non générée, sans renvoi vers un rapport d’administration. La réponse reste disponible pour une reprise
manuelle. Les consignes IA précisent que la preuve doit être un extrait court, continu et recopié dans la langue originale
de la source, sans traduction ni reformulation. Le contrôle des citations reste inchangé : aucune preuve inventée
n’est acceptée. Cette consigne réduit une ambiguïté du prompt, sans garantir la conformité de chaque réponse du modèle.
Aucun changement de schéma ; les tentatives en cours restent reprenables.
Un échec du passage à la question suivante explique pourquoi le compteur reste inchangé. La consigne demande d’aborder
un autre aspect des objectifs à chaque nouvelle question initiale ; la diversité sémantique reste à vérifier avec le modèle réel.

La mise à jour **0.3.2-dev** adapte la hauteur du dialogue au bandeau inférieur Moodle et à la zone visible.
L’adresse d’envoi est lue dans l’attribut du formulaire : le champ caché `action` ne la masque plus en JavaScript.
Les envois en arrière-plan reçoivent directement le dialogue, sans redirection intermédiaire. Les erreurs distinguent
réseau, serveur, session et réponse inexploitable. Un lien d’actualisation consulte l’état enregistré sans appel IA.
Le bouton **Nouvelle tentative** apparaît seulement si le plafond n’est pas atteint (0 = illimité).
Une tentative en cours peut être remplacée explicitement ; elle n’est clôturée qu’après génération réussie de la nouvelle
question. Les tentatives clôturées restent comptées. Aucun changement de schéma n’est nécessaire depuis 0.3.1.

La mise à jour **0.3.1-dev** ajoute le plafond de relances, fixé à 3 pour les activités et tentatives existantes.
Les tentatives 0.3.0 en cours restent reprenables.

La mise à jour **0.3.0-dev** ajoute les tables de tentatives et d’échanges, ainsi qu’une durée de conservation de 30 jours
par défaut. Remplacer les fichiers et terminer **Administration du site > Notifications**, sans désinstaller l’activité.
Les paramètres, objectifs et sélections de sources existants sont conservés.

Pour mettre à jour une installation du socle `0.1.0-dev`, remplacer les fichiers puis lancer la mise à niveau Moodle. La migration `2026111501` crée la table des références de sources et préserve les paramètres existants. La nouvelle capacité `mod/aicoach:preview` est attribuée par défaut aux enseignants éditeurs et gestionnaires. [Procédure d’essai](docs/TEACHER_PREVIEW.md).

Les objectifs pédagogiques se renseignent uniquement dans l’écran de préparation des sources. Le champ en double est retiré des paramètres de l’activité ; les objectifs existants restent enregistrés et une modification des autres paramètres ne les efface pas.

La version `0.2.3-dev` ajoute des diagnostics précis aux erreurs interceptées : motif du rejet, erreur JSON, champ concerné, longueur et limite, taille et empreinte SHA-256 de la réponse, versions installées et trace sans arguments. Ils passent par le débogage natif de Moodle au niveau **DÉVELOPPEUR**, uniquement pour les utilisateurs autorisés à configurer le site. L’affichage ou l’envoi aux journaux du serveur suit le réglage Moodle. Aucun prompt, réponse complète, clé ou message brut du fournisseur n’est recopié dans ces diagnostics. Le message générique ne demande plus de modifier les objectifs sans preuve. Une réponse `{}` bénéficie d’un message distinct. [Diagnostic et essai](docs/TEACHER_PREVIEW.md#diagnostics-développeur--023-dev).

La version `0.2.2-dev` distingue les erreurs de crédit API, de quota, de limitation temporaire et de configuration du fournisseur. Les messages proposent une action sans afficher les détails bruts du fournisseur. Les rejets distinguent une référence de source inconnue et une citation non conforme ; le prompt précise que la citation doit rester dans la langue originale de la source. Les différences d’espaces et de retours à la ligne sont tolérées, puis la citation est remplacée par l’extrait original vérifié. Les changements de mots restent refusés. Moodle peut masquer la cause précise : une réponse 429 sans détail reste alors décrite comme une limite d’utilisation à vérifier.

La version `0.2.1-dev` corrige une erreur de programmation lors de la préparation des sources après l’initialisation du thème. Depuis `0.2.0-dev`, remplacer les fichiers puis terminer la mise à niveau dans **Administration du site > Notifications**. Ne pas désinstaller l’activité : les paramètres et sélections existants sont conservés. Aucun changement de schéma n’est nécessaire.

Le nom du dossier installé doit être `aicoach`, pas `moodle-mod_aicoach`.

## Documents

- [Parcours apprenant socratique et essais](docs/LEARNER_SESSION.md)
- [Architecture et décisions](docs/ARCHITECTURE.md)
- [Plan de développement et critères d'acceptation](docs/ROADMAP.md)
- [Tests et environnement](docs/TESTING.md)
- [Essai de la préparation enseignant](docs/TEACHER_PREVIEW.md)
- [Données et confidentialité](docs/PRIVACY.md)
- [Mise en place du dépôt GitHub privé](docs/GITHUB_SETUP.md)
- [Vérifications réellement exécutées](docs/VALIDATION.md)

## Licence

L’édition bêta destinée aux testeurs invités est proposée sous la [licence d’évaluation EDUNOVER](LICENCE-BETA.md). La version testée, les sites autorisés et l’échéance sont convenus avec le testeur avant remise du ZIP. Les copies déjà distribuées sous GPL conservent cette licence. Les composants tiers conservent leurs licences respectives.

## Leçon, Wiki et Base de données

Dans **Préparer les sources**, dépliez l’activité et cochez les éléments à utiliser. Vous pouvez les combiner avec les autres sources du cours.

| Activité | Élément sélectionnable | Référence dans le coach |
|---|---|---|
| Leçon | Une page de contenu. Les questions, réponses et boutons de navigation sont exclus. | Page de la leçon |
| Wiki | Une page du wiki. Les droits du lecteur sur le wiki individuel ou de groupe s’appliquent à chaque lecture. | Version actuelle de la page |
| Base de données | Un champ Texte ou Zone de texte d’une fiche précise. Si l’approbation est activée, seules les fiches approuvées sont proposées. | Fiche et nom du champ |

Dans une Base de données, **Tout sélectionner** coche les champs textuels de toutes les fiches disponibles, même repliées. On peut ensuite décocher une fiche entière ou un champ précis. La sélection enregistrée porte sur les champs présents au moment du choix. Les champs cochés dans une même Base de données comptent ensemble pour une source sur les 20 autorisées.

La case située entre la flèche et le titre indique la sélection même lorsque l’activité, la discussion ou la fiche est repliée. Elle est vide si aucun élément n’est sélectionné, affiche un tiret pour une sélection partielle et une coche pour une sélection complète. Cliquer dessus sélectionne ou désélectionne tout le groupe. La flèche et le titre ouvrent ou referment la liste. Dans un Dossier, un Glossaire, une Leçon ou un Wiki, chaque élément coché compte individuellement.

Une leçon protégée exige que l’apprenant ait déjà saisi le mot de passe dans Moodle. Une leçon chronométrée nécessite une tentative active. Pour une base de données, les dates de consultation, les groupes et le seuil de fiches à déposer avant de consulter celles des autres s’appliquent.

## Paquetages IMS Content et SCORM 1.2

Dans « Préparer les sources », l’enseignant retrouve le sommaire du paquetage. Il peut cocher une unité, un chapitre ou le paquetage entier. AI Coach lit les pages HTML locales et les documents PDF, DOCX et PPTX référencés par le manifeste. La prévisualisation et les citations indiquent le paquetage et le chemin de l’unité. Les titres de regroupement organisent la sélection.

Pour SCORM 1.2, le lecteur utilise les fichiers locaux et les unités de l’organisation par défaut. Il écarte les branches masquées, les prérequis, les lancements paramétrés, les évaluations reconnues et les lecteurs qui construisent leur contenu en JavaScript. Les dates d’ouverture et de fermeture s’appliquent. Les paquetages verrouillés après la dernière tentative sont écartés lorsque le nombre de tentatives est limité. La lecture dans AI Coach ne lance aucune tentative SCORM.

Les pistes WebVTT et SRT explicitement associées à un lecteur HTML du paquetage sont sélectionnables par langue ou libellé. Les citations des sous-titres comportent un intervalle de temps. Un média seul sans piste exploitable porte une étiquette rouge pastel. Les fichiers externes, les liens de navigation et les fichiers voisins du média ne sont pas parcourus.

## URL, H5P et Forum

Ce lot réunit les cartes [URL #34](https://github.com/edunover/moodle-mod_aicoach/issues/34), [H5P #35](https://github.com/edunover/moodle-mod_aicoach/issues/35) et [Forum #38](https://github.com/edunover/moodle-mod_aicoach/issues/38).

| Source | Sélection et limites | Référence affichée |
|---|---|---|
| URL | Page publique ou lien direct vers un PDF, DOCX ou PPTX. Profondeur zéro, trois redirections au maximum, 5 Mio au total. Le lecteur récupère la source à la lecture et applique la politique HTTP du site. | Titre et adresse finale |
| H5P natif | Diapositives de Course Presentation en navigation libre, pages d’Interactive Book, blocs de Page/Column et panneaux d’Accordion. Le lecteur extrait les champs de texte explicatif reconnus. Quiz, corrigés, médias et tentatives sont exclus. | Activité Moodle et unité |
| Forum | Messages choisis individuellement, par discussion ou avec « Tout sélectionner ». Le lecteur applique les droits Moodle, notamment les groupes, les discussions temporisées et le fonctionnement des forums questions-réponses. Réponses privées, messages supprimés et pièces jointes sont exclus. | Discussion et lien vers le message |

Un nouveau message reste à sélectionner. Si une unité H5P change de contenu ou de position, il faut vérifier sa sélection. Lors d’une restauration sans les messages du Forum, le coach signale les références manquantes. La prévisualisation permet de relire le texte qui pourra être transmis au fournisseur IA, y compris les données personnelles que les auteurs auraient écrites dans leurs messages.

## Glossaire, Word et PowerPoint

Dans la préparation, dépliez le Glossaire et cochez les entrées approuvées à utiliser. Le coach cite le concept et sa définition. Si Moodle restaure le glossaire sans ses entrées, l’enseignant est invité à revoir la sélection.

Pour Word et PowerPoint, déposez le document comme ressource **Fichier**. Le coach lit le texte et les tableaux du DOCX dans l’ordre du document. Pour un PPTX, la référence indique le numéro et le titre éventuel de la diapositive. Les notes du présentateur et les diapositives masquées sont exclues. La prévisualisation signale les diapositives visibles uniquement graphiques.

La page de sélection indique « Disponible mais non affiché sur la page de cours » à côté des activités accessibles par lien direct. Le coach revérifie les droits de l’apprenant à chaque lecture. Pour une Zone texte et média disponible par lien direct, la citation ouvre le texte dans AI Coach.

## PDF locaux

Les ressources **Fichier** dont le fichier principal est un PDF déposé dans Moodle sont sélectionnables.
Le lecteur est inclus dans le ZIP : aucune installation Composer ni commande système supplémentaire.
Limites : 5 Mio et 100 pages par PDF, 20 ressources et, par défaut, 500 000 octets/1 000 passages pour le corpus complet.
Les plafonds du corpus sont réglables par l’administrateur. Chaque question reçoit des extraits sélectionnés,
limités par défaut à 16 000 octets. Voir [la sélection des sources et ses tests](docs/SOURCES_VOLUMINEUSES.md).
Le texte est extrait par page puis présenté à l’enseignant avant toute génération. Le fichier PDF lui-même n’est pas envoyé à l’IA.
Les images, schémas, pages scannées et pièces jointes ne sont pas interprétés. Un PDF entièrement scanné doit recevoir une couche OCR
avant son dépôt. Les PDF chiffrés, illisibles ou trop complexes ont des messages dédiés. Les alias de dépôts externes ne sont pas suivis.

La bibliothèque embarquée est Smalot PDFParser 2.13.1 (LGPL v3+), isolée dans l’espace de noms du plugin ; provenance et adaptations
sont documentées dans `thirdparty/pdfparser/README.aicoach.md`. Les extensions PHP mbstring, iconv et zlib sont requises.

Depuis `0.2.5-dev`, quelques glyphes indéchiffrables ne bloquent plus un PDF par ailleurs lisible :
les séquences invalides sont marquées `�`, les caractères de contrôle remplacés par des espaces.
Un avertissement global et un avertissement par page invitent à relire le texte avant la génération.
La tolérance est limitée à 32 caractères et 1 % du texte de chaque page ; au-delà, le document reste refusé.
Les accents valides ne sont pas convertis. Une citation contenant le marqueur `�` d’une page réparée est refusée.
Le lecteur ne reconstitue pas les symboles perdus : utiliser une autre version du PDF si leur absence change le sens.
La correction 0.2.5 ne changeait pas le schéma ; la mise à jour 0.3.0 ajoute les tables du parcours apprenant.
