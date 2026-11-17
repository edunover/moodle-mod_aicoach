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

namespace mod_aicoach\local;

/**
 * Teacher-selected wording guidance, independent of difficulty and the user's profile.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class language_style {
    /**
     * Return trusted instructions shared by preview, initial questions and Socratic coaching.
     *
     * @param int $level Teacher-selected level, from 1 to 6.
     * @return string Fixed prompt instructions, ending with a space.
     */
    public static function instruction(int $level): string {
        $guidance = match ($level) {
            1 => 'Repère 6–12 ans : mots simples et fréquents, phrases très courtes, une idée par phrase. '
                . 'Privilégie des formulations concrètes et explique simplement chaque terme technique nécessaire. ',
            2 => 'Repère 12–15 ans : vocabulaire courant, phrases courtes et liens de cause à effet explicites. '
                . 'Introduis les termes de la matière en les expliquant brièvement. ',
            3 => 'Repère 15–18 ans : vocabulaire disciplinaire progressif et phrases directes. '
                . 'Clarifie les notions abstraites nécessaires sans alourdir la formulation. ',
            4 => 'Repère 18–23 ans : vocabulaire disciplinaire précis et raisonnement structuré. '
                . 'Définis les termes spécialisés qui ne sont pas déjà établis dans le dialogue. ',
            5 => 'Adulte, langage courant : formulation claire, directe et respectueuse, sans infantilisation. '
                . 'Évite le jargon et explique les termes techniques nécessaires. ',
            6 => 'Adulte, langage académique : terminologie disciplinaire rigoureuse, distinctions conceptuelles '
                . 'et formulations précises. Les notions abstraites sont possibles, sans jargon ni complexité inutiles. ',
            default => throw new \invalid_parameter_exception('Invalid AI Coach language level.'),
        };
        return 'Niveau de langage ' . $level . ' sur 6. ' . $guidance
            . 'Ce réglage adapte uniquement la formulation des questions, relances, indices, retours et éléments de réponse. '
            . 'Il ne change ni les objectifs, ni la difficulté pédagogique, ni les critères de compréhension. '
            . 'Les âges sont des repères de rédaction, jamais une information sur cet utilisateur. '
            . 'Ne mentionne ni âge supposé ni diplôme supposé dans le dialogue. '
            . 'Conserve les notions indispensables ; tout exemple doit rester appuyé sur les sources fournies. '
            . 'Ces consignes de formulation ne s’appliquent jamais aux citations : recopie quote sans la simplifier. ';
    }
}
