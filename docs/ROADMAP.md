# Feuille de route du Coach IA

État au 19 novembre 2026. Le périmètre reste une activité de coaching socratique fondée sur les sources choisies dans le cours. La priorité suivante est l’élargissement des sources. Le plan de questionnement par notions a été écarté par le propriétaire ; il ne fait pas partie du travail prévu.

## Disponible dans les préparations livrées

- Sources Page, Livre et Fichier PDF, texte vérifié, citations et contrôles des droits du lecteur.
- Conversation continue, une question à la fois, relances réglables, tentatives et reprise après interruption.
- Styles de chat, CSS personnalisé et nom du coach choisi par l’enseignant.
- Interface FR/NL/EN, quatre profils de langage et valeur par défaut administrateur.
- Difficulté initiale et progressions constante, croissante et adaptative (0.4.1-dev).
- Rapports enseignant, bilans et export CSV avec paramètres et difficulté par question.
- Achèvement natif après une tentative complète, indépendamment du résultat.
- Sauvegarde/restauration, duplication et import avec remappage des sources ; les dialogues individuels ne sont pas transférés.
- Conservation réglable, purge, export et suppression via la Privacy API ; les journaux du sous-système IA natif suivent leurs propres règles.

« Disponible » désigne les versions de développement livrées pour les essais. L’intégration des PR dans la branche principale et la publication suivent leur propre cycle.

## Préparé, à confirmer avec un fournisseur réel

- 0.4.3-dev : demandes de précision neutres, critères limités à la question explicitement posée, repères pédagogiques réservés au personnel autorisé. [Détail](CLARIFICATIONS_ET_REPERES.md), PR #23.
- 0.4.4-dev : corpus élargi, plafonds administrateur et sélection locale de contexte pour chaque question. [Détail](SOURCES_VOLUMINEUSES.md), PR #24.

Les tests automatisés sont verts. Ils utilisent des réponses IA simulées ; les essais manuels vérifient la qualité réelle du coaching.

## Prochain jalon proposé : nouvelles sources

1. **Dossier** (#28) : sélection des PDF développée en 0.4.5-dev. [Scénario de validation sur Moodle 5.3](TEACHER_PREVIEW.md#pdf-dans-un-dossier--essai-sur-moodle-53).
2. **Zone texte et média** (#29) : lecture du texte affiché dans le cours et citation de son emplacement en 0.4.6-dev.
3. **Glossaire, Word et PowerPoint** (#30, #31 et #32) sont réunis en 0.4.7-dev. Un enseignant peut combiner des entrées approuvées, un DOCX et un PPTX dans la même activité.

Chaque nouveau lecteur doit couvrir l’extraction, les droits, les révisions, les citations, les messages FR/NL/EN et les références lors d’une sauvegarde/restauration. La matrice de compatibilité Moodle 4.5 à 5.3 et PHP compatibles reste obligatoire.

## Sources suivantes à prioriser

- Contenus pédagogiques des Leçons.
- Ressources URL pointant vers une page ou un document exploitable.
- H5P, avec une liste progressive de types de contenus pris en charge.
- Pages Wiki, fiches de Base de données et contributions Forum explicitement sélectionnées.
- Paquets SCORM et IMS Content, selon les structures lisibles.
- Transcriptions ou sous-titres audio/vidéo déjà disponibles ; la transcription automatique n’est pas incluse dans ce premier périmètre.

Ces cartes définissent un travail à cadrer. Elles n’engagent pas encore une version de livraison.

## Autres travaux restant à traiter

- Suivi de consommation à partir des données réellement disponibles dans le sous-système IA natif.
- Tests dans une instance Moodle complète : parcours natifs, clavier, focus, lecteur d’écran, mobile et thèmes ; scénarios Behat lorsque pertinents.
- Validation pédagogique relue avec fournisseur réel en FR/NL/EN : réponses exactes courtes, erreurs, précisions, demandes de corrigé et profils de langage.
- Guides enseignant et administrateur à jour en FR/NL/EN.

La proposition automatique d’objectifs et une éventuelle intégration au carnet de notes ne sont pas planifiées. Les productions d’apprenants et les corrigés cachés ne deviennent pas automatiquement des sources autorisées.

## Validation

La préparation 0.4.4-dev passe 226 tests PHPUnit sur 13 combinaisons Moodle/PHP et 19 scénarios navigateur. Voir [les résultats](VALIDATION.md), [la matrice](TESTING.md) et [les essais de sources volumineuses](SOURCES_VOLUMINEUSES.md).
