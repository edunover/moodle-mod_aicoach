<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\local;

/**
 * Teacher-selected wording guidance, independent of difficulty and the user's profile.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
final class language_style {
    /** @var string[] Profile names indexed by stable storage IDs, not ordered proficiency levels. */
    private const PROFILES = [11 => 'accessible', 12 => 'child', 13 => 'adult', 14 => 'academic'];

    /**
     * Return the same four translated choices for the activity form and administrator default.
     *
     * @return array Profile IDs and labels.
     */
    public static function options(): array {
        $options = [];
        foreach (self::PROFILES as $id => $key) {
            $options[$id] = get_string('languageprofile_' . $key, 'mod_aicoach');
        }
        return $options;
    }

    /**
     * Preserve historical labels when a report contains old levels and new profiles in the same attempt.
     *
     * @param int|null $level Recorded identifier, or null for an unknown period.
     * @return string Translated plain text label.
     */
    public static function label(?int $level): string {
        if (isset(self::PROFILES[$level])) {
            return get_string('languageprofile_' . self::PROFILES[$level], 'mod_aicoach');
        }
        return $level >= 1 && $level <= 6 ? get_string('languagelevel_' . $level, 'mod_aicoach')
            : get_string('reportunknown', 'mod_aicoach');
    }

    /**
     * Return trusted instructions shared by preview, initial questions and Socratic coaching.
     *
     * @param int $level Teacher-selected profile ID.
     * @return string Fixed prompt instructions, ending with a space.
     */
    public static function instruction(int $level): string {
        $guidance = match ($level) {
            11 => 'Très accessible, inspiré du FALC : une seule idée par phrase. Vise 8 à 12 mots par phrase '
                . 'quand la précision le permet. Utilise des mots fréquents et des verbes concrets à la voix active. '
                . 'Évite les métaphores, les sous-entendus, les doubles négations et les propositions imbriquées. '
                . 'Répète le nom de la notion plutôt qu’un pronom ambigu. Explique un mot difficile indispensable '
                . 'dans une phrase séparée, sans révéler la réponse recherchée. Place chaque phrase sur une nouvelle ligne '
                . '(échappe les sauts de ligne dans le JSON). Ton adulte respectueux, sans infantilisation. '
                . 'Exemple de formulation : « Quelle observation montre que votre idée fonctionne ? » '
                . 'Ne présente jamais le texte comme du FALC validé. ',
            12 => 'Enfant : vocabulaire concret, phrases courtes, verbes d’action. Ancre la formulation dans une '
                . 'situation familière lorsque les sources le permettent. Explique les termes nouveaux par un exemple '
                . 'simple issu des sources, sans donner le corrigé. Ton encourageant et naturel, sans langage de bébé, '
                . 'diminutifs ni félicitations automatiques. Exemple de formulation : '
                . '« Que pourriez-vous observer pour voir si votre idée fonctionne ? » ',
            13 => 'Adulte : langage courant, direct et respectueux. Privilégie une question concise, avec au plus '
                . 'une proposition subordonnée si elle est utile. Évite le jargon ; explique brièvement tout terme '
                . 'technique indispensable qui n’est pas déjà établi. Pas de mise en scène enfantine ni de simplification '
                . 'excessive. Exemple de formulation : « Quelle observation permettrait de vérifier votre idée ? » ',
            14 => 'Académique : emploie les termes précis de la discipline et les distinctions conceptuelles utiles '
                . 'à la notion travaillée. Conserve les nuances et conditions présentes dans les sources. '
                . 'Un terme technique exact est préférable à une longue périphrase. Ne complique pas les phrases '
                . 'pour paraître savant et n’ajoute pas d’exigence de raisonnement. Exemple de formulation : '
                . '« Quelle observation permettrait d’étayer votre hypothèse ? » ',
            default => throw new \invalid_parameter_exception('Invalid AI Coach language profile.'),
        };
        return 'Profil de langage : ' . $guidance
            . 'Ce réglage adapte uniquement la formulation des questions, relances, indices, retours et éléments de réponse. '
            . 'Il ne change ni les objectifs, ni la difficulté pédagogique, ni les critères de compréhension. '
            . 'Pose une seule question à la fois, sans plusieurs demandes cachées dans une phrase. '
            . 'Chaque nouvelle question doit se comprendre isolément, sans le titre, la citation ni le dialogue précédent. '
            . 'Nomme le rôle, l’activité, l’outil ou le concept dont tu demandes les propriétés. '
            . 'Utilise le nom attesté dans le titre ou le texte de la source cible. Avant de répondre, relis la question '
            . 'seule : si « ce rôle », « cet outil » ou un pronom n’a pas de référent explicite, remplace-le par son nom. '
            . 'Si ce nom est justement la réponse attendue, décris la situation avec les indices de la source sans le dévoiler. '
            . 'Si la source ne permet pas de préciser le sujet, choisis une autre question fondée sans inventer de contexte. '
            . 'Dans une relance, tu peux reprendre un référent déjà nommé dans l’échange visible de l’apprenant. '
            . 'Pour une notion complexe, conserve la cible et avance par une seule étape à chaque intervention. '
            . 'Ces profils ne décrivent ni l’âge réel, ni le diplôme, ni un handicap de cette personne : ne les suppose pas. '
            . 'Les exemples ci-dessus illustrent uniquement le style : ne copie pas leur sujet. Adapte ce style à la langue '
            . 'demandée (français, néerlandais ou anglais), sans changer cette langue ; vouvoie en français. '
            . 'Avant de répondre, reformule silencieusement toute phrase qui ne correspond pas au profil. '
            . 'Conserve les notions indispensables ; tout exemple doit rester appuyé sur les sources fournies. '
            . 'Ces consignes de formulation ne s’appliquent jamais aux citations : recopie quote sans la simplifier. ';
    }
}
