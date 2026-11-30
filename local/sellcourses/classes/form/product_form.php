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
 * Product form.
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
 * Product form.
 */
class product_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'name', get_string('productname', 'local_sellcourses'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addElement('text', 'code', get_string('productcode', 'local_sellcourses'), ['size' => 20]);
        $mform->setType('code', PARAM_TEXT);
        $mform->addHelpButton('code', 'productcode', 'local_sellcourses');
        $mform->addElement('editor', 'summary_editor', get_string('summary'), ['rows' => 6], ['maxfiles' => 0]);
        $mform->setType('summary_editor', PARAM_RAW); // Editor, format_text() on output; pipeline-ignore: PARAM_RAW.
        $options = ['multiple' => true, 'includefrontpage' => false];
        $mform->addElement('course', 'courseids', get_string('productcourses', 'local_sellcourses'), $options);
        $mform->addHelpButton('courseids', 'productcourses', 'local_sellcourses');
        $mform->addElement('text', 'price', get_string('price', 'local_sellcourses'), ['size' => 10]);
        $mform->setType('price', PARAM_FLOAT);
        $mform->addRule('price', null, 'required', null, 'client');
        $mform->addElement('advcheckbox', 'gstfree', get_string('gstfree', 'local_sellcourses'));
        $delivery = [];
        foreach (['facetoface', 'blended', 'online'] as $d) {
            $delivery[$d] = get_string('delivery_' . $d, 'local_sellcourses');
        }
        $mform->addElement('select', 'delivery', get_string('delivery', 'local_sellcourses'), $delivery);
        $mform->addElement('text', 'duration', get_string('duration', 'local_sellcourses'), ['size' => 30]);
        $mform->setType('duration', PARAM_TEXT);
        $mform->addElement('advcheckbox', 'visible', get_string('visibleincatalogue', 'local_sellcourses'));
        $mform->setDefault('visible', 1);
        $brands = \local_sellcourses\local\brands::menu();
        if (count($brands) > 1) {
            $mform->addElement('select', 'brandid', get_string('brand', 'local_sellcourses'), $brands);
        } else {
            $mform->addElement('hidden', 'brandid', 0);
        }
        $mform->setType('brandid', PARAM_INT);

        $mform->addElement('header', 'h_rules', get_string('bookingrules', 'local_sellcourses'));
        $mform->addElement(
            'course',
            'prereqcourseid',
            get_string('prereqcourse', 'local_sellcourses'),
            ['multiple' => false, 'noselectionstring' => get_string('none')]
        );
        $mform->addHelpButton('prereqcourseid', 'prereqcourse', 'local_sellcourses');
        $mform->addElement('text', 'validitydays', get_string('validitydays', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('validitydays', PARAM_INT);
        $mform->addHelpButton('validitydays', 'validitydays', 'local_sellcourses');

        $mform->addElement('header', 'h_private', get_string('privatetraining', 'local_sellcourses'));
        $mform->addElement('advcheckbox', 'privateenabled', get_string('privateenabled', 'local_sellcourses'));
        $mform->addHelpButton('privateenabled', 'privateenabled', 'local_sellcourses');
        foreach (['dayrate', 'privateperhead', 'minimumcharge'] as $f) {
            $mform->addElement('text', $f, get_string($f, 'local_sellcourses'), ['size' => 10]);
            $mform->setType($f, PARAM_FLOAT);
            $mform->setDefault($f, 0);
            $mform->hideIf($f, 'privateenabled', 'notchecked');
        }
        $mform->addHelpButton('dayrate', 'dayrate', 'local_sellcourses');
        $mform->addElement('text', 'minparticipants', get_string('minparticipants', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('minparticipants', PARAM_INT);
        $mform->setDefault('minparticipants', 1);
        $mform->hideIf('minparticipants', 'privateenabled', 'notchecked');
        $this->add_action_buttons(true, get_string('saveproduct', 'local_sellcourses'));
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
        foreach (['dayrate', 'privateperhead', 'minimumcharge', 'validitydays'] as $f) {
            if (isset($data[$f]) && $data[$f] < 0) {
                $errors[$f] = get_string('error_negative', 'local_sellcourses');
            }
        }
        if ($data['price'] < 0) {
            $errors['price'] = get_string('error_negative', 'local_sellcourses');
        }
        return $errors;
    }
}
