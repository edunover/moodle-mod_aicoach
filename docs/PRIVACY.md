# Données et confidentialité — 0.3.1-dev

La configuration de l’activité et la sélection des sources restent dans `aicoach` et `aicoach_sources`.
Le corpus complet n’est pas copié en base par le module. La préparation enseignant reste sans historique de prévisualisations.

## Sessions apprenantes

`aicoach_attempts` contient le propriétaire, le numéro et l’état de tentative, les paramètres figés, les contrôles de reprise,
les dates et le bilan éventuel. `aicoach_turns` contient les questions, les réponses attendues privées, les réponses de l’apprenant,
les retours du coach, la preuve interne et les indications d’aide. Ces données de travail permettent la reprise après interruption.

- Aucune conservation : suppression du dialogue et du bilan en base à la fin ; affichage temporaire du bilan pendant 15 minutes
  dans la session Moodle courante, limité aux cinq derniers bilans.
- Bilan : conservation des questions initiales, résultats, commentaires synthétiques et références, sans dialogue complet.
- Complète : conservation du dialogue et du bilan.

Le travail en cours est temporairement stocké dans les trois modes. La durée choisie s’applique après la dernière action,
y compris aux tentatives inactives ; la tâche quotidienne purge les contenus échus. Elle conserve les compteurs, propriétaires,
dates et états minimaux afin d’appliquer le nombre de tentatives autorisé. La suppression Privacy API supprime aussi ces compteurs.
Les exports et suppressions sont limités au propriétaire et aux contextes approuvés. Supprimer l’activité efface ses deux tables de session.

## Sous-système IA natif

Le texte autorisé des sources, les objectifs, la question et les réponses de l’apprenant sont transmis au générateur natif
avec l’utilisateur et le contexte Moodle courants. Les fournisseurs et modèles sont configurés par l’administrateur.
La politique native doit être acceptée avant un appel. Le module n’ajoute ni nom ni adresse électronique au prompt.
Les sources et les réponses peuvent contenir des données personnelles ; l’interface explique le traitement et la conservation.

core_ai détient ses propres journaux de prompts/réponses et de consentement. Il gère leur export et suppression.
Le réglage de conservation du module ne désactive ni ces journaux ni la conservation éventuelle chez le fournisseur.
Le module ne supprime jamais directement les tables IA partagées.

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
