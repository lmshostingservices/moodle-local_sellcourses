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
 * Brand form.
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
 * Brand form.
 */
class brand_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'name', get_string('brandname', 'local_sellcourses'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addElement('text', 'shortname', get_string('brandshortname', 'local_sellcourses'), ['size' => 20]);
        $mform->setType('shortname', PARAM_ALPHANUMEXT);
        $mform->addRule('shortname', null, 'required', null, 'client');
        $mform->addHelpButton('shortname', 'brandshortname', 'local_sellcourses');
        $mform->addElement('text', 'colour', get_string('brandcolour', 'local_sellcourses'), ['size' => 10,
            'placeholder' => '#0f6cbf']);
        $mform->setType('colour', PARAM_TEXT);
        $mform->addElement('text', 'logourl', get_string('brandlogo', 'local_sellcourses'), ['size' => 60]);
        $mform->setType('logourl', PARAM_URL);
        $mform->addElement('text', 'website', get_string('brandwebsite', 'local_sellcourses'), ['size' => 60]);
        $mform->setType('website', PARAM_URL);
        $mform->addElement('header', 'h_invoice', get_string('brandinvoice', 'local_sellcourses'));
        $mform->setExpanded('h_invoice');
        $mform->addElement('text', 'abn', get_string('abn', 'local_sellcourses'), ['size' => 20]);
        $mform->setType('abn', PARAM_TEXT);
        $mform->addElement('textarea', 'address', get_string('businessaddress', 'local_sellcourses'), ['rows' => 3, 'cols' => 50]);
        $mform->setType('address', PARAM_TEXT);
        $mform->addElement('text', 'email', get_string('email'), ['size' => 40]);
        $mform->setType('email', PARAM_EMAIL);
        $mform->addElement('textarea', 'invoicefooter', get_string('invoicefooter', 'local_sellcourses'), ['rows' => 3,
            'cols' => 50]);
        $mform->setType('invoicefooter', PARAM_TEXT);
        $this->add_action_buttons(true, get_string('savebrand', 'local_sellcourses'));
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);
        if (
            $DB->record_exists_select('local_sellcourses_brand', 'shortname = :s AND id <> :id', ['s' => $data['shortname'],
                'id' => (int)$data['id']])
        ) {
            $errors['shortname'] = get_string('error_brandexists', 'local_sellcourses');
        }
        if ($data['colour'] !== '' && \local_sellcourses\local\brands::safe_colour($data['colour']) === '') {
            $errors['colour'] = get_string('error_colour', 'local_sellcourses');
        }
        return $errors;
    }
}
