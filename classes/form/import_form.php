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
 * CSV import upload form.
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
 * Pick what to import and upload the CSV.
 */
class import_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $types = [];
        foreach (['customers', 'products', 'sessions'] as $t) {
            $types[$t] = get_string('import_' . $t, 'local_sellcourses');
        }
        $mform->addElement('select', 'type', get_string('import_what', 'local_sellcourses'), $types);
        $mform->addElement(
            'filepicker',
            'csvfile',
            get_string('import_file', 'local_sellcourses'),
            null,
            ['accepted_types' => ['.csv', '.txt'], 'maxbytes' => 5 * 1024 * 1024]
        );
        $mform->addRule('csvfile', null, 'required');
        $this->add_action_buttons(false, get_string('import_check', 'local_sellcourses'));
    }
}
