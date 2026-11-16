# Données et confidentialité

La version 0.2.5-dev conserve les paramètres de l’activité, les objectifs et les identifiants des ressources sélectionnées (`aicoach_sources`). Elle ne stocke ni copie du corpus extrait, ni question générée, ni dialogue apprenant.

La génération enseignant transmet l’utilisateur et le contexte courants au sous-système natif `core_ai`. Le prompt contient les objectifs, la difficulté, la langue et le texte des sources sélectionnées. Le plugin n’ajoute ni nom ni courriel de l’utilisateur. Les sources elles-mêmes peuvent contenir des informations personnelles : leur prévisualisation permet à l’enseignant de vérifier ce qu’il transmet.

Le fournisseur Privacy API déclare ce lien avec `core_ai`. Le cœur gère ses propres journaux de prompts/réponses et d’acceptation de politique, ainsi que leurs opérations d’export et de suppression. Les callbacks du module ne suppriment pas ces tables partagées. Aucun enregistrement personnel persistant n’est actuellement détenu par le module.

Un jeton temporaire est conservé dans la session Moodle avec l’identifiant de l’utilisateur, l’activité, une empreinte du contenu et la date d’émission. Sa validité est limitée à quinze minutes ; il est supprimé avant l’appel IA, remplacé par une nouvelle prévisualisation ou éliminé avec la session. Il ne contient pas le corpus ni la question.

L’acceptation de la politique IA est explicite, utilise le texte natif de Moodle et vérifie `moodle/ai:acceptpolicy`. La génération est limitée aux enseignants autorisés (`moodle/course:manageactivities`, `mod/aicoach:preview` et les contrôles de l’adaptateur natif). Le fournisseur reste celui configuré par l’administrateur.

Le paramètre de conservation concerne uniquement les futures sessions apprenantes du module : `none`, `summary` et `full`. Il ne désactive ni les journaux natifs ni la conservation éventuelle chez le fournisseur.

Avant d’ajouter des sessions, réponses ou bilans persistants, compléter la Privacy API pour ces nouvelles tables, puis tester les exports, suppressions et droits d’accès. Les sources du futur parcours apprenant doivent être relues avec ses propres permissions ; les droits de l’enseignant ne sont pas transférables.

## Diagnostics de développement

Depuis 0.2.3-dev, les erreurs interceptées peuvent émettre un rapport au niveau développeur Moodle pour un utilisateur ayant `moodle/site:config`. Le rapport contient des codes, mesures, types, versions, une empreinte SHA-256 de la réponse et une trace technique sans arguments. Aucun prompt, contenu généré, source, clé API ou message brut du fournisseur n’y est recopié. L’affichage ou la journalisation suit la configuration Moodle/PHP ; si les rapports sont journalisés, leur accès et leur durée de conservation relèvent du serveur. Le module ne crée pas de table de diagnostics.

## Lecture des PDF

Le PDF principal d’une ressource Fichier est lu depuis le stockage Moodle avec les droits de l’utilisateur courant.
Seul son texte extrait entre dans le corpus affiché puis, après demande de génération, dans le prompt natif `core_ai`.
Le PDF binaire, ses pièces jointes et son empreinte de fichier ne sont pas transmis au fournisseur.
L’extraction n’effectue aucune requête à un service externe et n’enregistre pas de copie persistante du texte.
Les alias de dépôts externes sont refusés sans synchronisation. Les données et permissions du fichier d’origine
restent gérées par la ressource Fichier Moodle.

Les avertissements de décodage PDF sont calculés à la lecture et ne sont pas stockés. Les diagnostics en cas de refus
ajoutent uniquement le numéro de page et des comptes de caractères, sans texte du document. Le marqueur `�` fait partie
du texte prévisualisé puis transmis lors d’une demande de génération ; les citations qui le contiennent sont refusées.
