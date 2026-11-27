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
 * Add or edit a customer.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\customer_form;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/customer_edit.php',
    ['id' => $id]
));
require_capability('local/sellcourses:managecustomers', context_system::instance());
$returnurl = new moodle_url('/local/sellcourses/admin/customers.php');
$form = new customer_form($PAGE->url);
if ($id) {
    $customer = $DB->get_record('local_sellcourses_customer', ['id' => $id], '*', MUST_EXIST);
    $data = (array)$customer;
    $data['admins'] = $DB->get_fieldset_select(
        'local_sellcourses_custuser',
        'userid',
        "customerid = :c AND role IN ('admin', 'accounts')",
        ['c' => $id]
    );
    $form->set_data($data);
} else {
    $form->set_data(['paymentterms' => (int)get_config('local_sellcourses', 'paymentterms') ?: 14, 'type' => 'company']);
}
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $record = (object)[
        'type' => $data->type, 'name' => $data->name, 'abn' => $data->abn ?: null, 'billingemail' => $data->billingemail ?: null,
        'phone' => $data->phone ?: null, 'paymentterms' => max(0, (int)$data->paymentterms),
        'creditapproved' => (int)$data->creditapproved, 'porequired' => (int)$data->porequired,
        'clientportalid' => $data->clientportalid ?: null, 'xeroid' => $data->xeroid ?: null, 'timemodified' => time(),
        'poformat' => trim((string)$data->poformat) ?: null, 'invoicetiming' => $data->invoicetiming ?: 'perbooking',
        'pricegroupid' => (int)$data->pricegroupid,
    ];
    if ($id) {
        $record->id = $id;
        $DB->update_record('local_sellcourses_customer', $record);
    } else {
        $id = order_manager::create_customer($record);
    }
    $wanted = array_map('intval', (array)($data->admins ?? []));
    $DB->delete_records_select('local_sellcourses_custuser', "customerid = :c AND role IN ('admin', 'accounts')", ['c' => $id]);
    foreach ($wanted as $userid) {
        order_manager::link_user($id, $userid, 'admin');
    }
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$PAGE->set_title(get_string($id ? 'editcustomer' : 'addcustomer', 'local_sellcourses'));
echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo $OUTPUT->render_from_template('local_sellcourses/nav', ui::admin_nav('customers'));
echo html_writer::div(
    html_writer::div(get_string('nav_customers', 'local_sellcourses'), 'lx-eyebrow') .
    html_writer::tag('h2', get_string($id ? 'editcustomer' : 'addcustomer', 'local_sellcourses'), ['class' => 'lx-title']),
    'lx-hero'
);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
