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
 * Session form.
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
 * Session form: dates, capacity pool and the products sold into it.
 */
class session_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        global $DB;
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('header', 'h_session', get_string('session', 'local_sellcourses'));
        $mform->addElement('text', 'name', get_string('sessionname', 'local_sellcourses'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $venues = [0 => get_string('novenue', 'local_sellcourses')] +
            $DB->get_records_menu('local_sellcourses_venue', null, 'name', 'id, name');
        $mform->addElement('select', 'venueid', get_string('venue', 'local_sellcourses'), $venues);
        $mform->addElement('date_time_selector', 'timestart', get_string('sessionstart', 'local_sellcourses'));
        $mform->addElement('date_time_selector', 'timeend', get_string('sessionend', 'local_sellcourses'));
        $mform->addElement('advcheckbox', 'private', get_string('privatesession', 'local_sellcourses'));
        $mform->addHelpButton('private', 'privatesession', 'local_sellcourses');
        $statuses = ['scheduled' => get_string('status_scheduled', 'local_sellcourses'),
            'reserved' => get_string('status_reserved', 'local_sellcourses'),
            'cancelled' => get_string('status_cancelled', 'local_sellcourses')];
        $mform->addElement('select', 'status', get_string('status'), $statuses);

        $mform->addElement('header', 'h_capacity', get_string('capacityandbooking', 'local_sellcourses'));
        $mform->setExpanded('h_capacity');
        $mform->addElement('text', 'capacity', get_string('sharedcapacity', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('capacity', PARAM_INT);
        $mform->addRule('capacity', null, 'required', null, 'client');
        $mform->addHelpButton('capacity', 'sharedcapacity', 'local_sellcourses');
        $mform->addElement('text', 'minseats', get_string('minseats', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('minseats', PARAM_INT);
        $mform->addElement('date_time_selector', 'bookopen', get_string('bookopen', 'local_sellcourses'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'bookclose', get_string('bookclose', 'local_sellcourses'), ['optional' => true]);
        $mform->addElement('text', 'cutoffhours', get_string('cutoffhours', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('cutoffhours', PARAM_INT);
        $mform->addHelpButton('cutoffhours', 'cutoffhours', 'local_sellcourses');

        $mform->addElement('header', 'h_lastminute', get_string('lastminute', 'local_sellcourses'));
        $mform->addElement('text', 'lmdays', get_string('lmdays', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('lmdays', PARAM_INT);
        $mform->setDefault('lmdays', 0);
        $mform->addHelpButton('lmdays', 'lmdays', 'local_sellcourses');
        $mform->addElement('text', 'lmpct', get_string('lmpct', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('lmpct', PARAM_FLOAT);
        $mform->setDefault('lmpct', 0);

        $mform->addElement('header', 'h_products', get_string('productsinsession', 'local_sellcourses'));
        $mform->setExpanded('h_products');
        $mform->addElement('static', 'productshelp', '', get_string('productsinsession_help', 'local_sellcourses'));
        $products = $DB->get_records('local_sellcourses_product', null, 'sortorder, name');
        foreach ($products as $p) {
            $group = [];
            $group[] = $mform->createElement(
                'advcheckbox',
                'offer_' . $p->id,
                '',
                format_string($p->name) . ($p->code ? ' (' . s($p->code) . ')' : '')
            );
            $group[] = $mform->createElement(
                'text',
                'offerprice_' . $p->id,
                '',
                ['size' => 8, 'placeholder' => number_format((float)$p->price, 2)]
            );
            $mform->setType('offerprice_' . $p->id, PARAM_TEXT); // Price, checked in validation().
            $mform->applyFilter('offerprice_' . $p->id, 'trim');
            $mform->addGroup(
                $group,
                'g_offer_' . $p->id,
                '',
                ' ' . get_string('priceoverride', 'local_sellcourses') . ' ',
                false
            );
        }
        if (!$products) {
            $mform->addElement('static', 'noproducts', '', get_string('noproductsyet', 'local_sellcourses'));
        }

        $mform->addElement('header', 'h_notes', get_string('notes', 'local_sellcourses'));
        $mform->addElement('textarea', 'notes', get_string('notes', 'local_sellcourses'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('notes', PARAM_TEXT);
        $this->add_action_buttons(true, get_string('savesession', 'local_sellcourses'));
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
        if ($data['timeend'] && $data['timeend'] < $data['timestart']) {
            $errors['timeend'] = get_string('error_endbeforestart', 'local_sellcourses');
        }
        if ($data['capacity'] < 1) {
            $errors['capacity'] = get_string('error_capacity', 'local_sellcourses');
        }
        foreach ($data as $key => $value) {
            if (strpos($key, 'offerprice_') === 0 && $value !== '' && (!is_numeric($value) || $value < 0)) {
                $errors['g_offer_' . substr($key, 11)] = get_string('error_negative', 'local_sellcourses');
            }
        }
        return $errors;
    }
}
