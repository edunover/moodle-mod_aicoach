# Données et confidentialité

La version 0.2.0-dev conserve les paramètres de l’activité, les objectifs et les identifiants des ressources sélectionnées (`aicoach_sources`). Elle ne stocke ni copie du corpus extrait, ni question générée, ni dialogue apprenant.

La génération enseignant transmet l’utilisateur et le contexte courants au sous-système natif `core_ai`. Le prompt contient les objectifs, la difficulté, la langue et le texte des sources sélectionnées. Le plugin n’ajoute ni nom ni courriel de l’utilisateur. Les sources elles-mêmes peuvent contenir des informations personnelles : leur prévisualisation permet à l’enseignant de vérifier ce qu’il transmet.

Le fournisseur Privacy API déclare ce lien avec `core_ai`. Le cœur gère ses propres journaux de prompts/réponses et d’acceptation de politique, ainsi que leurs opérations d’export et de suppression. Les callbacks du module ne suppriment pas ces tables partagées. Aucun enregistrement personnel persistant n’est actuellement détenu par le module.

Un jeton temporaire est conservé dans la session Moodle avec l’identifiant de l’utilisateur, l’activité, une empreinte du contenu et la date d’émission. Sa validité est limitée à quinze minutes ; il est supprimé avant l’appel IA, remplacé par une nouvelle prévisualisation ou éliminé avec la session. Il ne contient pas le corpus ni la question.

L’acceptation de la politique IA est explicite, utilise le texte natif de Moodle et vérifie `moodle/ai:acceptpolicy`. La génération est limitée aux enseignants autorisés (`moodle/course:manageactivities`, `mod/aicoach:preview` et les contrôles de l’adaptateur natif). Le fournisseur reste celui configuré par l’administrateur.

Le paramètre de conservation concerne uniquement les futures sessions apprenantes du module : `none`, `summary` et `full`. Il ne désactive ni les journaux natifs ni la conservation éventuelle chez le fournisseur.

Avant d’ajouter des sessions, réponses ou bilans persistants, compléter la Privacy API pour ces nouvelles tables, puis tester les exports, suppressions et droits d’accès. Les sources du futur parcours apprenant doivent être relues avec ses propres permissions ; les droits de l’enseignant ne sont pas transférables.
