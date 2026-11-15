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
$string['aicoach:view'] = 'Consulter une activité Coach IA';
$string['aidisabled'] = 'La génération de texte IA est désactivée dans ce contexte.';
$string['aiempty'] = 'Le service IA a renvoyé une réponse vide.';
$string['aifailed'] = 'La génération de texte IA est indisponible. Réessayez ultérieurement.';
$string['aipolicyrequired'] = 'Acceptez la politique IA de Moodle avant d’utiliser le coach.';
$string['difficulty'] = 'Difficulté initiale';
$string['easy'] = 'Facile';
$string['extractionplanned'] = 'Extraction prévue à la prochaine étape';
$string['hard'] = 'Difficile';
$string['history_full'] = 'Dialogue complet et bilan dans l’activité';
$string['history_none'] = 'Sans dialogue ni bilan dans l’activité';
$string['history_summary'] = 'Bilan uniquement dans l’activité';
$string['historymode'] = 'Conservation du dialogue dans l’activité';
$string['historymode_help'] = 'Réglage prévu pour les sessions. Il ne désactive ni les journaux IA natifs de Moodle ni la '
    . 'conservation du fournisseur. Ce socle ne comporte aucune session apprenante. Les compteurs de '
    . 'tentatives seront conservés séparément.';
$string['invalidactor'] = 'La demande IA doit appartenir à l’utilisateur connecté.';
$string['invaliddifficulty'] = 'Choisissez une difficulté de 1 à 3.';
$string['invalidhistorymode'] = 'Choisissez un mode de conservation valide.';
$string['invalidmaxattempts'] = 'Saisissez un entier entre 0 et 100.';
$string['invalidmaxquestions'] = 'Saisissez un entier entre 1 et 50.';
$string['invalidprogression'] = 'Choisissez une progression valide.';
$string['invalidprompt'] = 'Le texte transmis doit contenir entre 1 et 60000 octets.';
$string['maxattempts'] = 'Nombre maximal de tentatives';
$string['maxattempts_help'] = '0 signifie illimité ; sinon, de 1 à 100. Ce réglage sera appliqué lorsque les sessions '
    . 'apprenantes seront implémentées.';
$string['maxquestions'] = 'Questions par session';
$string['medium'] = 'Intermédiaire';
$string['modulename'] = 'Coach IA';
$string['modulename_help'] = 'Activité de coaching formatif en développement. Cette version fournit uniquement les '
    . 'paramètres et un inventaire des sources pour les enseignants.';
$string['modulenameplural'] = 'Coachs IA';
$string['objectives'] = 'Objectifs pédagogiques';
$string['pluginadministration'] = 'Administration du Coach IA';
$string['pluginname'] = 'Coach IA';
$string['privacy:metadata'] = 'Ce socle conserve uniquement la configuration de l’activité. Il ne comporte aucune session '
    . 'apprenante et son interface ne réalise aucun appel IA. Un fournisseur de confidentialité '
    . 'complet doit être développé avant activation du dialogue ; les journaux IA natifs relèvent de '
    . 'core_ai.';
$string['progression'] = 'Progression des questions';
$string['progression_adaptive'] = 'Adaptative';
$string['progression_constant'] = 'Constante';
$string['progression_help'] = 'Constante conserve la difficulté initiale. Progressive commence toujours au niveau facile. '
    . 'Adaptative augmente après deux réponses correctes sans aide et diminue après une réponse '
    . 'incorrecte.';
$string['progression_progressive'] = 'Du facile au difficile';
$string['scaffoldnotice'] = 'Socle de développement : paramètres et inventaire des sources disponibles. Le dialogue '
    . 'apprenant, la sélection des sources et l’évaluation ne sont pas encore activés.';
$string['sourceinventory'] = 'Inventaire des sources du cours';
$string['status'] = 'État';
$string['type'] = 'Type';
$string['unsupported'] = 'Non pris en charge dans la première étape';
