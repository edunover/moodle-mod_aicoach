# Développement prévu

## 0 — Socle validé (0.1.0-dev)

Structure, configuration, inventaire enseignant, adaptateur IA natif, règles pures et tests. La CI valide 13 combinaisons Moodle/PHP de Moodle 4.5 LTS à 5.3 LTS, avec 25 tests par combinaison. Voir [le rapport de validation](VALIDATION.md) pour les résultats et leur portée.

## 1 — Sources et question de prévisualisation (0.2.0-dev)

- Choix des Pages, Livres et Fichiers PDF du cours, enregistrés par activité : implémenté.
- Extraction, prévisualisation, empreintes et contrôles des droits du lecteur courant : implémenté.
- Objectifs saisis par l’enseignant, génération d’une question, réponse attendue et citation vérifiée : implémenté. La proposition automatique d’objectifs reste à développer.
- Tests automatisés : 53 tests par combinaison, 13 combinaisons réussies. Sélection inter-cours refusée, suppression de sources, contenus masqués/restreints, limites de volume, formulaires, migration et génération simulée. Voir [le rapport](VALIDATION.md).
- Essais manuels avec OpenAI réalisés par le propriétaire ; évaluation systématique de la qualité pédagogique encore à compléter.

La préparation est réservée à l’enseignant. Avant ouverture du parcours apprenant, chaque extraction devra réévaluer ses propres droits : un apprenant ne peut recevoir aucun contenu qu’il n’est pas autorisé à lire.

## 2 — Premier parcours apprenant socratique (0.3.0-dev)

Le parcours permet de démarrer et reprendre une tentative, répondre à une seule question, puis recevoir une intervention
choisie après analyse de la réponse : approfondissement, reformulation, indice ou passage à la question suivante.
Le tuteur dispose d’un nombre configurable de relances par question initiale (0 à 10, défaut 3 depuis 0.3.1). Le bilan distingue réussite sans relance,
avec aide, à retravailler et non évaluée. Le corrigé privé n’est pas transmis à la page apprenant.

Les tentatives persistantes, verrous, contrôles de révision et reprise après panne protègent les réponses et les compteurs.
Les droits propres à l’apprenant et les empreintes des sources sont revérifiés. La progression constante est disponible ;
les modes croissant et adaptatif sont explicitement refusés dans ce premier parcours.

Les trois modes de conservation, leur durée, la purge planifiée et les exports/suppressions Privacy API accompagnent
les données persistantes. Les échanges d’une tentative en cours sont conservés temporairement pour permettre la reprise,
y compris en mode sans historique ; ils sont alors effacés à la fin. Les journaux natifs core_ai restent indépendants.
Voir [le parcours et les essais manuels](LEARNER_SESSION.md) et [la confidentialité](PRIVACY.md).

La 0.3.1 ajoute le fil continu de messagerie, supprime le commentaire doublé et clarifie le champ de réponse obligatoire.

La 0.3.0 inclut aussi la restauration de la position et des panneaux de préparation après soumission,
et le pictogramme de robot « Assistant IA ». Les essais automatiques utilisent un fournisseur simulé ; la qualité
des relances avec un modèle réel et l’interface restent à vérifier sur une instance Moodle.

## 3 — Progressions et suivi pédagogique

- Progressions croissante et adaptative reliées au parcours persistant en 0.4.1-dev : voir [les règles et tests](PROGRESSION.md).
- Tester les décisions pédagogiques sur un corpus relu : compréhension partielle, erreurs, demandes de corrigé.
- Affiner les indices et le bilan à partir des essais réels ; ne pas déclarer acquise une notion non interrogée.
- Structurer la couverture des objectifs et le bilan par notion, au-delà du bilan actuel par question.
- Ajouter les informations de consommation disponibles via le sous-système IA natif.

## 4 — Intégration Moodle à compléter

- Rapport enseignant, groupes imposés et capacités, export CSV : implémentés en 0.3.6-dev. Résultats et export confirmés fonctionnels par le propriétaire le 17 novembre 2026.
- Sauvegarde/restauration et import des paramètres et sources : préparés en 0.4.0-dev, sans données individuelles.
- Achèvement après une tentative complète : préparé en 0.3.8-dev. Une éventuelle intégration au carnet de notes reste distincte.
- Étendre les sources au-delà des Pages, Livres et Fichiers PDF après validation de leurs droits d’accès.

## 5 — Validation et bêta

- Behat : clavier, focus, messages d'erreur, affichage mobile.
- Relecture humaine d'un corpus de questions, réponses plausibles, erreurs et tentatives d'injection.
- Essais contrôlés avec fournisseur réel, explicitement séparés de la CI.
- Documentation enseignant/administrateur, langues FR/NL/EN, tests de mise à jour et désinstallation.

Les PDF locaux des ressources Fichier sont déjà extraits. Les H5P, SCORM, vidéos et ressources externes restent à développer. Aucun moteur d'analyse universel n'est annoncé.

## Priorités après les essais de 0.3.6

1. Préparer les quatre profils de langage, avec migration et conservation de l’historique (0.3.7).
2. Activer les progressions croissante et adaptative dans les tentatives persistantes.
3. Sauvegarder/restaurer et dupliquer une activité en remappant ses sources et ses données utilisateur facultatives.
4. Valider manuellement l’achèvement formatif préparé en 0.3.8 ; décider séparément de l’utilité d’une note.
5. Étendre les sources et le suivi de consommation, puis compléter l’accessibilité et les essais pédagogiques avant bêta.

## Jalon validé le 17 novembre 2026 : achèvement automatique

La prochaine préparation ajoute une seule règle native : avoir terminé au moins une tentative, indépendamment
de la justesse des réponses. Les tentatives arrêtées, expirées ou interrompues ne comptent pas. Les profils de
langage préparés en 0.3.7 sont inclus ; les progressions et sauvegardes/restaurations restent les jalons suivants.

## Préparation 0.4.1 : progression des questions

Les trois modes fonctionnent dans les tentatives ; le détail enseignant et le CSV montrent la difficulté de chaque question.
Les prochaines validations portent sur la qualité pédagogique avec le modèle réel et la couverture des objectifs par notion.
