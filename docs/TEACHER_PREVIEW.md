# Essai de la préparation enseignant — 0.2.5-dev

Utiliser une instance de test avec des contenus fictifs. Aucun essai réel n’est déclenché par l’installation, l’enregistrement de la sélection ou l’affichage du texte.

## Préparation

1. Installer ou mettre à jour `mod_aicoach`, puis terminer la mise à niveau Moodle.
2. Vérifier qu’un fournisseur du sous-système IA natif est activé pour la génération de texte dans ce contexte. La clé reste dans Moodle.
3. Dans un cours, créer une Page contenant quelques paragraphes et un Livre de deux chapitres. Ajouter également un chapitre masqué pour vérifier son exclusion.
4. Ajouter une activité Coach IA. Renseigner la difficulté initiale et les autres paramètres. Les objectifs pédagogiques sont saisis ensuite dans la préparation des sources.

## Vérification du correctif 0.2.1-dev

Depuis `0.2.0-dev`, installer le nouveau ZIP comme mise à jour et terminer **Administration du site > Notifications**. Ne pas désinstaller le module : la sélection et les objectifs existants doivent rester présents.

Ouvrir la préparation une première fois sans source, puis sélectionner ensemble une Page et un Livre. Enregistrer, recharger l’écran et demander une question. Aucune erreur « The theme has already been set up » ne doit apparaître. Refaire l’essai avec la politique IA déjà acceptée pour vérifier l’affichage du bouton de génération.

## Parcours enseignant

1. Ouvrir l’activité, puis **Préparer les sources et prévisualiser une question**.
2. Cocher la Page et le Livre dans leurs sections. Les autres activités sont affichées sans case à cocher.
3. Cliquer sur **Enregistrer et prévisualiser la source d’information**. Déplier chaque passage et comparer son texte à la source.
4. Vérifier les objectifs enregistrés et le niveau de difficulté affichés. Les modifications du formulaire doivent être enregistrées avant la génération.
5. Lire et accepter la politique IA native si elle n’a pas encore été acceptée.
6. Cliquer sur **Générer une question à partir du texte vérifié**. Cette action peut consommer du crédit fournisseur.
7. Vérifier la pertinence de la question, des éléments de réponse et de la citation. Le lien de source doit ouvrir la Page ou le chapitre correspondant.

La question est une prévisualisation enseignant et n’est pas enregistrée par le module. Les journaux du sous-système IA et les règles du fournisseur s’appliquent. La vérification automatique de la citation ne garantit pas la pertinence pédagogique de la question.

## Messages d’erreur et citations — 0.2.2-dev

Un manque de crédit confirmé par le fournisseur indique désormais qu’un rechargement est nécessaire. Les quotas, limites temporaires, refus d’authentification et erreurs de configuration ont des messages distincts. Une réponse 429 sans détail reste décrite comme une limite d’utilisation à vérifier : le Coach ne peut pas retrouver une cause masquée par Moodle. Les détails techniques bruts ne sont jamais affichés dans l’activité.

Pour un cours multilingue, demander une question en français à partir d’une source anglaise. La question et les éléments de réponse doivent être en français, mais la citation affichée doit reprendre le texte anglais original. Une IA qui remplace un saut de paragraphe par un espace est désormais acceptée, avec restitution des sauts de paragraphe de la source. Le prompt l’indique explicitement. Une traduction ou une reformulation est toujours refusée.

Le rejet distingue maintenant une référence inconnue, une citation absente du texte après uniformisation des espaces et une citation de moins de cinq caractères. Pour analyser un rejet, consulter la réponse générée dans le rapport d’utilisation IA et comparer les champs `sourceid` et `quote` au texte transmis. La précision des nouveaux messages ne garantit pas que le modèle respectera toujours la consigne ; seuls les espaces et retours à la ligne peuvent différer. Le Coach restitue l’extrait original, sans accepter les reformulations, traductions ou assemblages de passages disjoints. Aucun nouvel appel payant automatique n’a été ajouté.

## Diagnostics développeur — 0.2.3-dev

Installer le ZIP comme mise à jour, puis terminer **Administration du site > Notifications**. Les paramètres, objectifs et sélections sont conservés ; aucun changement de schéma n’est nécessaire. Le champ « Objectifs pédagogiques » figure désormais uniquement dans la préparation des sources, à côté de leur sélection.

1. Se connecter comme administrateur, ou avec la capacité système `moodle/site:config`.
2. Dans **Administration du site > Développement > Débogage**, choisir le niveau **DÉVELOPPEUR**. Activer l’affichage des messages pour les lire dans la page ; sinon le débogage Moodle les dirige vers les journaux PHP/serveur selon sa configuration.
3. Reproduire une seule génération. En cas d’échec, relever le bloc `mod_aicoach diagnostic` sous le message général et la trace technique. Il n’y a aucun nouvel appel automatique.
4. Relever `reason`, le champ éventuel, les mesures, `json_error_code` / `json_error_message`, ainsi que la version installée. Le rapport comporte l’empreinte SHA-256 du texte reçu pour comparer deux occurrences sans y recopier le texte.
5. Corréler avec la même tentative dans le rapport natif d’utilisation IA : heure, modèle, statut et contenu généré. La capture seule ne permet pas de vérifier les octets ou les caractères invisibles.

Exemples de motifs : `invalid_json`, `missing_field`, `field_not_string`, `field_too_long`, `unexpected_fields`, `unknown_source`, `quote_not_found`, `native_action_failed`. Une réponse `{}` signifie que l’IA n’a proposé aucune question fondée, conformément à la consigne ; ce cas est distinct d’un JSON invalide.

Les détails sont masqués aux enseignants sans droit de configuration du site et quand le niveau développeur est désactivé. Les diagnostics du Coach n’incluent ni le corpus, ni la question/réponse, ni les messages bruts du fournisseur ou les arguments de la trace. Les journaux IA natifs restent la référence pour consulter le contenu de la tentative.

La réponse Astra visible dans la capture du 16 novembre a été retranscrite dans une fixture : le parseur de la 0.2.2 et celui de la 0.2.3 acceptent cette transcription (question 136 caractères, réponse 507, citation 515). Cela ne démontre pas que les octets reçus sur le site étaient identiques. Un nouvel essai manuel de la 0.2.2 a ensuite réussi sur le site : question et réponse françaises affichées, citation anglaise vérifiée et lien vers la source. Le rejet précédent reste inexpliqué ; ces diagnostics serviront si le problème se reproduit.

## Essais complémentaires

- Recharger la page après la génération ou soumettre à nouveau le même formulaire : le jeton déjà utilisé doit être refusé, sans nouvel appel IA.
- Modifier le texte de la Page dans un autre onglet après la prévisualisation, puis utiliser l’ancien bouton de génération : demander une nouvelle vérification sans appel IA.
- Supprimer une source sélectionnée : signaler la source indisponible, puis permettre l’enregistrement d’une nouvelle sélection.
- Se connecter comme étudiant : la préparation et la génération enseignant doivent être interdites, y compris par URL directe.
- Retirer à un enseignant le droit de lire la Page : refuser son extraction et sa génération.
- Utiliser une source vide, composée uniquement d’une image ou trop volumineuse : expliquer le problème sans troncature silencieuse.

## Limites de cette version

Maximum 20 sources. Les champs cochés dans une même Base de données comptent ensemble pour une source. Depuis la 0.4.4-dev, les plafonds initiaux sont de 1 000 passages indexés et 500 000 octets de corpus sérialisé, réglables par l’administrateur. Le contexte transmis pour une question est plafonné séparément à 16 000 octets par défaut. Voir [Sources volumineuses](SOURCES_VOLUMINEUSES.md). Les chapitres masqués et leurs sous-chapitres sont toujours exclus. Les chapitres vides sont ignorés ; un Livre sans texte exploitable est refusé. Les PDF locaux des ressources Fichier sont lus sur le serveur. Les ressources URL sélectionnées peuvent aussi fournir une page publique ou un document PDF, DOCX ou PPTX. Les hyperliens du document ne sont pas suivis. Les filtres dynamiques ne sont pas exécutés ; vérifier notamment les contenus multilingues dans la prévisualisation.

La préparation utilise les droits de l’enseignant connecté. Elle ne constitue pas une autorisation de transmettre ces mêmes contenus à un apprenant. Le parcours apprenant utilise ses propres droits à chaque requête.

## État des essais connectés

Le propriétaire a confirmé un essai manuel réussi de la 0.2.2 sur Moodle 5.3 avec Astra, capture du résultat à l’appui. Cet essai valide ce parcours ponctuel ; il ne permet pas d’expliquer le rejet précédent. Aucun appel réel n’a été effectué par l’assistant pour la 0.2.3. L’affichage du diagnostic en situation d’échec reste à vérifier sur le site.

## Panneaux et Fichiers PDF (0.2.4)

1. Vérifier que les sections du cours sont à l’intérieur du panneau « Préparer les sources et prévisualiser une question ».
   Replier ce panneau doit masquer les objectifs et toutes les sections. Les sections restent repliables individuellement.
2. Utiliser « Enregistrer et prévisualiser la source d’information ». Les panneaux « Prévisualiser la source d’information »
   et « Prévisualisation d’une question » sont ouverts au départ et repliables au clavier comme à la souris.
   La question générée reste dans le troisième panneau.
3. Ajouter une ressource Fichier avec un PDF de quelques pages contenant du texte accentué, une page illustrée et une page de texte.
   Cocher le PDF, enregistrer et comparer le texte avec le document. Vérifier les numéros des pages et le lien vers la ressource.
   Les pages sans texte sont ignorées, sans décaler les numéros suivants. Vérifier l’ordre de lecture, notamment pour les colonnes.
4. Essayer un PDF entièrement scanné : message demandant un OCR préalable. Essayer un PDF chiffré, endommagé, supérieur à 5 Mio
   ou 100 pages : refus explicite. Un corpus dépassant les plafonds configurés est refusé avec les mesures observées, jamais tronqué.
5. Remplacer le PDF dans un autre onglet après la prévisualisation : l’ancien bouton de génération doit refuser l’appel IA.
6. Vérifier qu’un fichier HTML avec un PDF secondaire n’est pas proposé comme PDF, qu’un PDF supprimé n’est plus lisible et que
   le retrait du droit `mod/resource:view` bloque l’extraction. Les fichiers référencés dans un dépôt externe ne sont pas extraits.

Ces tests portent sur les ressources Fichier du cours, pas sur les PDF incorporés dans une Page, les dossiers ou les URL externes.
La lecture est locale et ne consomme pas de crédit IA ; seul le bouton de génération fait appel au fournisseur Moodle.

## Caractères PDF isolés non reconnus (0.2.5)

1. Installer la mise à jour et terminer **Administration du site > Notifications**, puis rouvrir la préparation.
2. Sélectionner le PDF `socrate.pdf` utilisé pour le signalement et enregistrer la sélection.
   Les huit pages doivent être proposées. Un avertissement général indique que quelques caractères ont été remplacés.
3. Déplier les pages 4, 6, 7 et 8 : chacune indique une anomalie de décodage. Comparer les titres et leurs symboles au PDF.
   Les caractères illisibles sont marqués `�` ; les caractères de contrôle sont remplacés par des espaces.
   Les accents du texte doivent rester lisibles. Les autres pages ne doivent pas porter cet avertissement.
4. Ne demander une question qu’après avoir vérifié que les caractères manquants ne changent pas le sens des sources.
   Si leur sens est nécessaire, remplacer le PDF par une version mieux encodée.
   Une citation contenant un marqueur illisible est refusée ; les passages intacts restent utilisables.

La tolérance reste limitée à 32 caractères et 1 % du texte par page. En cas de dépassement, le mode développeur indique
`pdf_invalid_text_encoding`, le numéro de page et les comptes de séquences invalides et de caractères de contrôle,
sans recopier le document. Cette correction ne fournit pas d’OCR et ne garantit pas l’ordre de lecture de toute mise en page.

## Conservation de la position après soumission (0.3.0)

Cette amélioration est incluse à partir de 0.3.0-dev. Elle ne demande aucun réglage supplémentaire.

Après l’enregistrement des sources, l’acceptation de la politique IA ou la génération d’une question, la page retrouve
sa position et l’état ouvert/replié de ses panneaux, sections et passages. Le code prend en compte le défilement
de la fenêtre et celui des conteneurs du thème. Une nouvelle erreur reste prioritaire et reçoit le focus.

Seules des positions et des états d’affichage sont conservés temporairement dans le navigateur, par onglet,
utilisateur et activité. Ils sont consommés au retour et ignorés après dix minutes. Aucun texte de source, objectif,
réponse ou jeton n’est enregistré dans ce mécanisme. Le blocage du stockage navigateur laisse les formulaires fonctionner normalement.

Essais visuels à réaliser sur le site :

1. Enregistrer les sources depuis le bas du formulaire, avec plusieurs sections repliées.
2. Déplier un passage, replier le panneau des sources, puis générer une question en bas de page.
3. Accepter la politique IA et vérifier le retour à la même partie de l’écran.
4. Refaire les soumissions au clavier ; vérifier qu’une erreur de formulaire ou du fournisseur reste visible et accessible.
5. Essayer deux activités dans deux onglets, l’annulation et les boutons précédent/suivant du navigateur.
6. Vérifier le thème Boost (zone de défilement interne), un thème à défilement de fenêtre et une fenêtre étroite.

Vérification locale : syntaxe PHP et JavaScript. La vérification visuelle sur une instance Moodle reste à réaliser.

## PDF dans un Dossier — essai sur Moodle 5.3

1. Dans le cours d’essai, créez un Dossier avec trois PDF textuels : un syllabus, une étude de cas et un corrigé. Placez le cas et le corrigé dans deux sous-dossiers avec le même nom de fichier. Donnez au corrigé une phrase témoin distinctive.
2. Ouvrez la préparation du coach, dépliez le Dossier et cochez uniquement le syllabus et le cas. Enregistrez et rechargez. Vérifiez les deux cases, le texte extrait, les chemins et les numéros de page. La phrase témoin doit être absente du corpus et du contexte envoyé au modèle.
3. Générez une question. Vérifiez la citation dans la page du PDF indiqué. Avec un compte apprenant inscrit, commencez une tentative puis remplacez le PDF coché par une nouvelle version au même emplacement. La reprise doit signaler le changement. La suppression d’un PDF sélectionné doit demander une révision de la sélection.
4. Retirez à cet apprenant l’accès au Dossier et vérifiez que le coach bloque la lecture. Rétablissez ensuite l’accès.
5. Sauvegardez le cours avec le coach et le Dossier, puis restaurez-les dans un nouveau cours. Les deux mêmes chemins doivent être cochés et les liens doivent ouvrir les PDF du cours restauré.

## Essai d’une Zone texte et média

1. Dans une section, ajouter une Zone texte et média contenant « À l’atelier Orme, les colis urgents reçoivent une étiquette bleue. » et une image. Créer une seconde zone contenant uniquement une image.
2. Dans la préparation du coach, sélectionner la première zone. Vérifier le texte extrait, générer une question et suivre le lien de la citation. Moodle doit ouvrir le cours à l’emplacement de la zone.
3. Sélectionner uniquement la zone contenant l’image. La prévisualisation doit signaler que la source ne contient aucun texte exploitable. Une transcription rédigée dans la zone peut servir de source.
4. Sélectionner de nouveau la première zone, puis la masquer. Avec un compte étudiant inscrit, vérifier que le coach signale la source indisponible. Réafficher la zone pour reprendre l’essai.

## Essai combiné du Glossaire, de Word et de PowerPoint

1. Créez un Glossaire avec deux définitions approuvées et une entrée en attente. Déposez un DOCX avec un tableau, puis un PPTX avec une diapositive de texte, une image et une note du présentateur.
2. Pour le PPTX, choisissez « Rendre disponible mais non affiché sur la page de cours ». Dans la préparation du coach, cochez une définition, le DOCX et le PPTX.
3. Vérifiez la prévisualisation. Elle doit contenir la seule définition cochée, le texte du tableau et la diapositive de texte avec son numéro. L’image seule doit être signalée. La note du présentateur doit être absente.
4. Avec un compte étudiant, ouvrez le coach et suivez une citation du PPTX. Le lien doit ouvrir la ressource même si elle ne figure pas sur la page du cours. Masquez ensuite la ressource aux étudiants et vérifiez que le coach en bloque la lecture.
