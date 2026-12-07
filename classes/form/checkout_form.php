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
 * Checkout form.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

use local_sellcourses\local\ui;

/**
 * Checkout: who is booking, who pays, who attends, how to pay, and terms.
 *
 * Custom data: lines (cart lines), companies (user's companies), customers (all, for admins),
 * terms (active company/all documents), terms_person (active student/all documents), admin (bool),
 * cardenabled (bool).
 */
class checkout_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $c = $this->_customdata;
        $loggedin = isloggedin() && !isguestuser();

        // 1. Booker.
        $mform->addElement('header', 'h_booker', get_string('checkout_booker', 'local_sellcourses'));
        $mform->setExpanded('h_booker');
        if (!$loggedin) {
            $mform->addElement('static', 'loginhint', '', get_string(
                'checkout_loginhint',
                'local_sellcourses',
                (new \moodle_url('/login/index.php'))->out(false)
            ));
            $mform->addElement('text', 'firstname', get_string('firstname'), ['size' => 30, 'autocomplete' => 'given-name']);
            $mform->setType('firstname', PARAM_NOTAGS);
            $mform->addRule('firstname', null, 'required', null, 'client');
            $mform->addElement('text', 'lastname', get_string('lastname'), ['size' => 30, 'autocomplete' => 'family-name']);
            $mform->setType('lastname', PARAM_NOTAGS);
            $mform->addRule('lastname', null, 'required', null, 'client');
            $mform->addElement('text', 'email', get_string('email'), ['size' => 40, 'autocomplete' => 'email']);
            $mform->setType('email', PARAM_TEXT); // Checked by validate_email().
            $mform->applyFilter('email', 'trim');
            $mform->addRule('email', null, 'required', null, 'client');
        }
        $for = [];
        $for[] = $mform->createElement('radio', 'bookingfor', '', get_string('bookingfor_myself', 'local_sellcourses'), 'myself');
        $for[] = $mform->createElement('radio', 'bookingfor', '', get_string('bookingfor_company', 'local_sellcourses'), 'company');
        if (!empty($c['admin'])) {
            $for[] = $mform->createElement(
                'radio',
                'bookingfor',
                '',
                get_string('bookingfor_customer', 'local_sellcourses'),
                'customer'
            );
        }
        $mform->addGroup($for, 'g_bookingfor', get_string('whopays', 'local_sellcourses'), '<br>', false);
        $mform->setDefault('bookingfor', empty($c['companies']) ? 'myself' : 'company');

        $companies = [0 => get_string('newcompany', 'local_sellcourses')];
        foreach ($c['companies'] as $co) {
            $companies[$co->id] = format_string($co->name);
        }
        $mform->addElement('select', 'companyid', get_string('company', 'local_sellcourses'), $companies);
        $mform->hideIf('companyid', 'bookingfor', 'neq', 'company');
        if (count($companies) > 1) {
            $mform->setDefault('companyid', array_key_last($companies));
        }
        $mform->addElement('text', 'companyname', get_string('companyname', 'local_sellcourses'), ['size' => 40,
            'autocomplete' => 'organization']);
        $mform->setType('companyname', PARAM_TEXT);
        $mform->hideIf('companyname', 'bookingfor', 'neq', 'company');
        $mform->hideIf('companyname', 'companyid', 'neq', 0);
        $mform->addElement('text', 'abn', get_string('abn', 'local_sellcourses'), ['size' => 20]);
        $mform->setType('abn', PARAM_TEXT);
        $mform->hideIf('abn', 'bookingfor', 'neq', 'company');
        $mform->hideIf('abn', 'companyid', 'neq', 0);
        if (!empty($c['admin'])) {
            $customers = [0 => get_string('choosedots')];
            foreach ($c['customers'] as $cu) {
                $customers[$cu->id] = format_string($cu->name);
            }
            $mform->addElement('autocomplete', 'customerid', get_string('customer', 'local_sellcourses'), $customers);
            $mform->hideIf('customerid', 'bookingfor', 'neq', 'customer');
        }
        $mform->addElement('text', 'ponumber', get_string('ponumber', 'local_sellcourses'), ['size' => 20]);
        $mform->setType('ponumber', PARAM_TEXT);
        $mform->hideIf('ponumber', 'bookingfor', 'eq', 'myself');

        // 2. Attendees.
        $mform->addElement('header', 'h_attendees', get_string('checkout_attendees', 'local_sellcourses'));
        $mform->setExpanded('h_attendees');
        $mform->addElement('static', 'attendeeshelp', '', get_string('checkout_attendees_help', 'local_sellcourses'));
        foreach (array_values($c['lines']) as $i => $line) {
            $title = format_string($line->product->name) . ' · ' . ui::session_dates($line->session);
            $mform->addElement('static', "linehead_$i", '', \html_writer::tag('strong', s($title)));
            for ($j = 0; $j < $line->quantity; $j++) {
                $g = [];
                $g[] = $mform->createElement(
                    'text',
                    "att_{$i}_{$j}_firstname",
                    '',
                    ['size' => 14, 'placeholder' => get_string('firstname'), 'aria-label' => get_string('firstname')]
                );
                $g[] = $mform->createElement(
                    'text',
                    "att_{$i}_{$j}_lastname",
                    '',
                    ['size' => 14, 'placeholder' => get_string('lastname'), 'aria-label' => get_string('lastname')]
                );
                $g[] = $mform->createElement(
                    'text',
                    "att_{$i}_{$j}_email",
                    '',
                    ['size' => 26, 'placeholder' => get_string('email'), 'aria-label' => get_string('email')]
                );
                foreach (['firstname', 'lastname', 'email'] as $f) {
                    $mform->setType("att_{$i}_{$j}_{$f}", PARAM_TEXT); // Attendee name or email.
                    $mform->applyFilter("att_{$i}_{$j}_{$f}", 'trim');
                }
                $mform->addGroup($g, "g_att_{$i}_{$j}", get_string('seatn', 'local_sellcourses', $j + 1), ' ', false);
            }
        }

        // 3. Payment.
        $mform->addElement('header', 'h_payment', get_string('checkout_payment', 'local_sellcourses'));
        $mform->setExpanded('h_payment');
        $pay = [];
        if (!empty($c['cardenabled'])) {
            $pay[] = $mform->createElement('radio', 'paymentpath', '', get_string('path_card', 'local_sellcourses'), 'card');
        }
        $pay[] = $mform->createElement('radio', 'paymentpath', '', get_string('path_invoice', 'local_sellcourses'), 'invoice');
        if (!empty($c['admin'])) {
            $pay[] = $mform->createElement(
                'radio',
                'paymentpath',
                '',
                get_string('path_external', 'local_sellcourses'),
                'external'
            );
            $pay[] = $mform->createElement(
                'radio',
                'paymentpath',
                '',
                get_string('path_complimentary', 'local_sellcourses'),
                'complimentary'
            );
        }
        $mform->addGroup($pay, 'g_paymentpath', get_string('paymentmethod', 'local_sellcourses'), '<br>', false);
        $mform->setDefault('paymentpath', !empty($c['cardenabled']) ? 'card' : 'invoice');
        $mform->addElement('static', 'invoicehint', '', get_string('path_invoice_help', 'local_sellcourses'));
        if (!empty($c['admin'])) {
            $mform->addElement('text', 'paymentref', get_string('paymentref', 'local_sellcourses'), ['size' => 30]);
            $mform->setType('paymentref', PARAM_TEXT);
            $mform->hideIf('paymentref', 'paymentpath', 'neq', 'external');
        }

        // 4. Terms.
        $terms = $c['terms'] ?? [];
        if ($terms) {
            $mform->addElement('header', 'h_terms', get_string('checkout_terms', 'local_sellcourses'));
            $mform->setExpanded('h_terms');
            foreach ($terms as $t) {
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
                if ($t->audience === 'company') {
                    $mform->hideIf('terms_' . $t->id, 'bookingfor', 'eq', 'myself');
                } else if ($t->audience === 'student') {
                    $mform->hideIf('terms_' . $t->id, 'bookingfor', 'neq', 'myself');
                }
            }
        }
        $this->add_action_buttons(true, get_string('placebooking', 'local_sellcourses'));
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $DB, $CFG;
        $errors = parent::validation($data, $files);
        $c = $this->_customdata;
        if (!(isloggedin() && !isguestuser())) {
            if (!validate_email($data['email'] ?? '')) {
                $errors['email'] = get_string('invalidemail');
            } else if (
                $DB->record_exists_select(
                    'user',
                    'LOWER(email) = :e AND deleted = 0 AND mnethostid = :h',
                    ['e' => \core_text::strtolower($data['email']), 'h' => $CFG->mnet_localhost_id]
                )
            ) {
                $errors['email'] = get_string('error_emailexists', 'local_sellcourses');
            }
        }
        $customer = null;
        if ($data['bookingfor'] === 'company') {
            if (empty($data['companyid']) && trim($data['companyname'] ?? '') === '') {
                $errors['companyname'] = get_string('required');
            }
            if (!empty($data['companyid'])) {
                $customer = $c['companies'][$data['companyid']] ?? null;
            }
        } else if ($data['bookingfor'] === 'customer') {
            $customer = $c['customers'][$data['customerid'] ?? 0] ?? null;
            if (!$customer) {
                $errors['customerid'] = get_string('required');
            }
        }
        $path = $data['paymentpath'] ?? '';
        if ($path === 'invoice' && empty($c['admin']) && (!$customer || !$customer->creditapproved)) {
            $errors['g_paymentpath'] = get_string('error_noinvoice', 'local_sellcourses');
        }
        if (in_array($path, ['external', 'complimentary']) && empty($c['admin'])) {
            $errors['g_paymentpath'] = get_string('error_noinvoice', 'local_sellcourses');
        }
        if ($customer && $customer->porequired && trim($data['ponumber'] ?? '') === '') {
            $errors['ponumber'] = get_string('error_porequired', 'local_sellcourses');
        } else if (
            $customer && !empty($customer->poformat) && trim($data['ponumber'] ?? '') !== ''
                && !\local_sellcourses\local\order_manager::po_matches($customer->poformat, trim($data['ponumber']))
        ) {
            $errors['ponumber'] = get_string('error_poformat', 'local_sellcourses', s($customer->poformat));
        }
        if ($data['bookingfor'] === 'myself' && isloggedin() && !isguestuser()) {
            global $USER, $DB, $CFG;
            require_once($CFG->libdir . '/completionlib.php');
            foreach ($c['lines'] as $line) {
                $pid = (int)($line->product->prereqcourseid ?? 0);
                if (
                    $pid && ($course = $DB->get_record('course', ['id' => $pid]))
                        && !(new \completion_info($course))->is_course_complete($USER->id)
                ) {
                    $errors['bookingfor'] = get_string('error_prereq', 'local_sellcourses', (object)[
                        'course' => format_string($course->fullname), 'product' => format_string($line->product->name)]);
                }
            }
        }
        foreach ($this->required_terms($data['bookingfor']) as $t) {
            if (empty($data['terms_' . $t->id])) {
                $errors['terms_' . $t->id] = get_string('termsmustaccept', 'local_sellcourses');
            }
        }
        foreach (array_values($c['lines']) as $i => $line) {
            for ($j = 0; $j < $line->quantity; $j++) {
                $fn = trim($data["att_{$i}_{$j}_firstname"] ?? '');
                $ln = trim($data["att_{$i}_{$j}_lastname"] ?? '');
                $em = trim($data["att_{$i}_{$j}_email"] ?? '');
                if ($fn === '' && $ln === '' && $em === '') {
                    continue;
                }
                if ($fn === '' || $ln === '' || !validate_email($em)) {
                    $errors["g_att_{$i}_{$j}"] = get_string('error_attendee', 'local_sellcourses');
                }
            }
        }
        return $errors;
    }

    /**
     * Documents that apply to this booker: company documents for company bookings,
     * student documents when booking for yourself, and documents for everyone.
     *
     * @param string $bookingfor
     * @param bool $requiredonly
     * @return array
     */
    public function required_terms(string $bookingfor, bool $requiredonly = true): array {
        $out = [];
        if ($bookingfor === 'customer' && $requiredonly) {
            // Staff booking on a customer's behalf: acceptance is collected from the customer separately.
            return $out;
        }
        foreach ($this->_customdata['terms'] ?? [] as $t) {
            if ($requiredonly && !$t->required) {
                continue;
            }
            if ($t->audience === 'all' || ($t->audience === 'company') === ($bookingfor !== 'myself')) {
                $out[$t->id] = $t;
            }
        }
        return $out;
    }
}
