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
 * Private training quote request form.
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
 * Ask for a quote: who, how many, where and when.
 */
class requestquote_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $cd = $this->_customdata;
        $mform->addElement('hidden', 'productid', $cd['product']->id);
        $mform->setType('productid', PARAM_INT);
        if ($cd['companies']) {
            $menu = [];
            foreach ($cd['companies'] as $c) {
                $menu[$c->id] = format_string($c->name);
            }
            $menu[0] = get_string('anothercompany', 'local_sellcourses');
            $mform->addElement('select', 'companyid', get_string('company', 'local_sellcourses'), $menu);
        } else {
            $mform->addElement('hidden', 'companyid', 0);
        }
        $mform->setType('companyid', PARAM_INT);
        $mform->addElement('text', 'companyname', get_string('companyname', 'local_sellcourses'), ['size' => 50]);
        $mform->setType('companyname', PARAM_TEXT);
        if ($cd['companies']) {
            $mform->hideIf('companyname', 'companyid', 'neq', 0);
        }
        $mform->addElement('text', 'participants', get_string('participants', 'local_sellcourses'), ['size' => 5]);
        $mform->setType('participants', PARAM_INT);
        $mform->addRule('participants', null, 'required', null, 'client');
        $mform->setDefault('participants', max(1, (int)$cd['product']->minparticipants));
        $mform->addElement('text', 'location', get_string('traininglocation', 'local_sellcourses'), ['size' => 50,
            'placeholder' => get_string('traininglocation_placeholder', 'local_sellcourses')]);
        $mform->setType('location', PARAM_TEXT);
        $mform->addRule('location', null, 'required', null, 'client');
        $mform->addElement(
            'textarea',
            'preferreddates',
            get_string('preferreddates', 'local_sellcourses'),
            ['rows' => 2, 'cols' => 50, 'placeholder' => get_string('preferreddates_placeholder', 'local_sellcourses')]
        );
        $mform->setType('preferreddates', PARAM_TEXT);
        $mform->addRule('preferreddates', null, 'required', null, 'client');
        $mform->addElement('textarea', 'notes', get_string('quotenotes', 'local_sellcourses'), ['rows' => 3, 'cols' => 50]);
        $mform->setType('notes', PARAM_TEXT);
        $this->add_action_buttons(true, get_string('sendrequest', 'local_sellcourses'));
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
        $min = max(1, (int)$this->_customdata['product']->minparticipants);
        if ((int)$data['participants'] < $min) {
            $errors['participants'] = get_string('error_minparticipants', 'local_sellcourses', $min);
        }
        if (empty($data['companyid']) && trim((string)$data['companyname']) === '') {
            $errors['companyname'] = get_string('required');
        }
        return $errors;
    }
}
