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
 * Admin dashboard.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\capacity;
use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage');
$context = context_system::instance();
require_capability('local/sellcourses:viewreports', $context);
$PAGE->set_title(get_string('dashboard_title', 'local_sellcourses'));

$now = time();
$in30 = $now + 30 * DAYSECS;
$monthstart = make_timestamp((int)date('Y'), (int)date('n'), 1);

$sessions = $DB->get_records_select(
    'local_sellcourses_session',
    "status = 'scheduled' AND timestart > :now AND timestart < :until",
    ['now' => $now, 'until' => $in30],
    'timestart'
);
$capacitytotal = 0;
$takentotal = 0;
foreach ($sessions as $s) {
    $capacitytotal += (int)$s->capacity;
    $takentotal += capacity::taken((int)$s->id);
}
$revenue = (float)$DB->get_field_sql("SELECT COALESCE(SUM(total), 0) FROM {local_sellcourses_order}
                                       WHERE status IN ('confirmed', 'paid') AND timecreated >= :m", ['m' => $monthstart]);
$unpaid = $DB->get_record_sql("SELECT COUNT(1) AS n, COALESCE(SUM(total), 0) AS amount FROM {local_sellcourses_invoice}
                                WHERE status = 'issued'");
$overdue = $DB->count_records_select('local_sellcourses_invoice', "status = 'issued' AND timedue < :now", ['now' => $now]);
$unnamed = $DB->count_records_sql("SELECT COUNT(1) FROM {local_sellcourses_seat} s
                                     JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
                                    WHERE s.status = 'booked' AND s.userid IS NULL AND ss.timestart > :now", ['now' => $now]);
$awaiting = $DB->count_records_select('local_sellcourses_order', "status = 'held' AND holdexpiry > :now", ['now' => $now]);
$belowmin = 0;
foreach ($sessions as $s) {
    if ($s->minseats && $s->timestart < $now + 7 * DAYSECS && capacity::taken((int)$s->id) < $s->minseats) {
        $belowmin++;
    }
}

$stats = [
    ['label' => get_string('stat_seats', 'local_sellcourses'), 'value' => $takentotal,
        'note' => get_string('stat_seats_note', 'local_sellcourses', count($sessions))],
    ['label' => get_string('stat_utilisation', 'local_sellcourses'),
        'value' => $capacitytotal ? round($takentotal / $capacitytotal * 100) . '%' : '–',
        'note' => get_string('stat_utilisation_note', 'local_sellcourses', $capacitytotal)],
    ['label' => get_string('stat_revenue', 'local_sellcourses'), 'value' => ui::money($revenue),
        'note' => userdate($now, '%B %Y')],
    ['label' => get_string('stat_unpaid', 'local_sellcourses'), 'value' => ui::money((float)$unpaid->amount),
        'note' => get_string('stat_unpaid_note', 'local_sellcourses', (int)$unpaid->n)],
];

$palette = ['#0f6cbf', '#7b5cd6', '#00838f', '#d4651c', '#c2477b', '#357a32', '#5d6bb1', '#a07a00'];
$products = $DB->get_records_menu('local_sellcourses_product', null, '', 'id, name');
$productcolour = [];
$i = 0;
foreach (array_keys($products) as $pid) {
    $productcolour[$pid] = $palette[$i++ % count($palette)];
}
$venues = $DB->get_records_menu('local_sellcourses_venue', null, '', 'id, name');
$rows = [];
foreach (array_slice($sessions, 0, 12) as $s) {
    $byproduct = capacity::taken_by_product((int)$s->id);
    $taken = array_sum($byproduct);
    $segments = [];
    foreach ($byproduct as $pid => $count) {
        $segments[] = ['pct' => $s->capacity ? round($count / $s->capacity * 100, 1) : 0,
            'colour' => $productcolour[$pid] ?? '#6a737b',
            'label' => format_string($products[$pid] ?? ''), 'count' => (int)$count];
    }
    $rows[] = [
        'name' => format_string($s->name),
        'url' => (new moodle_url('/local/sellcourses/admin/sessions.php', ['id' => $s->id]))->out(false),
        'dates' => ui::session_dates($s),
        'venue' => !empty($venues[$s->venueid]) ? format_string($venues[$s->venueid]) : '',
        'taken' => $taken,
        'capacity' => (int)$s->capacity,
        'left' => max(0, $s->capacity - $taken),
        'segments' => $segments,
        'state' => ui::badge(capacity::state($s)),
    ];
}

$orders = new moodle_url('/local/sellcourses/admin/orders.php');
$requested = $DB->count_records('local_sellcourses_quote', ['status' => 'requested']);
$waitingseats = (int)$DB->get_field_sql("SELECT COUNT(1) FROM {local_sellcourses_waitlist} w
    JOIN {local_sellcourses_session} ss ON ss.id = w.sessionid
   WHERE w.status IN ('waiting', 'offered') AND ss.timestart > :now", ['now' => $now]);
$toinvoice = count(\local_sellcourses\local\invoicing::uninvoiced());
$xeroerrors = $DB->count_records_select(
    'local_sellcourses_xerolog',
    "status = 'error' AND timecreated > :t",
    ['t' => $now - DAYSECS]
);
$attention = [
    ['label' => get_string('att_quotes', 'local_sellcourses'), 'count' => $requested, 'icon' => 'fa-file-signature',
        'variant' => $requested ? 'warning' : 'secondary',
        'url' => (new moodle_url('/local/sellcourses/admin/quotes.php', ['filter' => 'requested']))->out(false)],
    ['label' => get_string('att_waitlist', 'local_sellcourses'), 'count' => $waitingseats, 'icon' => 'fa-user-clock',
        'variant' => $waitingseats ? 'info' : 'secondary',
        'url' => (new moodle_url('/local/sellcourses/admin/sessions.php'))->out(false)],
    ['label' => get_string('att_toinvoice', 'local_sellcourses'), 'count' => $toinvoice, 'icon' => 'fa-file-invoice',
        'variant' => $toinvoice ? 'info' : 'secondary',
        'url' => (new moodle_url('/local/sellcourses/admin/invoices.php', ['view' => 'toinvoice']))->out(false)],
    ['label' => get_string('att_overdue', 'local_sellcourses'), 'count' => $overdue, 'icon' => 'fa-file-invoice-dollar',
        'variant' => $overdue ? 'danger' : 'secondary', 'url' => (new moodle_url($orders, ['filter' => 'overdue']))->out(false)],
    ['label' => get_string('att_unpaid', 'local_sellcourses'), 'count' => (int)$unpaid->n, 'icon' => 'fa-receipt',
        'variant' => $unpaid->n ? 'warning' : 'secondary', 'url' => (new moodle_url($orders, ['filter' => 'unpaid']))->out(false)],
    ['label' => get_string('att_unnamed', 'local_sellcourses'), 'count' => $unnamed, 'icon' => 'fa-user-plus',
        'variant' => $unnamed ? 'warning' : 'secondary', 'url' => (new moodle_url($orders, ['filter' => 'unnamed']))->out(false)],
    ['label' => get_string('att_awaiting', 'local_sellcourses'), 'count' => $awaiting, 'icon' => 'fa-hourglass-half',
        'variant' => $awaiting ? 'info' : 'secondary', 'url' => (new moodle_url($orders, ['filter' => 'held']))->out(false)],
    ['label' => get_string('att_belowmin', 'local_sellcourses'), 'count' => $belowmin, 'icon' => 'fa-users-slash',
        'variant' => $belowmin ? 'danger' : 'secondary',
        'url' => (new moodle_url('/local/sellcourses/admin/sessions.php'))->out(false)],
];
if (get_config('local_sellcourses', 'xeroenabled')) {
    $attention[] = ['label' => get_string('att_xero', 'local_sellcourses'), 'count' => $xeroerrors, 'icon' => 'fa-rotate',
        'variant' => $xeroerrors ? 'danger' : 'secondary',
        'url' => (new moodle_url('/local/sellcourses/admin/xero.php'))->out(false)];
}

$setupwarning = '';
if (!get_config('local_sellcourses', 'paymentaccount')) {
    $setupwarning = get_string(
        'setup_nopayment',
        'local_sellcourses',
        (new moodle_url('/admin/settings.php', ['section' => 'local_sellcourses']))->out(false)
    );
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/dashboard', [
    'nav' => ui::admin_nav('dashboard'),
    'stats' => $stats,
    'sessions' => $rows,
    'hassessions' => !empty($rows),
    'attention' => $attention,
    'setupwarning' => $setupwarning,
    'newsessionurl' => (new moodle_url('/local/sellcourses/admin/session_edit.php'))->out(false),
    'bookurl' => (new moodle_url('/local/sellcourses/index.php'))->out(false),
]);
echo $OUTPUT->footer();
