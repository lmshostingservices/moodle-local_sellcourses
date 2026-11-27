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
 * Name or substitute the attendee for a seat.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\form\nominate_form;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\ui;

$seatid = required_param('seatid', PARAM_INT);
require_login();
$context = context_system::instance();
$seat = $DB->get_record('local_sellcourses_seat', ['id' => $seatid], '*', MUST_EXIST);
$order = $DB->get_record('local_sellcourses_order', ['id' => $seat->orderid], '*', MUST_EXIST);
if (!order_manager::can_manage($order, $USER->id)) {
    throw new required_capability_exception($context, 'local/sellcourses:manageorders', 'nopermissions', '');
}
if ($seat->status !== 'booked' || !in_array($order->status, ['confirmed', 'paid'])) {
    throw new moodle_exception('error_notavailable', 'local_sellcourses');
}
$session = $DB->get_record('local_sellcourses_session', ['id' => $seat->sessionid], '*', MUST_EXIST);
$product = $DB->get_record('local_sellcourses_product', ['id' => $seat->productid], '*', MUST_EXIST);

$url = new moodle_url('/local/sellcourses/nominate.php', ['seatid' => $seatid]);
$orderurl = new moodle_url('/local/sellcourses/order.php', ['id' => $order->id]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('nameattendee', 'local_sellcourses'));
$PAGE->set_heading(format_string($SITE->fullname));

$form = new nominate_form($url);
$form->set_data(['seatid' => $seatid, 'id' => $order->id]);
if ($form->is_cancelled()) {
    redirect($orderurl);
}
if ($data = $form->get_data()) {
    order_manager::nominate($seatid, $data->firstname, $data->lastname, $data->email, $data->method === 'invite');
    $msg = $data->method === 'invite' ? get_string('invitesent', 'local_sellcourses', s($data->email))
        : get_string('attendeenamed', 'local_sellcourses');
    redirect($orderurl, $msg, null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo html_writer::start_div('lx-hero');
echo html_writer::div(
    html_writer::div($order->reference, 'lx-eyebrow') .
    html_writer::tag('h2', get_string('nameattendee', 'local_sellcourses'), ['class' => 'lx-title']) .
    html_writer::tag('p', s(format_string($product->name) . ' · ' . ui::session_dates($session)), ['class' => 'lx-lead'])
);
echo html_writer::end_div();
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
