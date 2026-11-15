<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Language strings.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

$string['aicoach:addinstance'] = 'Ajouter une activité Coach IA';
$string['aicoach:attempt'] = 'Utiliser le Coach IA';
$string['aicoach:preview'] = 'Générer une question de prévisualisation pour l’enseignant';
$string['aicoach:view'] = 'Consulter une activité Coach IA';
$string['aidisabled'] = 'La génération de texte IA est désactivée dans ce contexte.';
$string['aiempty'] = 'Le service IA a renvoyé une réponse vide.';
$string['aifailed'] = 'La génération de texte IA est indisponible. Réessayez ultérieurement.';
$string['aipolicyrequired'] = 'Acceptez la politique IA de Moodle avant d’utiliser le coach.';
$string['backtoactivity'] = 'Retour à l’activité';
$string['difficulty'] = 'Difficulté initiale';
$string['easy'] = 'Facile';
$string['emptysource'] = 'Une source sélectionnée ne contient aucun texte exploitable. Vérifiez les '
    . 'contenus vides, les chapitres masqués ou les ressources composées uniquement de '
    . 'médias.';
$string['expectedanswer'] = 'Éléments de réponse attendus';
$string['expiredpreview'] = 'Cette demande de génération a expiré ou a déjà été utilisée. Rechargez la page '
    . 'de préparation et vérifiez à nouveau le texte.';
$string['extractedtext'] = 'Texte préparé pour l’IA';
$string['extractionnotice'] = 'Vérifiez le texte complet ci-dessous avant la génération. Les chapitres masqués '
    . 'des Livres et leurs sous-chapitres sont exclus. Les chapitres vides, fichiers, '
    . 'images, sons, vidéos et pages externes ne sont pas extraits. Les filtres de '
    . 'contenu dynamique ne sont pas exécutés. Cette prévisualisation utilise vos '
    . 'propres droits d’accès.';
$string['generatedquestion'] = 'Question générée';
$string['generatequestion'] = 'Générer une question à partir du texte vérifié';
$string['generationnotice'] = 'La génération transmet les objectifs enregistrés et le texte affiché ci-dessus '
    . 'au fournisseur IA configuré dans Moodle. Enregistrez d’abord les modifications '
    . 'du formulaire. Chaque clic demande une génération et peut consommer du crédit '
    . 'fournisseur. Les journaux IA de Moodle et la conservation du fournisseur restent '
    . 'applicables. L’activité n’enregistre pas la question générée.';
$string['hard'] = 'Difficile';
$string['history_full'] = 'Dialogue complet et bilan dans l’activité';
$string['history_none'] = 'Sans dialogue ni bilan dans l’activité';
$string['history_summary'] = 'Bilan uniquement dans l’activité';
$string['historymode'] = 'Conservation du dialogue dans l’activité';
$string['historymode_help'] = 'Réglage prévu pour les sessions. Il ne désactive ni les journaux IA natifs de Moodle ni la '
    . 'conservation du fournisseur. Ce socle ne comporte aucune session apprenante. Les compteurs de '
    . 'tentatives seront conservés séparément.';
$string['invalidactor'] = 'La demande IA doit appartenir à l’utilisateur connecté.';
$string['invalidairesponse'] = 'La réponse IA ne respecte pas le format attendu. Aucune question n’a été '
    . 'acceptée. Vérifiez les objectifs avant de réessayer.';
$string['invalidaisource'] = 'La citation proposée par l’IA ne correspond pas à une source sélectionnée. '
    . 'Aucune question n’a été acceptée.';
$string['invaliddifficulty'] = 'Choisissez une difficulté de 1 à 3.';
$string['invalidhistorymode'] = 'Choisissez un mode de conservation valide.';
$string['invalidmaxattempts'] = 'Saisissez un entier entre 0 et 100.';
$string['invalidmaxquestions'] = 'Saisissez un entier entre 1 et 50.';
$string['invalidobjectives'] = 'Précisez les objectifs pédagogiques et raccourcissez le texte si nécessaire (4 '
    . '000 octets maximum).';
$string['invalidprogression'] = 'Choisissez une progression valide.';
$string['invalidprompt'] = 'Le texte transmis doit contenir entre 1 et 60000 octets.';
$string['maxattempts'] = 'Nombre maximal de tentatives';
$string['maxattempts_help'] = '0 signifie illimité ; sinon, de 1 à 100. Ce réglage sera appliqué lorsque les sessions '
    . 'apprenantes seront implémentées.';
$string['maxquestions'] = 'Questions par session';
$string['medium'] = 'Intermédiaire';
$string['missingsources'] = 'Certaines sources enregistrées ne sont plus disponibles. L’enregistrement d’une '
    . 'nouvelle sélection supprime leurs références.';
$string['modulename'] = 'Coach IA';
$string['modulename_help'] = 'Activité de coaching formatif en développement. L’enseignant peut sélectionner '
    . 'des Pages et Livres, vérifier leur texte et générer une question de '
    . 'prévisualisation. Les sessions apprenantes ne sont pas encore disponibles.';
$string['modulenameplural'] = 'Coachs IA';
$string['objectives'] = 'Objectifs pédagogiques';
$string['opensource'] = 'Ouvrir la source';
$string['pluginadministration'] = 'Administration du Coach IA';
$string['pluginname'] = 'Coach IA';
$string['preparation'] = 'Préparer les sources et prévisualiser une question';
$string['preparationbusy'] = 'Une autre modification de la préparation est en cours d’enregistrement. '
    . 'Réessayez.';
$string['privacy:metadata:core_ai'] = 'Les prévisualisations transmettent l’utilisateur et le contexte courants, les '
    . 'objectifs et le texte du cours sélectionné au sous-système IA natif. Celui-ci '
    . 'conserve l’acceptation de la politique et les journaux des requêtes/réponses, '
    . 'dont il gère l’export et la suppression. Le fournisseur configuré peut conserver '
    . 'des données. Aucune question générée n’est stockée par cette activité.';
$string['privacy:metadata:core_ai:contextid'] = 'L’identifiant du contexte de l’activité.';
$string['privacy:metadata:core_ai:generatedcontent'] = 'La réponse générée par le fournisseur IA configuré.';
$string['privacy:metadata:core_ai:prompt'] = 'La consigne, les objectifs et le texte du cours sélectionné.';
$string['privacy:metadata:core_ai:userid'] = 'L’identifiant de l’enseignant qui demande la génération.';
$string['progression'] = 'Progression des questions';
$string['progression_adaptive'] = 'Adaptative';
$string['progression_constant'] = 'Constante';
$string['progression_help'] = 'Constante conserve la difficulté initiale. Progressive commence toujours au niveau facile. '
    . 'Adaptative augmente après deux réponses correctes sans aide et diminue après une réponse '
    . 'incorrecte.';
$string['progression_progressive'] = 'Du facile au difficile';
$string['questionpreview'] = 'Prévisualisation d’une question';
$string['savedobjectives'] = 'Objectifs enregistrés :';
$string['savesources'] = 'Enregistrer et prévisualiser le texte';
$string['scaffoldnotice'] = 'La préparation enseignant est disponible : sélection de Pages et Livres, '
    . 'vérification du texte et prévisualisation d’une question IA. Le dialogue et '
    . 'l’évaluation des apprenants ne sont pas encore activés.';
$string['selectionhelp'] = 'Sélectionnez au maximum 20 Pages ou Livres. Les autres types d’activités sont '
    . 'affichés à titre indicatif.';
$string['selectsources'] = 'Sélectionnez au moins une Page ou un Livre.';
$string['sourceinventory'] = 'Inventaire des sources du cours';
$string['sourcequotation'] = 'Citation vérifiée dans la source';
$string['sourcetoolarge'] = 'La sélection dépasse la limite de prévisualisation de 40 000 octets ou de 100 '
    . 'passages. Réduisez la sélection ou le texte des sources. Aucun contenu n’a été '
    . 'tronqué.';
$string['sourceunavailable'] = 'Une source sélectionnée n’est pas prise en charge, est inaccessible ou '
    . 'n’appartient plus à ce cours. Vérifiez la sélection.';
$string['stalesources'] = 'Les sources ou les paramètres ont changé depuis votre vérification. Vérifiez le '
    . 'texte actualisé avant de générer une question.';
$string['status'] = 'État';
$string['teacherreview'] = 'Prévisualisation enseignant : relisez la question et les éléments de réponse. La '
    . 'présence de la citation confirme la source, pas la justesse pédagogique. Aucune '
    . 'évaluation d’apprenant n’a eu lieu.';
$string['toomanysources'] = 'Sélectionnez au maximum 20 sources.';
$string['type'] = 'Type';
$string['unsupported'] = 'Non pris en charge dans la première étape';
