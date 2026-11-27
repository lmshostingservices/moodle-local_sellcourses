<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Invite acceptance form.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * An invited attendee completes their own registration and accepts student documents.
 *
 * Custom data: terms (active student documents), needsaccount (bool).
 */
class invite_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $c = $this->_customdata;
        $mform->addElement('hidden', 'token');
        $mform->setType('token', PARAM_ALPHANUM);
        $mform->addElement('text', 'firstname', get_string('firstname'), ['size' => 30]);
        $mform->setType('firstname', PARAM_NOTAGS);
        $mform->addRule('firstname', null, 'required', null, 'client');
        $mform->addElement('text', 'lastname', get_string('lastname'), ['size' => 30]);
        $mform->setType('lastname', PARAM_NOTAGS);
        $mform->addRule('lastname', null, 'required', null, 'client');
        $mform->addElement('static', 'emailshow', get_string('email'), s($c['email']));
        foreach ($c['terms'] as $t) {
            $link = \html_writer::link(
                new \moodle_url('/local/sellcourses/terms.php', ['id' => $t->id]),
                format_string($t->title),
                ['target' => '_blank']
            );
            $mform->addElement(
                'advcheckbox',
                'terms_' . $t->id,
                '',
                get_string('termsaccept', 'local_sellcourses', (object)['title' => $link, 'version' => $t->version])
            );
            if ($t->required) {
                $mform->addRule(
                    'terms_' . $t->id,
                    get_string('termsmustaccept', 'local_sellcourses'),
                    'required',
                    null,
                    'client'
                );
            }
        }
        $this->add_action_buttons(false, get_string('invite_accept', 'local_sellcourses'));
    }
}
