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
 * My bookings.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\local\order_manager;
use local_sellcourses\local\ui;

require_login();
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/sellcourses/mybookings.php'));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('mybookings_title', 'local_sellcourses'));
$PAGE->set_heading(format_string($SITE->fullname));

// Orders I booked, plus orders of companies I administer.
$companyids = array_keys(order_manager::user_companies($USER->id));
$params = ['userid' => $USER->id];
$where = 'o.bookerid = :userid';
if ($companyids) {
    [$insql, $inparams] = $DB->get_in_or_equal($companyids, SQL_PARAMS_NAMED);
    $where .= " OR o.customerid $insql";
    $params += $inparams;
}
$sql = "SELECT o.*, c.name AS customername,
               (SELECT COUNT(1) FROM {local_sellcourses_seat} s WHERE s.orderid = o.id) AS seats
          FROM {local_sellcourses_order} o
          JOIN {local_sellcourses_customer} c ON c.id = o.customerid
         WHERE ($where) AND o.status <> 'expired'
      ORDER BY o.timecreated DESC";
$orders = [];
foreach ($DB->get_records_sql($sql, $params, 0, 100) as $o) {
    $orders[] = [
        'reference' => $o->reference,
        'url' => (new moodle_url('/local/sellcourses/order.php', ['id' => $o->id]))->out(false),
        'created' => userdate($o->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        'customer' => format_string($o->customername),
        'seats' => (int)$o->seats,
        'total' => ui::money((float)$o->total, $o->currency),
        'status' => ui::badge(order_manager::display_status($o)),
    ];
}

$sql = "SELECT s.id, p.name, ss.timestart, ss.timeend, v.name AS venue
          FROM {local_sellcourses_seat} s
          JOIN {local_sellcourses_product} p ON p.id = s.productid
          JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
     LEFT JOIN {local_sellcourses_venue} v ON v.id = ss.venueid
         WHERE s.userid = :userid AND s.status = 'booked' AND ss.timestart > :now
      ORDER BY ss.timestart";
$training = [];
foreach ($DB->get_records_sql($sql, ['userid' => $USER->id, 'now' => time()]) as $t) {
    $training[] = ['product' => format_string($t->name), 'dates' => ui::session_dates($t),
        'venue' => $t->venue ? format_string($t->venue) : get_string('novenue', 'local_sellcourses')];
}

// Waitlists and quotes.
$waits = [];
$sql = "SELECT w.*, p.name AS productname, ss.timestart, ss.timeend
          FROM {local_sellcourses_waitlist} w
          JOIN {local_sellcourses_product} p ON p.id = w.productid
          JOIN {local_sellcourses_session} ss ON ss.id = w.sessionid
         WHERE w.userid = :userid AND w.status IN ('waiting', 'offered') AND ss.timestart > :now
      ORDER BY ss.timestart";
foreach ($DB->get_records_sql($sql, ['userid' => $USER->id, 'now' => time()]) as $w) {
    $offered = $w->status === 'offered' && $w->offerexpires > time();
    $waits[] = [
        'product' => format_string($w->productname),
        'dates' => ui::session_dates($w),
        'seats' => (int)$w->quantity,
        'status' => ui::badge($offered ? 'offered' : 'waiting'),
        'claimurl' => $offered ? (new moodle_url('/local/sellcourses/waitlist.php', ['id' => $w->id]))->out(false) : '',
        'until' => $offered ? userdate($w->offerexpires, get_string('strftimedatetimeshort', 'langconfig')) : '',
        'id' => (int)$w->id,
    ];
}
$quotes = [];
$qwhere = 'q.userid = :quser';
$qparams = ['quser' => $USER->id];
if ($companyids) {
    [$insql, $inparams] = $DB->get_in_or_equal($companyids, SQL_PARAMS_NAMED, 'qc');
    $qwhere .= " OR q.customerid $insql";
    $qparams += $inparams;
}
$sql = "SELECT q.*, p.name AS productname
          FROM {local_sellcourses_quote} q
          JOIN {local_sellcourses_product} p ON p.id = q.productid
         WHERE ($qwhere) AND q.status IN ('requested', 'draft', 'sent')
      ORDER BY q.timecreated DESC";
foreach ($DB->get_records_sql($sql, $qparams, 0, 20) as $q) {
    $quotes[] = [
        'reference' => $q->reference,
        'product' => format_string($q->productname),
        'participants' => (int)$q->participants,
        'total' => $q->status === 'sent' ? ui::money((float)$q->total) : '',
        'status' => ui::badge($q->status === 'draft' ? 'requested' : $q->status),
        'url' => (new moodle_url('/local/sellcourses/quote.php', ['token' => $q->token]))->out(false),
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/mybookings', [
    'nav' => ui::public_nav('mybookings'),
    'orders' => $orders, 'hasorders' => !empty($orders),
    'training' => $training, 'hastraining' => !empty($training),
    'waits' => $waits, 'haswaits' => !empty($waits),
    'quotes' => $quotes, 'hasquotes' => !empty($quotes),
    'waitlisturl' => (new moodle_url('/local/sellcourses/waitlist.php'))->out(false),
    'returnurl' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'catalogueurl' => (new moodle_url('/local/sellcourses/index.php'))->out(false),
]);
echo $OUTPUT->footer();
