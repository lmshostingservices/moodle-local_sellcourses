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
 * Sessions list and a session's attendee list.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\capacity;
use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/sessions.php'));
$context = context_system::instance();
require_capability('local/sellcourses:viewreports', $context);
$id = optional_param('id', 0, PARAM_INT);
$show = optional_param('show', 'upcoming', PARAM_ALPHA);
$badge = fn($status) => $OUTPUT->render_from_template('local_sellcourses/badge', ui::badge($status));
$venues = $DB->get_records_menu('local_sellcourses_venue', null, '', 'id, name');

if ($id) {
    // Attendee list for one session.
    $session = $DB->get_record('local_sellcourses_session', ['id' => $id], '*', MUST_EXIST);
    $seatid = optional_param('attended', 0, PARAM_INT);
    if ($seatid && confirm_sesskey() && has_capability('local/sellcourses:manageorders', $context)) {
        $seat = $DB->get_record('local_sellcourses_seat', ['id' => $seatid, 'sessionid' => $id], '*', MUST_EXIST);
        $DB->set_field(
            'local_sellcourses_seat',
            'status',
            $seat->status === 'attended' ? 'booked' : 'attended',
            ['id' => $seatid]
        );
        redirect(new moodle_url($PAGE->url, ['id' => $id]));
    }
    $sql = "SELECT s.id, s.status, s.userid, p.name AS product, o.reference, o.id AS orderid, c.name AS customer,
                   u.firstname, u.lastname, u.email, u.firstnamephonetic, u.lastnamephonetic, u.middlename, u.alternatename
              FROM {local_sellcourses_seat} s
              JOIN {local_sellcourses_product} p ON p.id = s.productid
              JOIN {local_sellcourses_order} o ON o.id = s.orderid
              JOIN {local_sellcourses_customer} c ON c.id = o.customerid
         LEFT JOIN {user} u ON u.id = s.userid
             WHERE s.sessionid = :id AND s.status IN ('booked', 'attended', 'held')
          ORDER BY p.name, u.lastname";
    $rows = [];
    foreach ($DB->get_records_sql($sql, ['id' => $id]) as $s) {
        $status = $s->status === 'booked' && !$s->userid ? 'unnamed' : $s->status;
        $action = '';
        if (
            in_array($s->status, ['booked', 'attended']) && $s->userid && has_capability(
                'local/sellcourses:manageorders',
                $context
            )
        ) {
            $url = new moodle_url($PAGE->url, ['id' => $id, 'attended' => $s->id, 'sesskey' => sesskey()]);
            $action = html_writer::link($url, get_string(
                $s->status === 'attended' ? 'markbooked' : 'markattended',
                'local_sellcourses'
            ), ['class' => 'mds-btn btn btn-outline-secondary mds-btn--size-sm']);
        }
        $rows[] = ['cells' => [
            ['html' => $s->userid ? html_writer::tag('strong', fullname($s)) . html_writer::span(s($s->email), 'lx-sub')
                : html_writer::span(get_string('notnamedyet', 'local_sellcourses'), 'text-muted')],
            ['html' => format_string($s->product)],
            ['html' => html_writer::link(new moodle_url('/local/sellcourses/order.php', ['id' => $s->orderid]), s($s->reference)) .
                html_writer::span(format_string($s->customer), 'lx-sub')],
            ['html' => $badge($status)],
            ['html' => $action, 'num' => true],
        ]];
    }
    $taken = capacity::taken($id);
    echo $OUTPUT->header();
    $eyebrow = ui::session_dates($session);
    if (!empty($venues[$session->venueid])) {
        $eyebrow .= ' · ' . format_string($venues[$session->venueid]);
    }
    echo $OUTPUT->render_from_template('local_sellcourses/list', [
        'nav' => ui::admin_nav('sessions'),
        'eyebrow' => $eyebrow,
        'title' => format_string($session->name),
        'lead' => get_string('seatstaken', 'local_sellcourses', (object)['taken' => $taken, 'capacity' => $session->capacity]),
        'addurl' => (new moodle_url('/local/sellcourses/admin/session_edit.php', ['id' => $id]))->out(false),
        'addlabel' => get_string('editsession', 'local_sellcourses'),
        'addicon' => 'fa-pen',
        'columns' => [['label' => get_string('attendee', 'local_sellcourses')], ['label' => get_string(
            'product',
            'local_sellcourses'
        )],
            ['label' => get_string('order', 'local_sellcourses')], ['label' => get_string('status')], ['label' => '',
                'num' => true]],
        'rows' => $rows, 'hasrows' => !empty($rows),
        'emptytitle' => get_string('empty_attendees', 'local_sellcourses'), 'emptyicon' => 'fa-users',
    ]);
    echo $OUTPUT->footer();
    die();
}

$now = time();
$where = $show === 'past' ? 'timestart < :now' : 'timestart >= :now';
$order = $show === 'past' ? 'timestart DESC' : 'timestart ASC';
$sessions = $DB->get_records_select('local_sellcourses_session', $where, ['now' => $now], $order, '*', 0, 200);
$rows = [];
foreach ($sessions as $s) {
    $products = $DB->get_fieldset_sql("SELECT p.name FROM {local_sellcourses_offer} o
                                         JOIN {local_sellcourses_product} p ON p.id = o.productid
                                        WHERE o.sessionid = :id ORDER BY p.name", ['id' => $s->id]);
    $taken = capacity::taken((int)$s->id);
    $pct = $s->capacity ? min(100, round($taken / $s->capacity * 100)) : 0;
    $state = capacity::state($s);
    $waiting = (int)$DB->get_field_sql("SELECT COALESCE(SUM(quantity), 0) FROM {local_sellcourses_waitlist}
        WHERE sessionid = :s AND status IN ('waiting', 'offered')", ['s' => $s->id]);
    $meter = html_writer::div(
        html_writer::span('', '', ['style' => "width: {$pct}%"]),
        'lx-meter lx-meter--' . ($state === 'full' ? 'full' : ($state === 'fewleft' ? 'few' : 'open'))
    ) .
        html_writer::div(
            get_string('seatstaken', 'local_sellcourses', (object)['taken' => $taken, 'capacity' => $s->capacity]) .
            ($s->minseats && $taken < $s->minseats ? ' · ' . get_string('belowmin', 'local_sellcourses', $s->minseats) : ''),
            'lx-meter-label'
        ) . ($waiting ? html_writer::div(html_writer::link(new moodle_url(
            '/local/sellcourses/admin/waitlist.php',
            ['sessionid' => $s->id]
        ), get_string('nwaiting', 'local_sellcourses', $waiting)), 'lx-meter-label') : '');
    $actions = html_writer::link(
        new moodle_url($PAGE->url, ['id' => $s->id]),
        get_string('attendees', 'local_sellcourses'),
        ['class' => 'mds-btn btn btn-outline-secondary mds-btn--size-sm me-1']
    );
    if (has_capability('local/sellcourses:manageproducts', $context)) {
        $actions .= html_writer::link(
            new moodle_url('/local/sellcourses/admin/session_edit.php', ['id' => $s->id]),
            get_string('edit'),
            ['class' => 'mds-btn btn btn-ghost mds-btn--size-sm']
        );
    }
    $rows[] = ['cells' => [
        ['html' => html_writer::tag('strong', format_string($s->name)) . html_writer::span(ui::session_dates($s) .
            (!empty($venues[$s->venueid]) ? ' · ' . format_string($venues[$s->venueid]) : '') .
            ($s->private ? ' · ' . get_string('private', 'local_sellcourses') : ''), 'lx-sub')],
        ['html' => s(implode(', ', array_map('format_string', $products)))],
        ['html' => $meter],
        ['html' => $badge(in_array($s->status, ['cancelled', 'reserved']) ? $s->status : $state) .
            (\local_sellcourses\local\pricing::lastminute_active($s) ? ' ' . $badge('lastminute') : '')],
        ['html' => $actions, 'num' => true],
    ]];
}
$toggle = html_writer::link(
    new moodle_url($PAGE->url, ['show' => 'upcoming']),
    get_string('upcoming', 'local_sellcourses'),
    $show !== 'past' ? ['aria-current' => 'page'] : []
) .
    html_writer::link(
        new moodle_url($PAGE->url, ['show' => 'past']),
        get_string('past', 'local_sellcourses'),
        $show === 'past' ? ['aria-current' => 'page'] : []
    );

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('sessions'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_sessions', 'local_sellcourses'),
    'lead' => get_string('sessions_lead', 'local_sellcourses'),
    'addurl' => has_capability('local/sellcourses:manageproducts', $context)
        ? (new moodle_url('/local/sellcourses/admin/session_edit.php'))->out(false) : '',
    'addlabel' => get_string('addsession', 'local_sellcourses'),
    'filters' => html_writer::div($toggle, 'lx-nav mb-0'),
    'columns' => [['label' => get_string('session', 'local_sellcourses')], ['label' => get_string('products', 'local_sellcourses')],
        ['label' => get_string('sharedcapacity', 'local_sellcourses')], ['label' => get_string('status')], ['label' => '',
            'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_sessions_admin', 'local_sellcourses'), 'emptyicon' => 'fa-calendar-plus',
]);
echo $OUTPUT->footer();
