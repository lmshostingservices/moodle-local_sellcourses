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
 * Printable invoice.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\local\brands;
use local_sellcourses\local\invoicing;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\ui;

$id = required_param('id', PARAM_INT);
require_login();
$context = context_system::instance();
$invoice = $DB->get_record('local_sellcourses_invoice', ['id' => $id], '*', MUST_EXIST);
$orders = invoicing::orders($invoice);
$allowed = has_capability('local/sellcourses:manageorders', $context)
    || array_key_exists((int)$invoice->customerid, order_manager::user_companies((int)$USER->id));
foreach ($orders as $o) {
    $allowed = $allowed || order_manager::can_manage($o, (int)$USER->id);
}
if (!$allowed) {
    throw new required_capability_exception($context, 'local/sellcourses:manageorders', 'nopermissions', '');
}
$customer = $DB->get_record('local_sellcourses_customer', ['id' => $invoice->customerid], '*', MUST_EXIST);
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/sellcourses/invoice.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('taxinvoice', 'local_sellcourses') . ' ' . $invoice->number);
$PAGE->set_heading(format_string($SITE->fullname));

$refs = [];
foreach ($orders as $o) {
    $refs[$o->id] = $o->reference;
}
$lines = [];
foreach (invoicing::lines($invoice) as $l) {
    $lines[] = ['description' => $l->description, 'quantity' => format_float((float)$l->quantity, -1),
        'unit' => ui::money((float)$l->unitprice, $invoice->currency), 'total' => ui::money(
            (float)$l->linetotal,
            $invoice->currency
        ),
        'gstfree' => (bool)$l->gstfree, 'ref' => $invoice->consolidated && !empty($l->orderid) ? s($refs[$l->orderid] ?? '') : ''];
}
$credits = [];
foreach ($DB->get_records('local_sellcourses_creditnote', ['invoiceid' => $invoice->id], 'timecreated') as $c) {
    $credits[] = ['number' => s($c->number), 'date' => userdate($c->timecreated, get_string('strftimedate', 'langconfig')),
        'reason' => s((string)$c->reason), 'total' => ui::money((float)$c->total, $invoice->currency)];
}
$status = invoicing::display_status($invoice);
$business = brands::business((int)$invoice->brandid);
$instructions = get_config('local_sellcourses', 'paymentinstructions');
$first = reset($orders);
$pos = array_filter(array_unique(array_map(fn($o) => (string)$o->ponumber, $orders)));
$subtotal = (float)$invoice->subtotal > 0 ? (float)$invoice->subtotal
    : ($first ? (float)$first->subtotal : (float)$invoice->total);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/invoice', [
    'number' => $invoice->number,
    'business' => format_string($business->name),
    'abn' => s($business->abn),
    'address' => s($business->address),
    'businessemail' => s($business->email),
    'website' => s($business->website),
    'logourl' => $business->logourl,
    'accent' => $business->colour,
    'footer' => s($business->footer),
    'customer' => format_string($customer->name),
    'customerabn' => s($customer->abn),
    'billingemail' => s($customer->billingemail),
    'issued' => userdate($invoice->timeissued, get_string('strftimedate', 'langconfig')),
    'due' => userdate($invoice->timedue, get_string('strftimedate', 'langconfig')),
    'ponumber' => s(implode(', ', $pos)),
    'reference' => $invoice->consolidated ? get_string(
        'ordersn',
        'local_sellcourses',
        count($orders)
    ) : ($first ? $first->reference : ''),
    'consolidated' => (bool)$invoice->consolidated,
    'lines' => $lines,
    'credits' => $credits,
    'hascredits' => !empty($credits),
    'status' => ui::badge($status),
    'orderurl' => $first && !$invoice->consolidated ? (new moodle_url(
        '/local/sellcourses/order.php',
        ['id' => $first->id]
    ))->out(false)
        : (new moodle_url('/local/sellcourses/company.php', ['id' => $customer->id, 'tab' => 'invoices']))->out(false),
    'paymentinstructions' => ($instructions && $status !== 'paid') ? format_text($instructions, FORMAT_MOODLE) : '',
    'totals' => ['subtotal' => ui::money($subtotal, $invoice->currency),
        'gst' => ui::money((float)$invoice->gst, $invoice->currency), 'total' => ui::money(
            (float)$invoice->total,
            $invoice->currency
        ),
        'gstinclusive' => (bool)get_config('local_sellcourses', 'gstinclusive')],
]);
echo $OUTPUT->footer();
