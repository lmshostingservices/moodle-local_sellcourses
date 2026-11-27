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
 * Quote builder form.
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
 * Quote builder: what, who, where, when, and the priced lines.
 */
class quote_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $cd = $this->_customdata;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('header', 'h_request', get_string('quoterequest', 'local_sellcourses'));
        $mform->addElement('select', 'customerid', get_string('customer', 'local_sellcourses'), $cd['customers']);
        $mform->addRule('customerid', null, 'required', null, 'client');
        $mform->addElement('select', 'productid', get_string('course', 'local_sellcourses'), $cd['products']);
        $mform->addRule('productid', null, 'required', null, 'client');
        $mform->addElement('text', 'participants', get_string('participants', 'local_sellcourses'), ['size' => 5]);
        $mform->setType('participants', PARAM_INT);
        $mform->setDefault('participants', 10);
        $mform->addElement('text', 'days', get_string('trainingdays', 'local_sellcourses'), ['size' => 5]);
        $mform->setType('days', PARAM_INT);
        $mform->setDefault('days', 1);
        $mform->addElement('text', 'location', get_string('traininglocation', 'local_sellcourses'), ['size' => 60]);
        $mform->setType('location', PARAM_TEXT);
        $mform->addElement('text', 'traveldistance', get_string('traveldistance', 'local_sellcourses'), ['size' => 5]);
        $mform->setType('traveldistance', PARAM_INT);
        $mform->addHelpButton('traveldistance', 'traveldistance', 'local_sellcourses');
        $mform->addElement(
            'textarea',
            'preferreddates',
            get_string('preferreddates', 'local_sellcourses'),
            ['rows' => 2, 'cols' => 60]
        );
        $mform->setType('preferreddates', PARAM_TEXT);
        $mform->addElement('textarea', 'notes', get_string('notes', 'local_sellcourses'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('notes', PARAM_TEXT);

        $mform->addElement('header', 'h_date', get_string('proposeddate', 'local_sellcourses'));
        $mform->setExpanded('h_date');
        $mform->addElement(
            'date_time_selector',
            'proposeddate',
            get_string('proposeddate', 'local_sellcourses'),
            ['optional' => true, 'step' => 15]
        );
        $mform->addElement(
            'select',
            'venueid',
            get_string('venue', 'local_sellcourses'),
            [0 => get_string('atclientsite', 'local_sellcourses')] + $cd['venues']
        );

        $mform->addElement('header', 'h_lines', get_string('quotelines', 'local_sellcourses'));
        $mform->setExpanded('h_lines');
        $mform->addElement('static', 'lineshelp', '', get_string('quotelines_help', 'local_sellcourses'));
        $count = max(1, (int)($cd['linecount'] ?? 0)) + 1;
        for ($i = 0; $i < $count; $i++) {
            $group = [
                $mform->createElement('text', "ldesc[$i]", '', ['size' => 44,
                    'placeholder' => get_string('description', 'local_sellcourses')]),
                $mform->createElement('text', "lqty[$i]", '', ['size' => 4, 'placeholder' => get_string(
                    'qty',
                    'local_sellcourses'
                )]),
                $mform->createElement('text', "lprice[$i]", '', ['size' => 8, 'placeholder' => get_string(
                    'unitprice',
                    'local_sellcourses'
                )]),
            ];
            $mform->addGroup($group, "line$i", get_string('linen', 'local_sellcourses', $i + 1), ' ', false);
            $mform->setType("ldesc[$i]", PARAM_TEXT);
            $mform->setType("lqty[$i]", PARAM_FLOAT);
            $mform->setType("lprice[$i]", PARAM_FLOAT);
            $mform->addElement('hidden', "ltype[$i]", 'custom');
            $mform->setType("ltype[$i]", PARAM_ALPHA);
            $mform->addElement('hidden', "lgstfree[$i]", 0);
            $mform->setType("lgstfree[$i]", PARAM_INT);
        }

        $buttons = [
            $mform->createElement('submit', 'submitbutton', get_string('savechanges')),
            $mform->createElement('submit', 'recalculate', get_string('recalculate', 'local_sellcourses')),
            $mform->createElement('cancel'),
        ];
        $mform->addGroup($buttons, 'buttonar', '', [' '], false);
        $mform->closeHeaderBefore('buttonar');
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
        if ((int)$data['participants'] < 1) {
            $errors['participants'] = get_string('error_atleastone', 'local_sellcourses');
        }
        if ((int)$data['days'] < 1) {
            $errors['days'] = get_string('error_atleastone', 'local_sellcourses');
        }
        foreach ((array)($data['lprice'] ?? []) as $i => $price) {
            if ((float)$price < 0 || (float)($data['lqty'][$i] ?? 0) < 0) {
                $errors["line$i"] = get_string('error_negative', 'local_sellcourses');
            }
        }
        return $errors;
    }
}
