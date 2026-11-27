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
 * Company portal: a company's bookings, invoices, people and quotes in one place.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\local\invoicing;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
$tab = optional_param('tab', 'bookings', PARAM_ALPHA);
require_login();
$context = context_system::instance();
$companies = order_manager::user_companies((int)$USER->id);
$isstaff = has_capability('local/sellcourses:manageorders', $context);
if (!$id && $companies) {
    $id = (int)array_key_first($companies);
}
$customer = $id ? $DB->get_record('local_sellcourses_customer', ['id' => $id]) : null;
if (!$customer || (!$isstaff && !isset($companies[$customer->id]))) {
    throw new moodle_exception('error_notyourcompany', 'local_sellcourses');
}
if (!in_array($tab, ['bookings', 'invoices', 'people', 'quotes'])) {
    $tab = 'bookings';
}
$url = new moodle_url('/local/sellcourses/company.php', ['id' => $customer->id, 'tab' => $tab]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(format_string($customer->name));
$PAGE->set_heading(format_string($SITE->fullname));

$datefmt = get_string('strftimedate', 'langconfig');
$now = time();

/**
 * Render a simple table card.
 *
 * @param array $head column labels; a label starting with # is right-aligned
 * @param array $rows rows of HTML cells
 * @param string $empty message when there are no rows
 * @return string
 */
function local_sellcourses_portal_table(array $head, array $rows, string $empty): string {
    if (!$rows) {
        return html_writer::div(html_writer::tag('p', $empty, ['class' => 'mb-0 text-muted']), 'lx-card');
    }
    $th = '';
    $num = [];
    foreach ($head as $i => $h) {
        $num[$i] = str_starts_with($h, '#');
        $th .= html_writer::tag('th', ltrim($h, '#'), ['scope' => 'col'] + ($num[$i] ? ['class' => 'lx-num'] : []));
    }
    $body = '';
    foreach ($rows as $r) {
        $tds = '';
        foreach (array_values($r) as $i => $cell) {
            $tds .= html_writer::tag('td', $cell, !empty($num[$i]) ? ['class' => 'lx-num'] : []);
        }
        $body .= html_writer::tag('tr', $tds);
    }
    $table = html_writer::tag(
        'table',
        html_writer::tag('thead', html_writer::tag('tr', $th)) . html_writer::tag('tbody', $body),
        ['class' => 'lx-table']
    );
    return html_writer::div(html_writer::div($table, 'lx-table-wrap'), 'lx-card lx-card--flush');
}

// Key numbers for the header.
$upcoming = (int)$DB->count_records_sql(
    "SELECT COUNT(1) FROM {local_sellcourses_seat} s
    JOIN {local_sellcourses_order} o ON o.id = s.orderid
    JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
   WHERE o.customerid = :c AND s.status = 'booked' AND ss.timestart > :now AND o.status IN ('confirmed', 'paid')",
    ['c' => $customer->id, 'now' => $now]
);
$unnamed = (int)$DB->count_records_sql("SELECT COUNT(1) FROM {local_sellcourses_seat} s
    JOIN {local_sellcourses_order} o ON o.id = s.orderid
    JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
   WHERE o.customerid = :c AND s.status = 'booked' AND s.userid IS NULL AND ss.timestart > :now
     AND o.status IN ('confirmed', 'paid')", ['c' => $customer->id, 'now' => $now]);
$owing = (float)$DB->get_field_sql("SELECT COALESCE(SUM(total), 0) FROM {local_sellcourses_invoice}
   WHERE customerid = :c AND status = 'issued'", ['c' => $customer->id]);
$overdue = (float)$DB->get_field_sql("SELECT COALESCE(SUM(total), 0) FROM {local_sellcourses_invoice}
   WHERE customerid = :c AND status = 'issued' AND timedue < :now", ['c' => $customer->id, 'now' => $now]);
$openquotes = $DB->count_records_select(
    'local_sellcourses_quote',
    "customerid = :c AND status IN ('requested', 'draft', 'sent')",
    ['c' => $customer->id]
);

$body = '';
if ($tab === 'bookings') {
    $sql = "SELECT s.id, s.userid, s.orderid, p.name AS productname, ss.timestart, ss.timeend, o.reference,
                   u.firstname, u.lastname, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
              FROM {local_sellcourses_seat} s
              JOIN {local_sellcourses_order} o ON o.id = s.orderid
              JOIN {local_sellcourses_product} p ON p.id = s.productid
              JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
         LEFT JOIN {user} u ON u.id = s.userid
             WHERE o.customerid = :c AND s.status = 'booked' AND ss.timestart > :now AND o.status IN ('confirmed', 'paid')
          ORDER BY ss.timestart, p.name, s.id";
    $rows = [];
    foreach ($DB->get_records_sql($sql, ['c' => $customer->id, 'now' => $now], 0, 500) as $s) {
        $who = $s->userid ? s(fullname($s)) : ui::badge_html('unnamed');
        $act = html_writer::link(
            new moodle_url('/local/sellcourses/nominate.php', ['seatid' => $s->id]),
            $s->userid ?
            get_string('substitute', 'local_sellcourses') : get_string('nameattendee', 'local_sellcourses'),
            ['class' => 'mds-btn btn btn-outline-primary mds-btn--size-sm']
        ) . ' ' .
            html_writer::link(
                new moodle_url('/local/sellcourses/transfer.php', ['seatid' => $s->id]),
                get_string('changedate', 'local_sellcourses'),
                ['class' => 'mds-btn btn btn-ghost mds-btn--size-sm']
            );
        $rows[] = [html_writer::tag('strong', ui::session_dates($s)), format_string($s->productname), $who,
            html_writer::link(new moodle_url('/local/sellcourses/order.php', ['id' => $s->orderid]), s($s->reference)), $act];
    }
    $body = local_sellcourses_portal_table(
        [get_string('col_trainingdate', 'local_sellcourses'), get_string(
            'course',
            'local_sellcourses'
        ), get_string('attendee', 'local_sellcourses'), get_string('reference', 'local_sellcourses'), '#'],
        $rows,
        get_string('portal_nobookings', 'local_sellcourses')
    );
} else if ($tab === 'invoices') {
    $rows = [];
    foreach ($DB->get_records('local_sellcourses_invoice', ['customerid' => $customer->id], 'timeissued DESC', '*', 0, 200) as $i) {
        $rows[] = [
            html_writer::link(new moodle_url('/local/sellcourses/invoice.php', ['id' => $i->id]), html_writer::tag(
                'strong',
                s($i->number)
            )) . ($i->consolidated ? ' ' . ui::badge_html('consolidated') : ''),
            userdate($i->timeissued, $datefmt),
            userdate($i->timedue, $datefmt),
            ui::money((float)$i->total, $i->currency),
            ui::badge_html(invoicing::display_status($i)),
        ];
    }
    foreach ($DB->get_records('local_sellcourses_creditnote', ['customerid' => $customer->id], 'timecreated DESC') as $c) {
        $rows[] = [html_writer::tag('strong', s($c->number)) . ' ' . ui::badge_html('refunded', get_string(
            'creditnote',
            'local_sellcourses'
        )), userdate($c->timecreated, $datefmt), '–', '&minus;' . ui::money((float)$c->total), ''];
    }
    $body = local_sellcourses_portal_table([get_string('col_invoice', 'local_sellcourses'), get_string(
        'col_issued',
        'local_sellcourses'
    ), get_string('col_due', 'local_sellcourses'), '#' . get_string('total', 'local_sellcourses'),
        get_string('status')], $rows, get_string('empty_invoices', 'local_sellcourses'));
} else if ($tab === 'people') {
    $sql = "SELECT s.id, s.userid, s.status, p.name AS productname, ss.timestart, ss.timeend,
                   u.firstname, u.lastname, u.email, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
              FROM {local_sellcourses_seat} s
              JOIN {local_sellcourses_order} o ON o.id = s.orderid
              JOIN {local_sellcourses_product} p ON p.id = s.productid
              JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
              JOIN {user} u ON u.id = s.userid
             WHERE o.customerid = :c AND s.status IN ('booked', 'attended') AND o.status IN ('confirmed', 'paid')
          ORDER BY u.lastname, u.firstname, ss.timestart DESC";
    $people = [];
    foreach ($DB->get_records_sql($sql, ['c' => $customer->id], 0, 2000) as $s) {
        $p = $people[$s->userid] ?? ['name' => s(fullname($s)), 'email' => s($s->email), 'next' => '', 'done' => []];
        if ($s->timestart > $now && $s->status === 'booked') {
            $p['next'] = format_string($s->productname) . html_writer::span(ui::session_dates($s), 'lx-sub');
        } else if ($s->status === 'attended' || $s->timestart <= $now) {
            $p['done'][] = format_string($s->productname) . ' (' . userdate($s->timestart, '%b %Y') . ')';
        }
        $people[$s->userid] = $p;
    }
    $rows = [];
    foreach ($people as $p) {
        $rows[] = [html_writer::tag('strong', $p['name']) . html_writer::span($p['email'], 'lx-sub'), $p['next'] ?: '–',
            $p['done'] ? s(implode(', ', array_slice($p['done'], 0, 4))) : '–'];
    }
    $body = local_sellcourses_portal_table([get_string('col_person', 'local_sellcourses'), get_string(
        'portal_next',
        'local_sellcourses'
    ), get_string('portal_done', 'local_sellcourses')], $rows, get_string(
        'portal_nopeople',
        'local_sellcourses'
    ));
} else {
    $rows = [];
    foreach ($DB->get_records('local_sellcourses_quote', ['customerid' => $customer->id], 'timecreated DESC', '*', 0, 100) as $q) {
        $product = $DB->get_field('local_sellcourses_product', 'name', ['id' => $q->productid]);
        $rows[] = [html_writer::link(
            new moodle_url('/local/sellcourses/quote.php', ['token' => $q->token]),
            html_writer::tag('strong', s($q->reference))
        ), format_string((string)$product), (int)$q->participants,
            in_array($q->status, ['sent', 'accepted']) ? ui::money((float)$q->total) : '–',
            ui::badge_html($q->status === 'draft' ? 'requested' : $q->status)];
    }
    $body = local_sellcourses_portal_table([get_string('col_quote', 'local_sellcourses'), get_string(
        'course',
        'local_sellcourses'
    ), '#' . get_string('participants', 'local_sellcourses'), '#' . get_string('total', 'local_sellcourses'),
        get_string('status')], $rows, get_string('empty_quotes', 'local_sellcourses'));
}

$tabs = [];
foreach (
    ['bookings' => 'portal_bookings', 'invoices' => 'portal_invoices', 'people' => 'portal_people',
        'quotes' => 'portal_quotes'] as $key => $str
) {
    $tabs[] = ['label' => get_string($str, 'local_sellcourses'), 'url' => (new moodle_url($url, ['tab' => $key]))->out(false),
        'selected' => $key === $tab];
}
$switcher = '';
if (count($companies) > 1) {
    $opts = '';
    foreach ($companies as $c) {
        $opts .= html_writer::tag('option', format_string($c->name), ['value' => $c->id] +
            ((int)$c->id === (int)$customer->id ? ['selected' => 'selected'] : []));
    }
    $switcher = html_writer::tag(
        'form',
        html_writer::label(
            get_string('company', 'local_sellcourses'),
            'lx-co',
            true,
            ['class' => 'visually-hidden sr-only']
        ) . html_writer::tag('select', $opts, ['name' => 'id', 'id' => 'lx-co',
        'class' => 'form-select']) . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'tab', 'value' => $tab]) .
        html_writer::tag('button', get_string('go'), ['type' => 'submit', 'class' => 'mds-btn btn btn-secondary mds-btn--size-md']),
        ['method' => 'get', 'action' => $url->out_omit_querystring(), 'class' => 'd-flex gap-2']
    );
}
$kpis = [
    [get_string('portal_upcoming', 'local_sellcourses'), (string)$upcoming, $unnamed ? get_string(
        'portal_unnamed',
        'local_sellcourses',
        $unnamed
    ) : get_string('portal_allnamed', 'local_sellcourses')],
    [get_string('portal_owing', 'local_sellcourses'), ui::money($owing), $overdue > 0 ? get_string(
        'portal_overdue',
        'local_sellcourses',
        ui::money($overdue)
    ) : get_string('portal_nothingoverdue', 'local_sellcourses')],
    [get_string('portal_openquotes', 'local_sellcourses'), (string)$openquotes, get_string(
        'portal_terms',
        'local_sellcourses',
        (int)$customer->paymentterms
    )],
];
$k = '';
foreach ($kpis as [$label, $value, $note]) {
    $k .= html_writer::div(html_writer::div($label, 'lx-stat-label') . html_writer::div($value, 'lx-stat') .
        html_writer::div($note, 'lx-stat-note'), 'lx-card');
}

echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo html_writer::div(html_writer::div(html_writer::div(get_string('nav_company', 'local_sellcourses'), 'lx-eyebrow') .
    html_writer::tag('h2', format_string($customer->name), ['class' => 'lx-title'])) . $switcher, 'lx-hero');
echo $OUTPUT->render_from_template('local_sellcourses/nav', ui::public_nav('company'));
echo html_writer::div($k, 'lx-grid lx-grid--3 mb-4');
echo $OUTPUT->render_from_template('local_sellcourses/nav', ['items' => $tabs, 'sub' => true]);
echo $body;
echo html_writer::end_div();
echo $OUTPUT->footer();
