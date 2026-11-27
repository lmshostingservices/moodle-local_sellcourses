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
 * Move a booked seat to another date.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\local\transfers;
use local_sellcourses\local\ui;

$seatid = required_param('seatid', PARAM_INT);
require_login();
$context = context_system::instance();
$seat = $DB->get_record('local_sellcourses_seat', ['id' => $seatid], '*', MUST_EXIST);
$order = $DB->get_record('local_sellcourses_order', ['id' => $seat->orderid], '*', MUST_EXIST);
if (!transfers::can_transfer($seat, (int)$USER->id) || !in_array($order->status, ['confirmed', 'paid'])) {
    throw new moodle_exception('error_cannottransfer', 'local_sellcourses');
}
$session = $DB->get_record('local_sellcourses_session', ['id' => $seat->sessionid], '*', MUST_EXIST);
$product = $DB->get_record('local_sellcourses_product', ['id' => $seat->productid], '*', MUST_EXIST);
$url = new moodle_url('/local/sellcourses/transfer.php', ['seatid' => $seatid]);
$orderurl = new moodle_url('/local/sellcourses/order.php', ['id' => $order->id]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('changedate', 'local_sellcourses'));
$PAGE->set_heading(format_string($SITE->fullname));
$targets = transfers::targets($seat);

if (optional_param('to', 0, PARAM_INT) && confirm_sesskey()) {
    $to = required_param('to', PARAM_INT);
    if (!isset($targets[$to])) {
        redirect($url, get_string('error_cannottransfer', 'local_sellcourses'), null, \core\output\notification::NOTIFY_ERROR);
    }
    try {
        transfers::move($seatid, $to, (int)$USER->id, optional_param('reason', '', PARAM_TEXT));
    } catch (moodle_exception $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
    redirect(
        $orderurl,
        get_string('transferdone', 'local_sellcourses', ui::session_dates($targets[$to])),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$venues = $DB->get_records_menu('local_sellcourses_venue', null, '', 'id, name');
$attendee = $seat->userid ? fullname(core_user::get_user($seat->userid)) : get_string('transfer_thisseat', 'local_sellcourses');
echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo html_writer::link($orderurl, html_writer::tag('i', '', ['class' => 'fa fa-arrow-left me-1', 'aria-hidden' => 'true']) .
    get_string('backtobooking', 'local_sellcourses', s($order->reference)), ['class' => 'lx-eyebrow d-inline-block mb-2']);
echo html_writer::div(html_writer::div(html_writer::div(format_string($product->name), 'lx-eyebrow') .
    html_writer::tag('h2', get_string('changedate', 'local_sellcourses'), ['class' => 'lx-title']) .
    html_writer::tag('p', get_string('transfer_lead', 'local_sellcourses', (object)['who' => s($attendee),
        'from' => ui::session_dates($session)]), ['class' => 'lx-lead mb-0'])), 'lx-hero');

if (!$targets) {
    echo html_writer::div(html_writer::div(
        html_writer::tag('i', '', ['class' => 'fa fa-calendar-xmark', 'aria-hidden' => 'true']),
        'lx-empty__icon'
    ) . html_writer::tag('h3', get_string('transfer_none', 'local_sellcourses')) .
        html_writer::tag('p', get_string('transfer_none_desc', 'local_sellcourses')), 'lx-card lx-empty');
} else {
    $out = html_writer::start_tag('form', ['method' => 'post', 'action' => $url->out(false)]);
    $out .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    $out .= html_writer::start_tag('fieldset', ['class' => 'lx-choices mb-4']);
    $out .= html_writer::tag('legend', get_string('transfer_pick', 'local_sellcourses'), ['class' => 'lx-section-title']);
    $first = true;
    foreach ($targets as $t) {
        $id = 'lx-to-' . $t->id;
        $state = ui::badge($t->available <= 3 ? 'fewleft' : 'open');
        $out .= html_writer::start_tag('label', ['class' => 'lx-choice', 'for' => $id]);
        $out .= html_writer::empty_tag('input', ['type' => 'radio', 'name' => 'to', 'value' => $t->id, 'id' => $id,
            'class' => 'form-check-input'] + ($first ? ['checked' => 'checked', 'required' => 'required'] : []));
        $out .= html_writer::div(html_writer::tag('strong', ui::session_dates($t)) . html_writer::span(
            ($t->venueid && !empty($venues[$t->venueid]) ? format_string($venues[$t->venueid]) . ' · ' : '') .
            get_string('seatsleft', 'local_sellcourses', (int)$t->available),
            'lx-sub'
        ), 'flex-grow-1');
        $out .= html_writer::span(
            get_string('status_' . ($t->available <= 3 ? 'fewleft' : 'open'), 'local_sellcourses'),
            'lx-badge lx-badge--' . $state['variant']
        );
        $out .= html_writer::end_tag('label');
        $first = false;
    }
    $out .= html_writer::end_tag('fieldset');
    $out .= html_writer::div(html_writer::label(
        get_string('transfer_reason', 'local_sellcourses'),
        'lx-reason',
        true,
        ['class' => 'form-label']
    ) . html_writer::empty_tag('input', ['type' => 'text', 'name' => 'reason', 'id' => 'lx-reason',
        'class' => 'form-control', 'maxlength' => 255]), 'mb-4');
    $out .= html_writer::div(html_writer::link(
        $orderurl,
        get_string('cancel'),
        ['class' => 'mds-btn btn btn-secondary mds-btn--size-md']
    ) .
        html_writer::tag('button', get_string('transfer_confirm', 'local_sellcourses'), ['type' => 'submit',
        'class' => 'mds-btn btn btn-primary mds-btn--size-md']), 'd-flex gap-2 justify-content-end');
    $out .= html_writer::end_tag('form');
    echo html_writer::div($out, 'lx-card');
}
echo html_writer::end_div();
echo $OUTPUT->footer();
