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
 * A customer's quote: review, accept to book, or decline.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\local\order_manager;
use local_sellcourses\local\quotes;
use local_sellcourses\local\terms_manager;
use local_sellcourses\local\ui;

$token = required_param('token', PARAM_ALPHANUM);
$action = optional_param('action', '', PARAM_ALPHA);
require_login(null, false);
$context = context_system::instance();
$quote = $DB->get_record('local_sellcourses_quote', ['token' => $token], '*', MUST_EXIST);
$customer = $DB->get_record('local_sellcourses_customer', ['id' => $quote->customerid], '*', MUST_EXIST);
$product = $DB->get_record('local_sellcourses_product', ['id' => $quote->productid], '*', MUST_EXIST);
$isstaff = has_capability('local/sellcourses:manageorders', $context);
$linked = array_key_exists((int)$customer->id, order_manager::user_companies((int)$USER->id));
if (!$isstaff && !$linked && (int)$quote->userid !== (int)$USER->id) {
    throw new moodle_exception('error_notyourquote', 'local_sellcourses');
}
$url = new moodle_url('/local/sellcourses/quote.php', ['token' => $token]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('quoteref', 'local_sellcourses', $quote->reference));
$PAGE->set_heading(format_string($SITE->fullname));
$terms = array_values(terms_manager::active('company'));

$canaccept = quotes::can_accept($quote) && ($linked || (int)$quote->userid === (int)$USER->id);
$errors = [];
if ($action === 'accept' && confirm_sesskey() && $canaccept) {
    $po = trim(optional_param('ponumber', '', PARAM_TEXT));
    if ($customer->porequired && $po === '') {
        $errors[] = get_string('error_porequired', 'local_sellcourses');
    } else if ($po !== '' && !empty($customer->poformat) && !order_manager::po_matches($customer->poformat, $po)) {
        $errors[] = get_string('error_poformat', 'local_sellcourses', s($customer->poformat));
    }
    $accepted = [];
    foreach ($terms as $t) {
        if (optional_param('terms_' . $t->id, 0, PARAM_BOOL)) {
            $accepted[] = $t;
        } else if (!empty($t->required)) {
            $errors[] = get_string('termsmustaccept', 'local_sellcourses');
            break;
        }
    }
    if (!$errors) {
        $order = quotes::accept((int)$quote->id, $USER, $po, $accepted);
        redirect(new moodle_url('/local/sellcourses/order.php', ['id' => $order->id]), get_string(
            'quoteaccepted',
            'local_sellcourses'
        ), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}
if ($action === 'decline' && confirm_sesskey() && $canaccept) {
    quotes::close((int)$quote->id, 'declined');
    redirect($url, get_string('quotedeclined', 'local_sellcourses'), null, \core\output\notification::NOTIFY_INFO);
}

$fmt = get_string('strftimedate', 'langconfig');
$lines = [];
foreach (quotes::lines((int)$quote->id) as $l) {
    $lines[] = ['description' => s($l->description), 'quantity' => format_float((float)$l->quantity, -1),
        'unit' => ui::money((float)$l->unitprice), 'total' => ui::money((float)$l->linetotal)];
}
$venue = '';
if ($quote->sessionid && ($s = $DB->get_record('local_sellcourses_session', ['id' => $quote->sessionid])) && $s->venueid) {
    $venue = format_string((string)$DB->get_field('local_sellcourses_venue', 'name', ['id' => $s->venueid]));
}
$termsctx = [];
foreach ($terms as $t) {
    $termsctx[] = ['id' => $t->id, 'title' => format_string($t->title), 'required' => !empty($t->required),
        'url' => (new moodle_url(
            '/local/sellcourses/terms.php',
            ['id' => $t->id]
        ))->out(false)];
}
$status = $quote->status;
if ($status === 'sent' && $quote->validuntil < time()) {
    $status = 'expired';
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/quote', [
    'reference' => $quote->reference,
    'status' => ui::badge($status),
    'product' => format_string($product->name),
    'customer' => format_string($customer->name),
    'participants' => (int)$quote->participants,
    'days' => (int)$quote->days,
    'location' => s((string)$quote->location),
    'venue' => $venue,
    'date' => $quote->proposeddate ? userdate($quote->proposeddate, get_string('strftimedaydatetime', 'langconfig')) : '',
    'preferreddates' => s((string)$quote->preferreddates),
    'validuntil' => $quote->validuntil ? userdate($quote->validuntil, $fmt) : '',
    'lines' => $lines,
    'haslines' => !empty($lines),
    'totals' => ['subtotal' => ui::money((float)$quote->subtotal), 'gst' => ui::money((float)$quote->gst),
        'total' => ui::money((float)$quote->total), 'gstinclusive' => (bool)get_config('local_sellcourses', 'gstinclusive')],
    'pending' => in_array($quote->status, ['requested', 'draft']),
    'canaccept' => $canaccept,
    'candecline' => $quote->status === 'sent' && $canaccept,
    'porequired' => (bool)$customer->porequired,
    'poformat' => s((string)$customer->poformat),
    'terms' => $termsctx,
    'errors' => $errors,
    'orderurl' => $quote->orderid ? (new moodle_url('/local/sellcourses/order.php', ['id' => $quote->orderid]))->out(false) : '',
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'nav' => ui::public_nav(''),
]);
echo $OUTPUT->footer();
