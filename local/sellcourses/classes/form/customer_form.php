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
 * Customer form.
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
 * Customer form.
 */
class customer_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $types = ['company' => get_string('customer_company', 'local_sellcourses'),
            'person' => get_string('customer_person', 'local_sellcourses')];
        $mform->addElement('select', 'type', get_string('customertype', 'local_sellcourses'), $types);
        $mform->addElement('text', 'name', get_string('customername', 'local_sellcourses'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addElement('text', 'abn', get_string('abn', 'local_sellcourses'), ['size' => 20]);
        $mform->setType('abn', PARAM_TEXT);
        $mform->addElement('text', 'billingemail', get_string('billingemail', 'local_sellcourses'), ['size' => 40]);
        $mform->setType('billingemail', PARAM_EMAIL);
        $mform->addElement('text', 'phone', get_string('phone1'), ['size' => 20]);
        $mform->setType('phone', PARAM_TEXT);
        $mform->addElement('header', 'h_terms', get_string('commercialterms', 'local_sellcourses'));
        $mform->setExpanded('h_terms');
        $mform->addElement('advcheckbox', 'creditapproved', get_string('creditapproved', 'local_sellcourses'));
        $mform->addHelpButton('creditapproved', 'creditapproved', 'local_sellcourses');
        $mform->addElement('text', 'paymentterms', get_string('paymentterms', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('paymentterms', PARAM_INT);
        $mform->addElement('advcheckbox', 'porequired', get_string('porequired', 'local_sellcourses'));
        $mform->addElement('text', 'poformat', get_string('poformat', 'local_sellcourses'), ['size' => 20]);
        $mform->setType('poformat', PARAM_TEXT);
        $mform->addHelpButton('poformat', 'poformat', 'local_sellcourses');
        $mform->hideIf('poformat', 'porequired', 'notchecked');
        $timings = [];
        foreach (['perbooking', 'monthly', 'aftercourse'] as $t) {
            $timings[$t] = get_string('timing_' . $t, 'local_sellcourses');
        }
        $mform->addElement('select', 'invoicetiming', get_string('invoicetiming', 'local_sellcourses'), $timings);
        $mform->addHelpButton('invoicetiming', 'invoicetiming', 'local_sellcourses');
        $mform->hideIf('invoicetiming', 'creditapproved', 'notchecked');
        global $DB;
        $groups = [0 => get_string('none')] + $DB->get_records_menu('local_sellcourses_pricegroup', null, 'name', 'id, name');
        $mform->addElement('select', 'pricegroupid', get_string('pricegroup', 'local_sellcourses'), $groups);
        $mform->addHelpButton('pricegroupid', 'pricegroup', 'local_sellcourses');
        $mform->addElement('text', 'clientportalid', get_string('clientportalid', 'local_sellcourses'), ['size' => 8]);
        $mform->setType('clientportalid', PARAM_INT);
        $mform->addHelpButton('clientportalid', 'clientportalid', 'local_sellcourses');
        $mform->addElement('text', 'xeroid', get_string('xeroid', 'local_sellcourses'), ['size' => 40]);
        $mform->setType('xeroid', PARAM_ALPHANUMEXT);
        $mform->addElement('header', 'h_people', get_string('customerpeople', 'local_sellcourses'));
        $mform->addElement('autocomplete', 'admins', get_string('customeradmins', 'local_sellcourses'), [], [
            'multiple' => true, 'ajax' => 'core_user/form_user_selector', 'valuehtmlcallback' => function ($userid) {
                $user = \core_user::get_user($userid);
                return $user ? fullname($user) . ' (' . s($user->email) . ')' : '';
            }]);
        $mform->addHelpButton('admins', 'customeradmins', 'local_sellcourses');
        $this->add_action_buttons(true, get_string('savecustomer', 'local_sellcourses'));
    }
}
