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
 * View an order: pay, see seats, name attendees.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\local\invoicing;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\transfers;
use local_sellcourses\local\ui;

$id = required_param('id', PARAM_INT);
$justpaid = optional_param('paid', 0, PARAM_BOOL);
require_login();
$context = context_system::instance();
$order = $DB->get_record('local_sellcourses_order', ['id' => $id], '*', MUST_EXIST);
if (!order_manager::can_manage($order, $USER->id)) {
    throw new required_capability_exception($context, 'local/sellcourses:manageorders', 'nopermissions', '');
}
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/sellcourses/order.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('order', 'local_sellcourses') . ' ' . $order->reference);
$PAGE->set_heading(format_string($SITE->fullname));

// A held order whose hold lapsed is shown as expired straight away.
if ($order->status === 'held' && $order->holdexpiry < time()) {
    order_manager::expire_holds();
    $order = $DB->get_record('local_sellcourses_order', ['id' => $id], '*', MUST_EXIST);
}

$customer = $DB->get_record('local_sellcourses_customer', ['id' => $order->customerid]);
$booker = $DB->get_record('user', ['id' => $order->bookerid]);
$invoice = invoicing::for_order($order);
$venues = $DB->get_records_menu('local_sellcourses_venue', null, '', 'id, name');
$live = in_array($order->status, ['confirmed', 'paid']);

$sql = "SELECT s.*, p.name AS productname, ss.timestart, ss.timeend, ss.venueid, ss.name AS sessionname,
               u.firstname, u.lastname, u.email, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
          FROM {local_sellcourses_seat} s
          JOIN {local_sellcourses_product} p ON p.id = s.productid
          JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
     LEFT JOIN {user} u ON u.id = s.userid
         WHERE s.orderid = :orderid
      ORDER BY ss.timestart, s.id";
$seats = [];
foreach ($DB->get_records_sql($sql, ['orderid' => $order->id]) as $s) {
    $invite = $DB->get_record_select(
        'local_sellcourses_invite',
        "seatid = :s AND status = 'pending'",
        ['s' => $s->id],
        '*',
        IGNORE_MULTIPLE
    );
    $named = !empty($s->userid);
    $status = $s->status;
    if ($status === 'booked' && !$named) {
        $status = $invite ? 'invited' : 'unnamed';
    }
    $canname = $live && $s->status === 'booked' && $s->timestart > time();
    $seats[] = [
        'product' => format_string($s->productname),
        'dates' => ui::session_dates((object)['timestart' => $s->timestart, 'timeend' => $s->timeend]),
        'venue' => !empty($venues[$s->venueid]) ? format_string($venues[$s->venueid]) : '',
        'attendee' => $named ? fullname($s) : '',
        'email' => $named ? s($s->email) : '',
        'invited' => $invite ? s($invite->email) : '',
        'status' => ui::badge($status),
        'transferurl' => $live && $s->timestart > time() && transfers::can_transfer($s, (int)$USER->id)
            ? (new moodle_url('/local/sellcourses/transfer.php', ['seatid' => $s->id]))->out(false) : '',
        'nominateurl' => $canname ? (new moodle_url('/local/sellcourses/nominate.php', ['seatid' => $s->id]))->out(false) : '',
    ];
}

$awaiting = $order->status === 'held';
if ($awaiting) {
    $PAGE->requires->js_call_amd('core_payment/gateways_modal', 'init');
}
$instructions = get_config('local_sellcourses', 'paymentinstructions');
$tpl = [
    'reference' => $order->reference,
    'status' => ui::badge(order_manager::display_status($order)),
    'created' => userdate($order->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
    'booker' => $booker ? fullname($booker) : '',
    'customer' => $customer ? format_string($customer->name) : '',
    'paymentpath' => get_string('path_' . $order->paymentpath, 'local_sellcourses'),
    'ponumber' => s($order->ponumber),
    'quoteref' => $order->quoteid ? s((string)$DB->get_field(
        'local_sellcourses_quote',
        'reference',
        ['id' => $order->quoteid]
    )) : '',
    'promocode' => $order->promoid ? s((string)$DB->get_field('local_sellcourses_promo', 'code', ['id' => $order->promoid])) : '',
    'invoicenumber' => $invoice ? s($invoice->number) : '',
    'invoiceurl' => $invoice ? (new moodle_url('/local/sellcourses/invoice.php', ['id' => $invoice->id]))->out(false) : '',
    'justpaid' => $justpaid && $order->status === 'paid',
    'awaitingpayment' => $awaiting,
    'paybutton' => $awaiting && $order->paymentpath === 'card',
    'holdexpiry' => userdate($order->holdexpiry, get_string('strftimetime', 'langconfig')),
    'expired' => $order->status === 'expired',
    'invoicedue' => ($invoice && $invoice->status === 'issued' && $order->status === 'confirmed')
        ? userdate($invoice->timedue, get_string('strftimedate', 'langconfig')) : '',
    'paymentinstructions' => $instructions ? format_text($instructions, FORMAT_MOODLE) : '',
    'unnamed' => $live ? order_manager::unnamed_count($order->id) : 0,
    'orderid' => $order->id,
    'cost' => $order->total,
    'total' => ui::money((float)$order->total, $order->currency),
    'successurl' => (new moodle_url('/local/sellcourses/order.php', ['id' => $order->id, 'paid' => 1]))->out(false),
    'description' => get_string('paymentdescription', 'local_sellcourses', $order->reference),
    'seats' => $seats,
    'nav' => ui::public_nav(''),
    'totals' => ['subtotal' => ui::money((float)$order->subtotal, $order->currency),
        'gst' => ui::money((float)$order->gst, $order->currency), 'total' => ui::money((float)$order->total, $order->currency),
        'gstinclusive' => (bool)get_config('local_sellcourses', 'gstinclusive'),
        'discount' => (float)$order->discount > 0 ? ui::money((float)$order->discount, $order->currency) : '',
        'discountlabel' => get_string('discountincluded', 'local_sellcourses')],
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/order', $tpl);
echo $OUTPUT->footer();
