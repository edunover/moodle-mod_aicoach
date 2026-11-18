# Vérifications des 16 au 18 novembre 2026


## Préparation 0.4.4-dev : corpus volumineux et sélection de contexte

Validation du 18 novembre 2026, build `2026111803`.
Commit fonctionnel testé : `37ad5bd58a2f2f13b45f6606e6e1552f8cbb262d`.
[Exécution GitHub Actions 44341766546](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44341766546).
Les 14 jobs passent : **226 tests PHPUnit dans chacune des 13 combinaisons Moodle/PHP**,
soit 2 938 exécutions, et **19 scénarios navigateur** (40,5 s).
La syntaxe, les standards Moodle, PHPDoc et la structure passent aussi sur toute la matrice.

| Moodle installé | PHP testé | Assertions par exécution PHPUnit |
| --- | --- | ---: |
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 4 241 |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 4 664 |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 4 664 |
| 5.2.5+ | 8.3.36, 8.4.27 | 4 664 |
| 5.3.1+ | 8.3.36, 8.4.27 | 4 664 |

Base PostgreSQL 17.12. Les versions exactes sont celles observées dans les journaux de cette exécution.
Les 12 nouvelles méthodes et les deux tests de limites adaptés sont décrits dans
[SOURCES_VOLUMINEUSES.md](SOURCES_VOLUMINEUSES.md), avec leurs entrées et résultats attendus.

Contrôles locaux : syntaxe de 128 fichiers PHP ; 13 contrôles de politiques ; sept vérifications ciblées
sur la reconstruction UTF-8, les trois budgets, la rotation et les grands PDF ; parité de 274 clés FR/NL/EN
et de leurs variables ; syntaxe JavaScript, schéma XML, icônes identiques et `git diff --check`.

Les tests IA utilisent des réponses simulées et ne consomment pas de crédit API. Ils prouvent le bornage,
les vérifications de citations, les transitions, les droits et la compatibilité des anciennes références.
La pertinence pédagogique des extraits et questions, ainsi que les nouveaux panneaux dans le thème du site,
restent à vérifier manuellement. Aucun index sémantique ni traduction des objectifs n’est ajouté.
Le texte complet reste disponible, mais une courte tentative ne garantit pas la couverture de toutes les notions.
Les mises à jour documentaires postérieures à ce commit ne changent pas les fichiers applicatifs testés.


## Préparation 0.4.3-dev : précisions, critères explicites et repères pédagogiques

Validation du 18 novembre 2026, build `2026111802`.
Commit fonctionnel testé : `7b4165a72f93130aca11ea4ecd58c3dffb1fbaeb`.
[Exécution GitHub Actions 44333449646](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44333449646).
Les **214 tests PHPUnit passent sur les 13 combinaisons Moodle/PHP**, avec 3 922 assertions sur Moodle 4.5
et 4 345 sur les autres branches. La matrice couvre Moodle 4.5.16+ (PHP 8.1.34/8.2.35/8.3.36),
5.0.12 et 5.1.9+ (8.2.35/8.3.36/8.4.27), 5.2.5+ et 5.3.1+ (8.3.36/8.4.27), PostgreSQL 17.12.
La syntaxe, les standards Moodle, PHPDoc et la structure du plugin passent sur toute la matrice.
Les **19 scénarios de navigateur passent**, sous Google Chrome 157.0.8103.50 (moteur Chromium),
sur le commit `fe48919db40899b0d22bcb9a3b43cbcb20a73736` :
[exécution 44335837789](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44335837789).
Ils incluent la lisibilité des repères en 390×844, le bouton au-dessus du pied de page fixe,
l’actualisation après envoi, et l’absence des repères dans le dialogue ordinaire.

Le premier contrôle navigateur a expiré pendant le téléchargement de paquets Ubuntu, avant tout scénario.
Le lancement CI utilise désormais Chrome s’il est déjà installé ; le téléchargement de Chromium reste le repli.
Les fichiers applicatifs et tests PHPUnit sont identiques entre les deux commits ci-dessus.

Contrôles locaux : syntaxe de 125 fichiers PHP, syntaxe JS des scénarios et de leur serveur,
13 contrôles sans Moodle, parité de 258 clés FR/NL/EN, schéma XML, icônes identiques et `git diff --check`.
Les 12 nouvelles méthodes PHPUnit et les scénarios de navigateur sont décrits avec leurs entrées et résultats
attendus dans [CLARIFICATIONS_ET_REPERES.md](CLARIFICATIONS_ET_REPERES.md).
Les tests existants de création/modification, de migration et de sauvegarde/restauration sont complétés.

Les fournisseurs sont simulés. Les assertions vérifient les consignes envoyées, le contrat des réponses,
les compteurs, les droits, les profils historiques et les niveaux réellement appliqués ; elles ne démontrent
pas à elles seules la qualité pédagogique d’un modèle réel. L’essai manuel doit vérifier les demandes de contexte
et le cas « quel outil ? → page » dans une nouvelle tentative. Les anciens bilans ne sont pas réévalués.
Seuls le choix du navigateur CI et ce compte rendu suivent le commit fonctionnel testé.



## Préparation 0.4.2-dev : icône au trait fin

Validation du 18 novembre 2026, build `2026111801`.
Commit testé : `15351005cabe3f0d8c3a378978d8308f55a634dc`.
[Exécution GitHub Actions 44324557261](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44324557261) :
**14 jobs réussis**, dont 17 scénarios Chromium et 202 tests PHPUnit sur chacune des 13 combinaisons Moodle/PHP.
La matrice reste Moodle 4.5.16+ (PHP 8.1.34/8.2.35/8.3.36), 5.0.12 et 5.1.9+ (8.2.35/8.3.36/8.4.27),
5.2.5+ et 5.3.1+ (8.3.36/8.4.27), avec PostgreSQL 17.12.
PHPUnit compte 3 645 assertions par combinaison 4.5, 4 005 pour les autres.

Le dessin livré est un SVG sur une grille 24 × 24, avec contour de 1 unité, visage transparent,
deux yeux, un sourire simple et une antenne. `icon.svg` et `monologo.svg` sont identiques.
Le test de navigateur existant est adapté au nouveau dessin : aux tailles 24, 32 et 64 px, les traits du visage
et de la bulle restent visibles, l’intérieur reste transparent, et le filtre monochrome conserve ces espaces.
Les contrôles XML/SVG et de syntaxe JS/PHP passent aussi localement. La logique pédagogique ne change pas.

Pour l’essai manuel, mettre à jour le plugin puis comparer l’icône aux activités Forum, Atelier et Page dans le sélecteur,
et vérifier le titre de l’activité ainsi que l’avatar du chat. Si l’ancien dessin reste affiché, purger les caches Moodle.
Le rendu dans le thème installé reste à confirmer par le propriétaire. Seul ce compte rendu suit le commit testé.


## Préparation 0.4.1-dev : progressions des questions

Validation du 18 novembre 2026, build `2026111800`.
Commit fonctionnel testé : `b164af79fd879882a2aacab411b0f488afbf0af8`.
[Exécution GitHub Actions 44303976353](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44303976353) :
**14 jobs réussis**, aucun appel IA payant.

| Moodle exécuté | PHP exécutés | PHPUnit par combinaison |
|---|---|---|
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 202 tests, 3 645 assertions |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 202 tests, 4 005 assertions |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 202 tests, 4 005 assertions |
| 5.2.5+ | 8.3.36, 8.4.27 | 202 tests, 4 005 assertions |
| 5.3.1+ | 8.3.36, 8.4.27 | 202 tests, 4 005 assertions |

PostgreSQL 17.12 pour les 13 combinaisons. Syntaxes PHP/JS, standard Moodle, PHPDoc et structure du plugin validés.
Les 17 tests Chromium passent. Contrôles locaux : syntaxe des 125 fichiers PHP suivis, 13 contrôles de règles pures,
248 clés FR/NL/EN identiques sans doublon, vérification des différences Git.

Onze tests PHPUnit ajoutés vérifient les trois modes dans les prompts réellement construits et les tentatives
persistantes, les bornes 1–3, les séries courtes, la distinction entre réussite autonome et aidée,
les relances sans changement prématuré, les questions non évaluées, les pannes et remplacements,
les doubles soumissions, les réglages modifiés, la prévisualisation, le bilan et la colonne CSV par question.
[Tableau des noms, entrées et sorties attendues et scénario manuel](PROGRESSION.md).

Le premier passage a détecté un doublon de numéro de tentative dans les données du nouveau test de rapport.
Le test crée maintenant deux numéros distincts pour comparer les modes Bilan et Complète ; toute la matrice a été relancée.
Aucune modification du code fonctionnel n’a été nécessaire après ce premier passage.

La difficulté est déterminée par le serveur entre les questions initiales. Le fournisseur reçoit le niveau demandé,
mais les tests avec réponses simulées ne valident pas la difficulté pédagogique ou la justesse de l’analyse du modèle réel.
Ces deux points restent à apprécier lors des essais manuels. Aucun nouvel appel payant n’a été réalisé ici.

La livraison ne modifie pas le schéma de données et conserve l’empreinte des tentatives constantes existantes.
Elle inclut les évolutions de la 0.4.0 et ajoute le niveau de chaque question dans les bilans conservés et les rapports.
Seul ce compte rendu est ajouté après le commit fonctionnel testé. Cette préparation reste une version de développement.


## Préparation 0.4.0-dev : sauvegarde, import et logo recolorable

Validation du 17 novembre 2026, build `2026111707`.
Commit fonctionnel testé : `f7482f3a676e7abecd5a4439b2affbfd1f9d5b6c`.
[Exécution GitHub Actions 44145707524](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44145707524) :
**14 jobs réussis**, aucun appel IA payant.

| Moodle exécuté | PHP exécutés | PHPUnit par combinaison |
|---|---|---|
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 191 tests, 3 001 assertions |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 191 tests, 3 133 assertions |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 191 tests, 3 133 assertions |
| 5.2.5+ | 8.3.36, 8.4.27 | 191 tests, 3 133 assertions |
| 5.3.1+ | 8.3.36, 8.4.27 | 191 tests, 3 133 assertions |

PostgreSQL 17.12 pour toute la matrice. Syntaxes PHP/JS, standard Moodle, PHPDoc et structure du plugin validés.
Les 17 tests Chromium passent, dont la transparence des yeux, du sourire et du fond de la bulle sous recoloration.
Contrôles locaux complémentaires : 13 smoke checks, XML/SVG valides et 247 clés identiques en FR/NL/EN.

Onze tests PHPUnit ajoutés couvrent les vrais allers-retours MBZ et l’import natif : références réassociées après
restauration des autres modules, Page/Livre/PDF lisibles, fichiers de description, liens réécrits,
source omise dans chaque assistant, duplication dans le même cours, blocage élève puis validation enseignant,
absence de rapprochement par titre ou ancien numéro étranger, exclusion des données élèves et migration.
[Tableau des entrées/sorties et essais manuels](BACKUP_RESTORE.md).

Les tests ont identifié que l’option native `userscompletion` fonctionne indépendamment de `userinfo`.
Le coach désactive donc localement les états d’achèvement et journaux de l’activité lors de la sauvegarde/restauration ;
la règle configurée et l’achèvement des autres activités sont conservés. Le test vérifie aussi l’absence des fichiers
`completion.xml`, `logs.xml` et `logstores.xml` du coach dans l’archive.

Le logo 0.3.9 contenait des aplats blancs que le thème recolorait comme le violet. La 0.4.0 utilise de vrais évidements
transparents dans `icon.svg` et `monologo.svg`. Le rendu exact dans le thème du site reste à confirmer manuellement.
Les essais manuels de transfert entre deux sites distincts restent à effectuer ; les tests automatisés exécutent
les restaurations entre cours d’un même site de test et contrôlent séparément le refus de réutilisation d’IDs étrangers.

La sauvegarde des tentatives, dialogues et bilans individuels n’est pas implémentée dans ce lot.
Les paramètres administratifs du fournisseur IA et du style restent ceux du site de destination.
Cette version est une livraison de développement à tester ; aucune fusion dans `main` ni release GitHub n’est effectuée.


## Préparation 0.3.9-dev : logo simplifié

Le logo simplifié du commit [`15f301d9b51d44c27a420e8ad9f61015c8d486d5`](https://github.com/edunover/moodle-mod_aicoach/commit/15f301d9b51d44c27a420e8ad9f61015c8d486d5)
remplace l’ancienne version détaillée. Le fichier est repris à l’identique, à l’ajout d’un saut de ligne final près.
Le même `pix/icon.svg` est utilisé par l’icône d’activité et l’avatar du chat. Le build `2026111706` permet à Moodle
de détecter la mise à jour ; aucune logique d’achèvement ni migration de données ne change.

Contrôles ciblés : XML/SVG valide, grille 64 × 64, aucun script ou lien externe, syntaxe PHP de `version.php`,
correspondance avec le fichier GitHub sélectionné et contenu du ZIP. Les tests fonctionnels de référence restent
ceux de la 0.3.8 ci-dessous : ils n’ont pas été relancés pour ce remplacement d’image et l’incrément de version.
Le rendu visuel du nouveau logo reste à confirmer dans Moodle après la mise à jour.

Le propriétaire a confirmé que la condition d’achèvement apparaît à la bonne place. Cette confirmation ne vaut
pas encore validation de son déclenchement dans une tentative réelle.

## Préparation 0.3.8-dev : achèvement de participation

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44137592818), sur le commit
`8002d2049755568e659ab6aa53399b8020675647` de la [pull request n° 19](https://github.com/edunover/moodle-mod_aicoach/pull/19).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 180 tests, 2 825 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 180 tests, 2 957 assertions : OK |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 180 tests, 2 957 assertions : OK |
| 5.2.5+ | 8.3.36, 8.4.27 | 180 tests, 2 957 assertions : OK |
| 5.3.1+ | 8.3.36, 8.4.27 | 180 tests, 2 957 assertions : OK |

Les 14 jobs sont au vert : installation, syntaxe, code Moodle, PHPDoc, structure, 180 tests PHPUnit par combinaison
(2 340 exécutions) et 16 scénarios Chromium. La suite compte 23 fichiers de tests. Les 243 clés FR/NL/EN concordent.
Les appels IA sont simulés, sans consommation de crédit. Les 73 fichiers PHP du plugin passent aussi la syntaxe locale,
et les 13 contrôles de règles pures passent hors Moodle.

Les 13 méthodes ajoutées vérifient notamment l’enregistrement natif de l’achèvement après une tentative complète,
indépendamment de la justesse des réponses et du mode de conservation. Elles couvrent les questions et relances en cours,
les arrêts, interruptions, expirations, la portée utilisateur/activité, le recalcul d’un historique antérieur,
la purge du dialogue, une tentative ultérieure, le suivi manuel/désactivé, le verrouillage, les noms de champs
suffixés du formulaire et la migration sans activation des activités existantes.
[Tableau des entrées et résultats attendus et essai manuel](COMPLETION.md).

Seul ce compte rendu a été ajouté après le commit testé pour la préparation 0.3.8. Le ZIP contient les quatre profils de langage
et l’achèvement, sur une branche issue de la PR n° 18. Il n’est pas une publication de version stable.
Le parcours visuel dans une véritable instance Moodle, le rapport d’achèvement et les restrictions d’accès sont
à vérifier manuellement avec un compte étudiant ; les scénarios Chromium portent sur le fil de discussion isolé.

## Préparation 0.3.7-dev : quatre profils de langage

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44133056308), sur le commit
`2f6a6858e4b01dd1c26392b0f7574fd80d0a407b` de la [pull request n° 18](https://github.com/edunover/moodle-mod_aicoach/pull/18).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 167 tests, 2 667 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 167 tests, 2 799 assertions : OK |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 167 tests, 2 799 assertions : OK |
| 5.2.5+ | 8.3.36, 8.4.27 | 167 tests, 2 799 assertions : OK |
| 5.3.1+ | 8.3.36, 8.4.27 | 167 tests, 2 799 assertions : OK |

Les 14 jobs sont au vert : installation, syntaxe, code Moodle, PHPDoc, structure, 167 tests PHPUnit sur chacune
des 13 combinaisons (2 171 exécutions) et 16 scénarios Chromium. Les 241 clés FR/NL/EN concordent.
La suite compte 22 fichiers de tests. Les appels IA restent simulés, sans consommation de crédit.

Les tests couvrent les quatre choix du formulaire, le défaut administrateur, le rejet des anciens identifiants
en saisie et la propagation des consignes aux prévisualisations, questions et relances en FR/NL/EN.
La langue de session des tests est explicite, sans téléchargement des packs de langue du cœur.
Les citations et la difficulté restent inchangées. Les tests ne jugent pas la qualité du texte produit par un modèle réel.

La migration `2026111704` convertit les six anciens réglages et le défaut du site, conserve les nouveaux identifiants
lors d’une reprise, préserve intégralement les enregistrements de tentatives et garde leur historique de langage.
Un rapport et son CSV peuvent combiner anciens niveaux, période inconnue et nouveaux profils sans confusion de libellés.
Les tentatives actives continuent après migration ; le prochain message utilise le profil courant.

Après le commit testé, seul ce compte rendu a été ajouté. La préparation reste sur sa branche de proposition.
Une relecture comparative avec le fournisseur réel est nécessaire :
[essai des profils](LEARNER_SESSION.md#essai-du-réglage-de-langage).
« Très accessible — inspiré du FALC » ne constitue pas une validation FALC.

## Version 0.3.6-dev : rapport enseignant, CSV et identité du coach

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44126241000), sur le commit
`dc4f5aecff043e810349b45b8e75b1878239ae1c` de la [pull request n° 17](https://github.com/edunover/moodle-mod_aicoach/pull/17).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 165 tests, 2 416 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 165 tests, 2 494 assertions : OK |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 165 tests, 2 494 assertions : OK |
| 5.2.5+ | 8.3.36, 8.4.27 | 165 tests, 2 494 assertions : OK |
| 5.3.1+ | 8.3.36, 8.4.27 | 165 tests, 2 494 assertions : OK |

Les 13 combinaisons ont réussi installation, syntaxe PHP/JS, code Moodle, PHPDoc, structure et PHPUnit :
2 145 exécutions de tests, avec 165 méthodes réparties dans 22 fichiers. Les 16 tests Chromium passent également.
Les 14 jobs sont au vert. Les appels IA sont simulés ; aucun crédit fournisseur n’a été consommé.

Les contrôles ajoutés vérifient :

- les paramètres historiques du rapport, la pagination de 52 tentatives et l’export de toutes les pages ;
- l’accès enseignant sans droit de tentative, le refus des étudiants et des enseignants d’un autre cours,
  ainsi que les identifiants de tentatives d’une autre activité ;
- les groupes séparés imposés, les enseignants sans groupe et la même restriction dans le CSV ;
- les modes Aucune, Bilan et Complète, les données expirées, et l’absence de prompts, citations internes,
  réponses attendues privées, empreintes et clés de démarrage dans les résultats et exports ;
- le CSV UTF-8 à 17 colonnes, les accents, guillemets, points-virgules et sauts de ligne, et la neutralisation
  de sept cas de préfixes interprétables comme formules par un tableur ;
- les niveaux de langage enregistrés au démarrage, à l’analyse et à la question suivante, sans réécrire
  les valeurs passées ; une période antérieure non enregistrée reste signalée ;
- le nom facultatif du coach, la limite de 100 caractères, les valeurs du formulaire, le retour au nom traduit,
  l’échappement HTML et sa conservation après envoi AJAX et rechargement ;
- la migration des activités et tentatives existantes, sans attribuer de niveau de langage historique supposé.

Les 237 clés FR/NL/EN concordent. Le SVG est celui préparé dans la proposition n° 15, sans ressource externe ;
les déclarations et la licence propres à l’ancienne icône Bootstrap ont été retirées. La migration `2026111703`
ajoute le nom du coach et l’historique des niveaux de langage. Terminer la mise à jour dans les notifications Moodle ;
purger les caches si l’ancienne icône demeure affichée.

Après le commit testé, seul ce compte rendu a été ajouté. L’essai visuel du rapport, du CSV dans le tableur utilisé
et de l’icône dans le thème réel reste à effectuer : [procédure manuelle](TEACHER_REPORT.md).
La progression constante reste la seule disponible dans le parcours apprenant ; les progressions croissante et adaptative
ne sont pas activées par cette version.

## Version 0.3.5-dev : reprise automatique, explications, langues et CSS du chat

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44117250029), sur le commit
`97498e589d880878a8c1c92e72d5aaf5805f2284` de la [pull request n° 14](https://github.com/edunover/moodle-mod_aicoach/pull/14).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 156 tests, 2 184 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 156 tests, 2 262 assertions : OK |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 156 tests, 2 262 assertions : OK |
| 5.2.5+ | 8.3.36, 8.4.27 | 156 tests, 2 262 assertions : OK |
| 5.3.1+ | 8.3.36, 8.4.27 | 156 tests, 2 262 assertions : OK |

Les 13 combinaisons ont réussi installation, syntaxe PHP/JS, code Moodle, PHPDoc, structure et PHPUnit :
2 028 exécutions de tests, avec 156 méthodes réparties dans 21 fichiers. Les 15 tests Chromium passent également.
Les 14 jobs sont au vert. Les appels IA sont simulés ; aucun crédit fournisseur n’a été consommé.

Les nouveaux contrôles et scénarios adaptés couvrent :

- citation invalide, JSON inexploitable ou question répétée suivis d’un remplacement valide : poursuite dans la même
  action, sans nouvelle réponse de l’apprenant, sans doublon ni incrément supplémentaire du compteur ;
- trois refus successifs de question : fin avec bilan disponible, aucune question refusée enregistrée, quota restauré
  et bouton de nouvelle tentative disponible ;
- trois refus d’analyse, avant ou après une relance : réponse conservée une seule fois, résultat non évalué,
  ancien commentaire retiré, absence d’explication attribuée à tort et question suivante demandée automatiquement ;
- changement de source entre deux appels : arrêt avant d’envoyer un nouveau prompt ; les erreurs de crédit restent
  sur le parcours de reprise explicite et ne déclenchent pas ces remplacements ;
- notification native aux administrateurs et enseignants inscrits autorisés, exclusion des étudiants, enseignants
  d’un autre cours, comptes suspendus et droits retirés ; activité supprimée ignorée ;
- données de tâche limitées au diagnostic fixe, sans identifiant d’apprenant ni réponse ; métadonnées Privacy API
  déclarant le sous-système de messagerie ;
- explication cachée pendant la recherche puis affichée après les relances infructueuses, échappée et non dupliquée
  dans le fil ou le bilan ; distinction maintenue entre réponse comprise et notion à retravailler ;
- langue FR/NL/EN transmise aux deux parcours IA, citations inchangées et consigne évitant les références à un passage
  invisible ; concordance des 208 clés et des variables des trois dictionnaires ;
- quatre CSS de palettes distincts, défaut vert, choix personnalisé conservé, paramètres invalides ramenés au défaut
  et présence des cinq choix et du champ CSS dans le véritable formulaire d’administration Moodle ;
- dans Chromium : sélection d’une palette → CSS en lecture seule ; passage à Personnalisé → même CSS éditable ;
  changement de palette → CSS remplacé ; réouverture en mode personnalisé → contenu sauvegardé conservé.

Vérifications locales : syntaxe de 67 fichiers PHP propres au plugin, scripts JavaScript, 13 contrôles autonomes,
diff sans erreur d’espacement. Les contrastes du texte blanc sur les en-têtes et boutons des palettes vont de
5,67:1 à 10,30:1. Cette mesure ne constitue pas un audit d’accessibilité et ne couvre pas le CSS personnalisé.

La version `2026111702` n’ajoute pas de champ en base. La mise à niveau Moodle enregistre la capacité et le fournisseur
de notifications ; le cron est nécessaire à leur remise. Après le commit testé, seuls les documents ont été complétés.

**Limites :** les tests valident les consignes, les contrôles et les transitions du logiciel, pas la qualité pédagogique
d’un modèle réel. Le navigateur utilise un serveur de test isolé avec les vrais gabarits et scripts du plugin ;
les couleurs personnalisées et le thème du site restent à essayer sur l’instance de test. Les remplacements internes
peuvent consommer jusqu’à trois appels fournisseur par génération. La cause exacte du rejet initial signalé n’a pas
été identifiée faute de réponse brute correspondante ; la vérification des citations reste stricte.

## Version 0.3.4-dev : niveaux de langage et défaut administrateur

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44103075574), sur le commit
`45127dc05f03f0234f15fe56bf5dfbdcd309253d` de la [pull request n° 13](https://github.com/edunover/moodle-mod_aicoach/pull/13).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 145 tests, 1 072 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 145 tests, 1 132 assertions : OK |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 145 tests, 1 132 assertions : OK |
| 5.2.5+ | 8.3.36, 8.4.27 | 145 tests, 1 132 assertions : OK |
| 5.3.1+ | 8.3.36, 8.4.27 | 145 tests, 1 132 assertions : OK |

Les 13 combinaisons ont réussi installation, syntaxe PHP/JS, code Moodle, PHPDoc, structure et PHPUnit, soit
1 885 exécutions de tests. Les 145 méthodes sont réparties dans 18 fichiers. Le job Chromium a réussi ses 13 tests.
Les 14 jobs sont au vert. Les appels IA sont simulés et ne consomment aucun crédit fournisseur.

Les contrôles ajoutés vérifient :

- les six niveaux autorisés et le rejet des valeurs hors limites, fractionnaires, vides ou nulles ;
- le défaut administrateur pour la création, le choix explicite de l’enseignant et la conservation des activités
  existantes quand le défaut du site change ou qu’une mise à jour omet le champ ;
- le retour au niveau 5 si le réglage du site est absent ou invalide ;
- les six options et la valeur sélectionnée dans le véritable formulaire Moodle, séparément des trois difficultés ;
- la transmission de chaque niveau à la prévisualisation, à la première question et au coaching, sans changer
  la langue demandée, la difficulté ni le contrôle des citations ;
- le rejet d’un ancien jeton de prévisualisation après changement de niveau ;
- la migration d’une activité existante vers le niveau 5 et la reprise intacte de sa tentative ;
- l’application d’un changement de niveau au prochain message d’une tentative en cours, sans changer sa question
  initiale ni créer de tentative supplémentaire.

Les libellés utilisent 6–10 ans, 10–15 ans, 15–18 ans, 18–23 ans, adulte en langage courant et adulte en langage
académique. Les âges sont des repères de rédaction. Le statut français est « Arrêtée ».

Vérifications locales : syntaxe de 58 fichiers PHP propres au plugin, 13 contrôles autonomes, 180 clés FR/EN
concordantes et ordonnées, schéma XML et diff sans erreur d’espacement. La migration `2026111701` ajoute
`aicoach.languagelevel`, avec 5 pour les activités existantes. Le défaut du site concerne les nouvelles activités.
Après le commit testé, seuls ce rapport et les instructions d’essai manuel ont été complétés.

**Limite :** les tests confirment les consignes transmises et le comportement du logiciel ; la qualité du registre
effectivement produit par le modèle doit être relue avec le fournisseur réel. Le propriétaire a confirmé le bon
fonctionnement du parcours précédent avant cette modification. [Essai des profils et du défaut](LEARNER_SESSION.md#essai-du-réglage-de-langage).

## Version 0.3.3-dev : erreurs apprenant, citations et passage à la question suivante

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/44092241643), sur le commit
`e1cf3d93a11b170314577808b2b87221cb484ffa` de la [pull request n° 12](https://github.com/edunover/moodle-mod_aicoach/pull/12).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16+ | 8.1.34, 8.2.35, 8.3.36 | 138 tests, 879 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 138 tests, 882 assertions : OK |
| 5.1.9+ | 8.2.35, 8.3.36, 8.4.27 | 138 tests, 882 assertions : OK |
| 5.2.5+ | 8.3.36, 8.4.27 | 138 tests, 882 assertions : OK |
| 5.3.1+ | 8.3.36, 8.4.27 | 138 tests, 882 assertions : OK |

Les 13 combinaisons ont réussi installation, syntaxe PHP/JS, code Moodle, PHPDoc, structure et PHPUnit.
Le job Chromium a réussi ses **13 tests**, dont les deux nouveaux scénarios de passage à la question suivante.
Les 14 jobs sont au vert. Les appels IA sont simulés : aucun crédit fournisseur consommé.

Les nouveaux tests vérifient :

- le rejet d’une citation d’analyse reformulée, avec conservation de la réponse, sans appréciation, relance ou tentative
  supplémentaire ; la reprise explicite analyse la même réponse sans la dupliquer ;
- le dialogue français avec une preuve anglaise, la restitution des espaces originaux et le refus des traductions,
  reformulations, changements de ponctuation ou assemblages non continus ;
- les messages FR/EN adaptés à l’analyse, à la génération initiale et à l’échec du passage à la question suivante,
  sans diagnostic privé ni instruction de consultation d’un rapport administratif pour les erreurs de validation ;
- la conservation de la position 1 après une génération suivante vide ou répétée, puis le passage à la position 2
  après une génération valide, avec historique intact et compteur sur 10 ;
- le rendu du compteur courant plutôt que celui du premier message du fil ;
- dans Chromium, le POST « next », le compteur 1 → 2, le nouveau texte, l’échec visible, la reprise manuelle et le
  maintien de la position après rechargement, avec les vrais gabarits et JavaScript du plugin.

Le contrôle des citations n’est pas assoupli. Les consignes séparent la langue du dialogue de celle des preuves et
demandent un autre aspect des objectifs pour la question suivante. Elles ne garantissent ni la conformité de chaque
réponse du modèle ni la diversité sémantique des questions.

**Limites :** la réponse IA brute correspondant au rejet signalé n’était pas disponible. La modification exacte de la
citation n’a donc pas été identifiée. Le compteur bloqué signalé sur le site réel n’a pas été reproduit : les scénarios
serveur et navigateur passent. Cette version améliore le diagnostic et les consignes, sans prétendre avoir identifié
la cause de ce blocage. Les essais avec le fournisseur réel et le thème de cette installation restent nécessaires.

Vérifications locales : syntaxe PHP/JS, diff sans erreur d’espacement, 169 clés FR/EN concordantes et ordonnées.
Aucun changement de schéma ; tentatives et réponses en attente conservées. Après le commit testé, seul ce compte rendu
de validation a été ajouté.

## Version 0.3.2-dev : envoi, bandeau inférieur et nouvelle tentative

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43929154193), sur le commit
`316816a23ba29e2503355bd7fc5b40f121ee76ee` de la [pull request n° 11](https://github.com/edunover/moodle-mod_aicoach/pull/11).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 134 tests, 738 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 134 tests, 741 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 134 tests, 741 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 134 tests, 741 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 134 tests, 741 assertions : OK |

Les 13 environnements ont réussi installation, syntaxe PHP/JS, contrôles Moodle de code/PHPDoc/structure et PHPUnit.
Le job Chromium distinct a réussi ses **11 tests**. Les 14 jobs sont au vert. Aucun appel IA réel n’a été effectué.

Le navigateur a reproduit le défaut d’envoi : le champ caché `action` masque la propriété JavaScript `form.action`.
L’URL est désormais lue avec `getAttribute('action')`. Le contrôleur renvoie directement le dialogue pour les requêtes
améliorées, sans page de redirection intermédiaire. Les formulaires ordinaires conservent le parcours POST/redirect/GET.
Les tests vérifient la destination, les champs POST, la révision, le fil actualisé sans navigation, Entrée/Maj+Entrée,
le verrou pendant l’envoi, les erreurs HTTP/session/contenu et le brouillon conservé. Une réponse perdue après acceptation
est simulée en interrompant son retour ; la reprise manuelle actualise l’état sans seconde analyse.

La géométrie est vérifiée avec les vrais gabarits, CSS et JS du plugin dans un serveur isolé : ordinateur, petit écran,
bandeau fixe de 64 ou 128 pixels, absence de bandeau et réduction de la fenêtre. Les contrôles vérifient le dernier message
et la saisie au-dessus du bandeau. Le calcul tient compte du défilement interne du conteneur Moodle et de la zone visible.

Les nouveaux tests PHPUnit vérifient l’affichage du bouton selon le plafond (0 = illimité), le maintien de la reprise,
le remplacement atomique et idempotent d’une tentative, sa préservation en cas d’échec IA, le refus des anciennes révisions
et identifiants incorrects, et le contrôle de limite avant tout appel IA. Les tentatives abandonnées restent comptées.

Vérifications locales : 55 fichiers PHP valides, scripts JavaScript valides, 13 contrôles autonomes,
163 clés FR/EN concordantes et ordonnées. Aucun changement de schéma depuis 0.3.1.

**Limites :** Chromium utilise un serveur de test isolé, pas le site Moodle du propriétaire. Les personnalisations du thème,
le clavier virtuel d’un téléphone réel et le fournisseur IA réel restent à essayer sur cette instance. Les ajouts après
le commit testé concernent uniquement ce compte rendu ; le code et le workflow livrés sont ceux de l’exécution ci-dessus.

## Version 0.3.1-dev : fil continu et relances configurables

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43919439567), sur le commit
`a19f5c57f3c61133213fae8a24598bdad8382707` de la [pull request n° 10](https://github.com/edunover/moodle-mod_aicoach/pull/10).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 129 tests, 703 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 129 tests, 706 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 129 tests, 706 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 129 tests, 706 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 129 tests, 706 assertions : OK |

Les 13 environnements ont réussi installation, syntaxe PHP et JavaScript (`prepare.js`, `session.js`), contrôles Moodle
de code, PHPDoc, structure et PHPUnit : **1 677 exécutions de tests réussies**, 129 méthodes dans 17 fichiers.
PHPUnit 9.6.34 sur Moodle 4.5 ; 11.5.55 sur Moodle 5.0 à 5.2 ; 11.5.56 sur Moodle 5.3.
Les appels IA sont simulés. Aucun crédit fournisseur n’a été consommé par ces tests.

Le doublon signalé venait de l’affichage du dernier retour à la fois dans l’historique et au-dessus de la question.
Le rendu regroupe maintenant ce retour avec la relance suivante, exactement une fois, et conserve les questions antérieures
pendant la tentative. Les tests DOM vérifient l’ordre des messages, l’unicité des commentaires, l’échappement des textes
IA/apprenants et des brouillons, la saisie unique obligatoire, les champs sesskey et l’absence de légende Moodle isolée.
Ils vérifient aussi la présentation d’une réponse dont l’analyse a échoué.

Les tests de service couvrent les plafonds de 0 et 10 relances, le rejet des valeurs invalides et fractions, le blocage
après changement du réglage, la conservation du fil selon le mode, ainsi que la migration d’une tentative active 0.3.0
sans invalidation de son empreinte. La limite reste 3 pour les données existantes. Le premier essai du test de reprise
omettait de terminer le cycle de mise à jour Moodle avant de relire le cours ; ce scénario de test a été corrigé.

Vérifications locales : 55 fichiers PHP propres au plugin valides, syntaxe des deux scripts JavaScript,
13 contrôles autonomes, 157 clés FR/EN concordantes et ordonnées.

**Limites :** le rendu Mustache est testé dans Moodle, mais la géométrie visuelle, les échanges fetch et le comportement
clavier/mobile n’ont pas été exécutés dans un navigateur automatisé. Ces essais, ainsi que la qualité pédagogique avec
le modèle réel, restent à réaliser sur l’instance du propriétaire. Les formulaires ordinaires restent disponibles sans JS.
Voir [le scénario d’essai](LEARNER_SESSION.md#fil-de-conversation-031). Les ajouts après le commit testé ne concernent
que ce compte rendu ; le code et le workflow livrés restent ceux de l’exécution de référence.

## Version 0.3.0-dev : premier parcours socratique

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43912975255), sur le commit
`ad077992a7e86a4da68f27003a57af10dbed9d07` de la [pull request n° 9](https://github.com/edunover/moodle-mod_aicoach/pull/9).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 121 tests, 639 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 121 tests, 642 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 121 tests, 642 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 121 tests, 642 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 121 tests, 642 assertions : OK |

Les 13 environnements ont réussi installation, syntaxe PHP et JavaScript, contrôles Moodle de code/PHPDoc/structure
et PHPUnit : **1 573 exécutions de tests réussies**. La suite compte 121 méthodes dans 16 fichiers.
PostgreSQL 17.12 ; PHPUnit 9.6.34 sur Moodle 4.5, 11.5.55 sur Moodle 5.0 à 5.2 et 11.5.56 sur Moodle 5.3.
Le code livré correspond au commit testé ; les ajouts ultérieurs concernent uniquement la documentation de cette validation.

Les nouveaux tests couvrent les tentatives d’un vrai utilisateur inscrit via le générateur Moodle : une question en attente,
analyse puis approfondissement/reformulation/indice, réussite sans relance ou avec aide, arrêt après trois relances,
refus des réponses contenant plusieurs interrogations, reprise et double soumission, panne avant la première question,
réponse conservée après échec d’analyse, passage explicite à la question suivante, limites de tentatives,
changement ou retrait d’accès aux sources, isolation entre utilisateurs et acceptation de la politique IA.
Les données privées de correction et de preuve sont absentes du modèle de présentation apprenant.

Les tests vérifient aussi la migration depuis 0.2.5, les modes de conservation, l’expiration des contenus et la conservation
des compteurs, ainsi que l’export et la suppression Privacy API limités aux contextes/utilisateurs approuvés.
La première exécution avait révélé un ancien test de migration rejouant un mauvais numéro de version et des écarts de style ;
ils ont été corrigés avant l’exécution de référence ci-dessus.

Contrôles locaux : syntaxe des 54 fichiers PHP propres au plugin, syntaxe de `prepare.js`, 13 règles autonomes,
140 clés FR/EN concordantes sans doublons. Le pictogramme de robot Bootstrap Icons 1.13.1 est embarqué avec sa licence MIT.

**Portée :** les appels IA des tests sont simulés, sans consommation de crédit. Ils vérifient les contrats et transitions,
pas la pertinence d’une décision pédagogique produite par un modèle réel. La qualité du dialogue socratique, les formulaires
apprenants, la restauration visuelle du défilement et l’icône restent à essayer sur le site du propriétaire.
La progression constante est la seule disponible dans ce premier parcours ; les autres modes sont explicitement refusés.
Voir [le scénario d’essai](LEARNER_SESSION.md), [la préparation](TEACHER_PREVIEW.md) et [la conservation](PRIVACY.md).

## Version 0.2.5-dev : glyphes PDF isolés non reconnus

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43894327361), sur le commit
`5929e437236ad357c37ae443f696077efb200490` de la [pull request n° 8](https://github.com/edunover/moodle-mod_aicoach/pull/8).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 100 tests, 550 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 100 tests, 553 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 100 tests, 553 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 100 tests, 553 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 100 tests, 553 assertions : OK |

Les 13 environnements ont réussi l’installation, la syntaxe PHP, les contrôles Moodle de code, PHPDoc et structure,
puis PHPUnit : **1 300 exécutions de tests réussies**. La suite compte 100 méthodes dans 15 fichiers.
PostgreSQL 17.12 ; PHPUnit 9.6.34 sur Moodle 4.5, 11.5.55 sur Moodle 5.0 à 5.2 et 11.5.56 sur Moodle 5.3.
Aucun appel à un fournisseur IA réel.

Le refus de `socrate.pdf` a été reproduit localement avec la 0.2.4 : `pdf_invalid_text_encoding`.
Ce PDF non chiffré de 100 018 octets comporte huit pages de texte. Quelques symboles devant des titres et listes
sont extraits en séquences UTF-8 invalides ou en caractères de contrôle ; le contrôle précédent rejetait tout le document.
Le lecteur corrigé extrait les huit pages, pour 24 211 octets de texte. Les pages 4, 6, 7 et 8 sont signalées ;
les quatre autres sont inchangées. Un corpus simulé avec les métadonnées de page reste sous la borne de 40 000 octets.
Le document utilisateur n’est pas incorporé au dépôt.

Six régressions automatisées utilisent une fixture PDF synthétique à table ToUnicode incomplète : conservation des accents,
marquage des caractères illisibles, avertissements dans le snapshot, restauration du réglage global mbstring,
refus au-delà de 32 caractères ou 1 % par page, refus d’une citation contenant un marqueur et acceptation d’un passage intact.
Les avertissements demandent une relecture avant génération. Le lecteur ne devine pas le sens des symboles perdus.
Les PDF très endommagés, chiffrés, scannés ou dépassant les bornes restent traités par les contrôles existants.

Les smoke tests locaux et les 97 clés FR/EN concordantes ont été vérifiés. Aucun changement de schéma ; aucune session apprenant
n’est ajoutée. La mise à jour et l’affichage des avertissements sur le site du propriétaire restent à confirmer manuellement.

## Version 0.2.4-dev : panneaux imbriqués et PDF

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43885639111), sur le commit
`39091b3843d10182ae9c1572011cb0ac6187bd96` de la [pull request n° 7](https://github.com/edunover/moodle-mod_aicoach/pull/7).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 94 tests, 530 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 94 tests, 533 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 94 tests, 533 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 94 tests, 533 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 94 tests, 533 assertions : OK |

Les 13 environnements ont réussi l’installation Moodle, la syntaxe PHP, Moodle Code Checker et PHPDoc Checker
avec zéro avertissement autorisé, la structure du plugin et PHPUnit : **1 222 exécutions de tests réussies**.
La suite compte 94 méthodes dans 15 fichiers. PHPUnit 9.6.34 sur Moodle 4.5 ; PHPUnit 11.5.55 sur 5.0 à 5.2,
11.5.56 sur 5.3. Les appels IA sont simulés, sans consommation de crédit fournisseur.

Un test DOM du formulaire Moodle confirme l’imbrication de deux sections et de leurs cases à cocher dans le panneau
principal. Les panneaux de sources et de question utilisent des éléments HTML `details` natifs, ouverts au départ.
Les libellés FR/EN sont adaptés ; la question générée reste dans son panneau.

Les nouveaux tests utilisent de vrais PDF avec xref, streams compressés ou non, texte accentué et images : ordre et
numéros des pages, absence de texte, chiffrement, document invalide, limites de fichier/pages/corpus/décompression/récursion,
fichier principal non PDF, droits, autre cours, suppression et remplacement du PDF avant génération.
La bibliothèque PDFParser 2.13.1 est embarquée et isolée ; les 48 fichiers amont ont été vérifiés contre leurs empreintes Git
après retrait de la transformation d’espace de noms. Les adaptations de bornage restent dans le code du plugin.

En local, la syntaxe des 92 fichiers PHP, les smoke tests existants et les essais du lecteur sur des PDF réels ont réussi.
Le PDF synthétique multipage a également été relu avec `pdftotext`. Le ZIP inclut le lecteur et sa licence.
La vérification visuelle dans le thème de l’instance utilisateur reste à faire. Les limites documentées sont 5 Mio et
100 pages par PDF, 20 sources, 100 passages et 40 000 octets de corpus total. Les PDF scannés nécessitent un OCR préalable.
Aucune session apprenant n’est ajoutée. Aucune migration de schéma n’est nécessaire.

## Version 0.2.3-dev : 13 combinaisons réussies

[Exécution de référence](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43878278178), sur le commit `39911b23ed3196e7df3e854ed4fd3079d3fb504d` de la [pull request n° 6](https://github.com/edunover/moodle-mod_aicoach/pull/6).

| Moodle réellement installé | PHP réellement testé | Résultat PHPUnit par combinaison |
| --- | --- | --- |
| 4.5.16 LTS | 8.1.34, 8.2.35, 8.3.36 | 77 tests, 486 assertions : OK |
| 5.0.12 | 8.2.35, 8.3.36, 8.4.27 | 77 tests, 489 assertions : OK |
| 5.1.9 | 8.2.35, 8.3.36, 8.4.27 | 77 tests, 489 assertions : OK |
| 5.2.5 | 8.3.36, 8.4.27 | 77 tests, 489 assertions : OK |
| 5.3.1 LTS | 8.3.36, 8.4.27 | 77 tests, 489 assertions : OK |

Chaque environnement a réussi l’installation Moodle, l’analyse syntaxique PHP, Moodle Code Checker avec zéro avertissement autorisé, PHPDoc Checker avec zéro avertissement autorisé, la validation de la structure du plugin et PHPUnit. Base de données : PostgreSQL 17.12, runners Ubuntu 24.04.

La suite contient 77 méthodes de test réparties dans 14 fichiers, exécutées sur 13 environnements : **1 001 exécutions de tests réussies**. PHPUnit 9.6.34 est utilisé avec Moodle 4.5, PHPUnit 11.5.55 avec Moodle 5.0 à 5.2 et PHPUnit 11.5.56 avec Moodle 5.3. Les résumés ne signalent ni échec, avertissement, notice ni dépréciation. Les avertissements et tests risqués sont bloquants ; PHPUnit 11 affiche et bloque aussi les notices et dépréciations.

Les versions exactes ci-dessus sont celles observées dans cette exécution. Elles ne constituent pas un gel des dépendances pour les exécutions suivantes. [Matrice détaillée](TESTING.md).

## Changements validés

La préparation conservait uniquement le message général des exceptions. La 0.2.3-dev conserve désormais l’exception et transmet un diagnostic au mécanisme de débogage Moodle après l’en-tête de page. Le niveau développeur et la capacité système `moodle/site:config` sont requis. Le navigateur ou le journal serveur reçoivent le rapport selon la configuration native.

Les diagnostics précisent le motif : JSON invalide et erreur du décodeur, objet attendu, champ manquant, type incorrect, champ vide, longueur dépassée, champ supplémentaire, source inconnue ou citation non vérifiée. Ils comprennent mesures, empreinte SHA-256 du texte reçu, versions et trace sans arguments. Les échecs du gestionnaire natif indiquent leur étape et leur code ou classe d’exception. Aucun prompt, source, réponse complète, clé ou message brut du fournisseur n’est recopié dans ce rapport.

Le message général de format ne renvoie plus aux objectifs sans preuve. Le retour `{}`, demandé par le prompt lorsqu’aucune question fondée n’est possible, possède son propre message. Les contrôles de contenu restent stricts ; aucun nouvel appel automatique ni assouplissement de citation n’a été ajouté.

Les objectifs pédagogiques sont désormais saisis uniquement dans la préparation des sources. Le champ en double est retiré des paramètres de l’activité. Un nouveau test vérifie la création sans objectifs et la préservation de ceux enregistrés dans la préparation lors d’une modification des autres paramètres. La version `2026111602` ne change pas le schéma des données.

Dix nouveaux tests couvrent ces changements : huit tests de diagnostics, un test de la transcription Astra et un test de conservation des objectifs. Les tests existants des erreurs du fournisseur vérifient également l’absence de détails sensibles dans les diagnostics. Les essais distinguent les niveaux de débogage natifs : depuis Moodle 5.0, `DEBUG_ALL` et `DEBUG_DEVELOPER` ont la même valeur.

## Vérifications locales

- Analyse syntaxique PHP 8.4.6 : 39 fichiers, aucune erreur.
- Contrôles autonomes des politiques : 13 vérifications réussies.
- 89 clés FR/EN concordantes et ordonnées.
- Transcription de la réponse Astra fournie par capture : acceptée par les parseurs 0.2.2 et 0.2.3 ; question 136 caractères, réponse 507, identifiant 4 et citation 515.
- Code des exceptions et du débogage natifs vérifié pour les versions prises en charge.

L’environnement local ne dispose pas d’une installation Moodle avec base de test ni d’un moteur Docker actif. Les tests d’intégration ont été exécutés dans GitHub Actions.

## Essai manuel et limites

Le propriétaire a confirmé un nouvel essai réussi de la 0.2.2-dev sur Moodle 5.3 avec Astra : question française, éléments de réponse, citation anglaise vérifiée et lien vers la source sont affichés. Cet essai établit que ce parcours peut aboutir ; il n’explique pas le rejet de format précédent. La capture ne donne pas les octets exacts reçus lors de l’échec.

Les tests automatisés utilisent un gestionnaire IA simulé et ne consomment aucun crédit API. Aucun appel réel n’a été effectué par l’assistant pour ce correctif. L’affichage des nouveaux diagnostics et la mise à jour de l’interface restent à vérifier sur l’instance du propriétaire. [Procédure d’essai](TEACHER_PREVIEW.md).

Les couvertures précédentes restent présentes : paramètres, progression, limites de tentatives, droits, politique IA, sélection et extraction Pages/Livres, jetons, modifications de sources, citations multilingues et espaces Unicode, formulaires après initialisation du thème, migration et confidentialité. Le parcours apprenant, les sessions persistantes, le bilan, la conservation des échanges, la sauvegarde/restauration et l’achèvement restent à développer. Cette validation ne constitue pas une validation de production du coach complet.

## Historique

- 0.2.2-dev : 67 tests par environnement dans [l’exécution 43870589501](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43870589501), messages fournisseur et tolérance des espaces dans les citations.
- 0.2.1-dev : 59 tests par environnement dans [l’exécution 43865687427](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43865687427), correction de l’initialisation du thème.
- 0.2.0-dev : 53 tests par environnement dans [l’exécution 43749375941](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43749375941), préparation enseignant.
- Socle initial : 25 tests par environnement dans [l’exécution 43744314659](https://github.com/edunover/moodle-mod_aicoach/actions/runs/43744314659).

Ce rapport est mis à jour après l’exécution de référence. Il ne modifie ni le code testé ni le workflow.
