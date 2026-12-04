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
 * Terms and documents form.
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
 * Terms and documents form. Saving changed content publishes a new version.
 */
class terms_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'title', get_string('termstitle', 'local_sellcourses'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $audiences = [];
        foreach (['company', 'student', 'all'] as $a) {
            $audiences[$a] = get_string('audience_' . $a, 'local_sellcourses');
        }
        $mform->addElement('select', 'audience', get_string('audience', 'local_sellcourses'), $audiences);
        $mform->addHelpButton('audience', 'audience', 'local_sellcourses');
        $mform->addElement(
            'editor',
            'content_editor',
            get_string('termscontent', 'local_sellcourses'),
            ['rows' => 12],
            ['maxfiles' => 0]
        );
        $mform->setType('content_editor', PARAM_RAW); // Editor, format_text() on output; pipeline-ignore: PARAM_RAW.
        $mform->addElement('advcheckbox', 'required', get_string('termsrequired', 'local_sellcourses'));
        $mform->setDefault('required', 1);
        $mform->addElement('advcheckbox', 'active', get_string('termsactive', 'local_sellcourses'));
        $mform->setDefault('active', 1);
        $this->add_action_buttons(true, get_string('saveterms', 'local_sellcourses'));
    }
}
