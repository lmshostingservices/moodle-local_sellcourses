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
 * A product and its sessions.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Public shop page; access is checked below (guest catalogue setting).
require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

use local_sellcourses\local\capacity;
use local_sellcourses\local\cart;
use local_sellcourses\local\pricing;
use local_sellcourses\local\ui;
use local_sellcourses\local\waitlist;

$id = required_param('id', PARAM_INT);
$highlight = optional_param('session', 0, PARAM_INT);
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/sellcourses/product.php', ['id' => $id]));
$PAGE->set_pagelayout('standard');
if (!get_config('local_sellcourses', 'guestcatalogue')) {
    require_login();
}
$product = $DB->get_record('local_sellcourses_product', ['id' => $id], '*', MUST_EXIST);
if (!$product->visible && !has_capability('local/sellcourses:manageproducts', $context)) {
    throw new moodle_exception('error_notavailable', 'local_sellcourses');
}

$action = optional_param('action', '', PARAM_ALPHA);
if ($action === 'add' && confirm_sesskey()) {
    $offerid = required_param('offerid', PARAM_INT);
    $qty = max(1, required_param('qty', PARAM_INT));
    $offer = $DB->get_record('local_sellcourses_offer', ['id' => $offerid, 'productid' => $id], '*', MUST_EXIST);
    $session = $DB->get_record('local_sellcourses_session', ['id' => $offer->sessionid], '*', MUST_EXIST);
    $incart = 0;
    foreach (cart::lines() as $line) {
        if ((int)$line->session->id === (int)$session->id) {
            $incart += $line->quantity;
        }
    }
    $left = capacity::available($session) - $incart;
    if (capacity::state($session) === 'closed' || $left < $qty) {
        redirect(
            $PAGE->url,
            get_string(
                'error_notenoughseats',
                'local_sellcourses',
                (object)['available' => max(0, $left), 'name' => format_string($session->name)]
            ),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }
    cart::add($offer->id, $qty);
    redirect(
        new moodle_url('/local/sellcourses/cart.php'),
        get_string('addedtocart', 'local_sellcourses'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$PAGE->set_title(format_string($product->name));
$PAGE->set_heading(format_string($SITE->fullname));
$PAGE->navbar->add(ui::catalogue_title(), new moodle_url('/local/sellcourses/index.php'));
$PAGE->navbar->add(format_string($product->name));

$sql = "SELECT o.id AS offerid, o.price AS offerprice, s.*
          FROM {local_sellcourses_offer} o
          JOIN {local_sellcourses_session} s ON s.id = o.sessionid
         WHERE o.productid = :pid AND s.status = 'scheduled' AND s.private = 0 AND s.timestart > :now
      ORDER BY s.timestart";
$rows = $DB->get_records_sql($sql, ['pid' => $id, 'now' => time()]);
$venues = $DB->get_records_menu('local_sellcourses_venue', null, '', 'id, name');
$customer = cart::default_customer();
$waiting = [];
if (isloggedin() && !isguestuser()) {
    foreach (
        $DB->get_records_select(
            'local_sellcourses_waitlist',
            "userid = :u AND productid = :p AND status IN ('waiting', 'offered')",
            ['u' => $USER->id, 'p' => $id]
        ) as $w
    ) {
        $waiting[(int)$w->sessionid] = $w;
    }
}
$sessions = [];
$anydeal = false;
foreach ($rows as $row) {
    $available = capacity::available($row, isloggedin() ? (int)$USER->id : null);
    $state = capacity::state($row, $available);
    $taken = (int)$row->capacity - max(0, $available);
    $offer = (object)['price' => $row->offerprice];
    $price = pricing::price_for($offer, $product, $customer, $row);
    $discounted = $price->price < $price->listprice - 0.004;
    $anydeal = $anydeal || $price->reason === 'lastminute';
    $entry = $waiting[(int)$row->id] ?? null;
    $sessions[] = [
        'dates' => ui::session_dates($row),
        'venue' => !empty($venues[$row->venueid]) ? format_string($venues[$row->venueid]) : '',
        'available' => max(0, $available),
        'capacity' => (int)$row->capacity,
        'pct' => $row->capacity ? min(100, round($taken / $row->capacity * 100)) : 100,
        'meterclass' => $state === 'full' ? 'full' : ($state === 'fewleft' ? 'few' : 'open'),
        'state' => ui::badge($state),
        'canbuy' => in_array($state, ['open', 'fewleft']),
        'canwait' => $state === 'full' && !$entry,
        'onwaitlist' => $entry && $entry->status === 'waiting',
        'offered' => $entry && $entry->status === 'offered',
        'waitlisturl' => (new moodle_url('/local/sellcourses/waitlist.php'))->out(false),
        'waitid' => $entry ? (int)$entry->id : 0,
        'sessionid' => (int)$row->id,
        'productid' => (int)$product->id,
        'price' => ui::money($price->price),
        'listprice' => $discounted ? ui::money($price->listprice) : '',
        'pricereason' => $discounted && $price->reason ? ui::badge($price->reason === 'lastminute' ? 'lastminute' : 'group') : null,
        'highlight' => (int)$row->id === $highlight,
        'offerid' => $row->offerid,
        'actionurl' => $PAGE->url->out(false),
        'sesskey' => sesskey(),
    ];
}

// Prerequisite: tell learners up front when they still need the online part.
$prereq = null;
if ($product->prereqcourseid && ($prcourse = $DB->get_record('course', ['id' => $product->prereqcourseid]))) {
    $done = false;
    if (isloggedin() && !isguestuser()) {
        $done = (new completion_info($prcourse))->is_course_complete($USER->id);
    }
    $prereq = [
        'name' => format_string($prcourse->fullname),
        'url' => (new moodle_url('/course/view.php', ['id' => $prcourse->id]))->out(false),
        'done' => $done,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/product', [
    'name' => format_string($product->name),
    'code' => s($product->code),
    'summary' => format_text($product->summary, $product->summaryformat, ['context' => $context]),
    'price' => ui::money((float)$product->price),
    'delivery' => get_string('delivery_' . $product->delivery, 'local_sellcourses'),
    'duration' => format_string($product->duration),
    'backurl' => (new moodle_url('/local/sellcourses/index.php'))->out(false),
    'nav' => ui::public_nav('catalogue'),
    'sessions' => $sessions,
    'hassessions' => !empty($sessions),
    'prereq' => $prereq,
    'anydeal' => $anydeal,
    'privateurl' => $product->privateenabled ? (new moodle_url(
        '/local/sellcourses/requestquote.php',
        ['productid' => $product->id]
    ))->out(false) : '',
]);
echo $OUTPUT->footer();
