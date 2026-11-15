# Développement prévu

## 0 — Socle (cette livraison)

Structure, configuration, inventaire enseignant, adaptateur IA natif, règles pures et tests. La CI valide 13 combinaisons Moodle/PHP de Moodle 4.5 LTS à 5.3 LTS, avec 25 tests par combinaison. Voir [le rapport de validation](VALIDATION.md) pour les résultats et leur portée.

## 1 — Sources et question de prévisualisation (0.2.0-dev)

- Choix des Pages et Livres du cours, enregistrés par activité : implémenté.
- Extraction, prévisualisation, empreintes et contrôles des droits du lecteur courant : implémenté.
- Objectifs saisis par l’enseignant, génération d’une question, réponse attendue et citation vérifiée : implémenté. La proposition automatique d’objectifs reste à développer.
- Tests : sélection inter-cours refusée, suppression d'une source, contenu masqué/restreint, langue et contenu vide.

Acceptation : un apprenant ne peut recevoir aucun contenu qu'il n'est pas autorisé à lire.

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

Les PDF, H5P, SCORM, vidéos et ressources externes viendront après validation des extracteurs textuels. Aucun moteur d'analyse universel n'est annoncé.
