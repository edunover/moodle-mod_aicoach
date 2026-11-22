<?php
// This file is part of the AI Coach evaluation edition.
// See LICENCE-BETA.md for the terms that apply to EDUNOVER code.

namespace mod_aicoach\task;

/**
 * Notify authorised course staff and site administrators without including learner or source content.
 *
 * @package    mod_aicoach
 * @copyright  2026 Christophe Coussement, EDUNOVER
 * @license    LICENCE-BETA.md EDUNOVER beta evaluation licence
 */
final class notify_generation_incident extends \core\task\adhoc_task {
    /**
     * Send one native notification to each current authorised recipient.
     */
    public function execute(): void {
        global $DB;
        $data = $this->get_custom_data();
        $cm = get_coursemodule_from_id('aicoach', $data->cmid, 0, false, IGNORE_MISSING);
        if (!$cm) {
            return;
        }
        $activity = $DB->get_record('aicoach', ['id' => $cm->instance], '*', IGNORE_MISSING);
        if (!$activity) {
            return;
        }
        $context = \context_module::instance($cm->id);
        $recipients = get_enrolled_users($context, 'mod/aicoach:receivealerts', 0, 'u.*', null, 0, 0, true) + get_admins();
        foreach ($recipients as $recipient) {
            if (
                $recipient->deleted || $recipient->suspended
                || !has_capability('mod/aicoach:receivealerts', $context, $recipient)
            ) {
                continue;
            }
            $language = $recipient->lang ?: 'en';
            $strings = get_string_manager();
            $details = (object) [
                'activity' => strip_tags(format_string($activity->name, true, ['context' => $context])),
                'count' => $data->rejections, 'reason' => $data->reason,
                'stage' => $strings->get_string('incidentstage_' . $data->stage, 'mod_aicoach', null, $language),
                'outcome' => $strings->get_string('incidentoutcome_' . $data->outcome, 'mod_aicoach', null, $language),
                'time' => userdate($data->time, '', $recipient->timezone),
            ];
            $message = new \core\message\message();
            $message->component = 'mod_aicoach';
            $message->name = 'generationincident';
            $message->notification = 1;
            $message->courseid = $cm->course;
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $recipient;
            $message->subject = $strings->get_string('incidentsubject', 'mod_aicoach', $details->activity, $language);
            $message->fullmessage = $strings->get_string('incidentbody', 'mod_aicoach', $details, $language);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '';
            $message->smallmessage = $message->fullmessage;
            $message->contexturl = (new \moodle_url('/mod/aicoach/view.php', ['id' => $cm->id]))->out(false);
            $message->contexturlname = $details->activity;
            if (!message_send($message)) {
                throw new \moodle_exception('incidentdeliveryfailed', 'mod_aicoach');
            }
        }
    }
}
