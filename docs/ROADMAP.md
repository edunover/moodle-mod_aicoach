# Développement prévu

## 0 — Socle validé (0.1.0-dev)

Structure, configuration, inventaire enseignant, adaptateur IA natif, règles pures et tests. La CI valide 13 combinaisons Moodle/PHP de Moodle 4.5 LTS à 5.3 LTS, avec 25 tests par combinaison. Voir [le rapport de validation](VALIDATION.md) pour les résultats et leur portée.

## 1 — Sources et question de prévisualisation (0.2.0-dev)

- Choix des Pages, Livres et Fichiers PDF du cours, enregistrés par activité : implémenté.
- Extraction, prévisualisation, empreintes et contrôles des droits du lecteur courant : implémenté.
- Objectifs saisis par l’enseignant, génération d’une question, réponse attendue et citation vérifiée : implémenté. La proposition automatique d’objectifs reste à développer.
- Tests automatisés : 53 tests par combinaison, 13 combinaisons réussies. Sélection inter-cours refusée, suppression de sources, contenus masqués/restreints, limites de volume, formulaires, migration et génération simulée. Voir [le rapport](VALIDATION.md).
- Essai connecté et relecture pédagogique avec OpenAI : en attente de l’accès à l’instance Moodle de test.

La préparation est réservée à l’enseignant. Avant ouverture du parcours apprenant, chaque extraction devra réévaluer ses propres droits : un apprenant ne peut recevoir aucun contenu qu’il n’est pas autorisé à lire.

## Prochain jalon : premier parcours apprenant utilisable

La préparation enseignant et l’extraction Page/Livre/PDF sont disponibles. Les essais manuels du propriétaire ont confirmé
la génération et la lecture du PDF signalé après correction. La conservation de la position de préparation est prête en branche
locale pour validation, sans nouvelle publication.

Un début de code pour les droits apprenant, les requêtes IA et les tables existe dans la branche `feature/learner-sessions`.
Il reste à intégrer et à valider avec les derniers correctifs du parcours enseignant ; il ne constitue pas une session fonctionnelle.

Le prochain lot doit permettre de démarrer ou reprendre une tentative, recevoir une question à la fois, envoyer une réponse,
consulter un feedback lié aux sources et terminer par un bilan des notions effectivement interrogées. Les compteurs de tentatives,
la reprise après erreur fournisseur, les droits propres à l’apprenant et la protection contre les doubles envois en font partie.
Commencer par la progression constante ; intégrer ensuite les progressions croissante et adaptative au même parcours validé.
Les modes de conservation et les opérations Privacy API doivent accompagner les premières données personnelles persistantes.

Critère de démonstration : un apprenant réalise une courte session, reçoit un feedback sur chaque réponse et un bilan final ;
un rechargement ou une panne ne lui fait perdre ni son travail ni une tentative supplémentaire. Les tests utilisent d’abord
un fournisseur simulé ; les essais réels restent séparés.

## 2 — Session et tentatives

- Création/reprise avec verrou Moodle et jetons d'idempotence.
- Compteurs persistants, statuts et reprise après panne fournisseur.
- Questions une par une et règles de progression déjà définies.
- Endpoints authentifiés, `sesskey`, capacités et limites par utilisateur.
- Confirmation de la politique IA native via le mécanisme officiel.

Acceptation : double clic et onglets concurrents ne créent pas deux tentatives ; une panne ne fait pas perdre une réponse ni consommer un essai avant le début effectif.

## 3 — Réponses et bilan

- Contrat JSON strict, validation serveur et références aux sources autorisées.
- États : compris sans aide, compris avec aide, à retravailler, non évalué.
- Feedback par notion et lien vers un passage du cours.
- Limites des messages et des appels, estimation de consommation selon les informations disponibles.

Acceptation : une notion non interrogée ne peut pas être marquée acquise ; une réussite avec indices reste identifiée.

## 4 — Données et intégration Moodle

- Fournisseur Privacy API complet avant toute ouverture du dialogue.
- Modes de conservation de l'activité, durée et tâche de purge.
- Export/suppression, accès enseignant et groupes, sauvegarde/restauration.
- Achèvement ; conservation séparée des compteurs.
- Audit des traces `core_ai` et du fournisseur : aucune promesse globale de zéro conservation.

Acceptation : suppression d'un utilisateur sans effet sur les autres et aucune inclusion involontaire des dialogues dans une sauvegarde sans données utilisateur.

## 5 — Validation et bêta

- Behat : clavier, focus, messages d'erreur, affichage mobile.
- Relecture humaine d'un corpus de questions, réponses plausibles, erreurs et tentatives d'injection.
- Essais contrôlés avec fournisseur réel, explicitement séparés de la CI.
- Documentation enseignant/administrateur, langues FR/NL/EN, tests de mise à jour et désinstallation.

Les PDF locaux des ressources Fichier sont déjà extraits. Les H5P, SCORM, vidéos et ressources externes restent à développer. Aucun moteur d'analyse universel n'est annoncé.
