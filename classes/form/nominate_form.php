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
 * Nominate attendee form.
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
 * Name an attendee for an unnamed seat.
 */
class nominate_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'seatid');
        $mform->setType('seatid', PARAM_INT);
        $mform->addElement('text', 'firstname', get_string('firstname'), ['size' => 20]);
        $mform->setType('firstname', PARAM_NOTAGS);
        $mform->addRule('firstname', null, 'required', null, 'client');
        $mform->addElement('text', 'lastname', get_string('lastname'), ['size' => 20]);
        $mform->setType('lastname', PARAM_NOTAGS);
        $mform->addRule('lastname', null, 'required', null, 'client');
        $mform->addElement('text', 'email', get_string('email'), ['size' => 30]);
        $mform->setType('email', PARAM_TEXT); // Checked by validate_email().
        $mform->applyFilter('email', 'trim');
        $mform->addRule('email', null, 'required', null, 'client');
        $how = [];
        $how[] = $mform->createElement('radio', 'method', '', get_string('nominate_direct', 'local_sellcourses'), 'direct');
        $how[] = $mform->createElement('radio', 'method', '', get_string('nominate_invite', 'local_sellcourses'), 'invite');
        $mform->addGroup($how, 'g_method', get_string('nominate_how', 'local_sellcourses'), '<br>', false);
        $mform->setDefault('method', 'direct');
        $this->add_action_buttons(true, get_string('nominate_save', 'local_sellcourses'));
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!validate_email($data['email'])) {
            $errors['email'] = get_string('invalidemail');
        }
        return $errors;
    }
}
