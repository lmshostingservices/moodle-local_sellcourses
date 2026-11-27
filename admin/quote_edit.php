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
 * Build, price, hold a date for and send a quote.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\quote_form;
use local_sellcourses\local\quotes;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/quote_edit.php',
    ['id' => $id]
));
require_capability('local/sellcourses:manageorders', context_system::instance());
$returnurl = new moodle_url('/local/sellcourses/admin/quotes.php');
$quote = $id ? $DB->get_record('local_sellcourses_quote', ['id' => $id], '*', MUST_EXIST) : null;

if ($quote && $action !== '' && confirm_sesskey()) {
    if ($action === 'reserve') {
        if (!$quote->proposeddate) {
            redirect($PAGE->url, get_string('error_nodate', 'local_sellcourses'), null, \core\output\notification::NOTIFY_ERROR);
        }
        quotes::reserve($quote->id, (int)$quote->proposeddate, (int)optional_param('venueid', 0, PARAM_INT) ?: null);
        redirect($PAGE->url, get_string('datereserved', 'local_sellcourses'), null, \core\output\notification::NOTIFY_SUCCESS);
    } else if ($action === 'send') {
        if (!$quote->proposeddate || $quote->proposeddate < time()) {
            redirect($PAGE->url, get_string('error_nodate', 'local_sellcourses'), null, \core\output\notification::NOTIFY_ERROR);
        }
        quotes::send($quote->id);
        redirect($PAGE->url, get_string('quotesent', 'local_sellcourses'), null, \core\output\notification::NOTIFY_SUCCESS);
    } else if ($action === 'decline') {
        quotes::close($quote->id, 'declined');
        redirect($PAGE->url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$customers = [];
foreach ($DB->get_records('local_sellcourses_customer', null, 'name') as $c) {
    $customers[$c->id] = format_string($c->name);
}
$products = [];
foreach ($DB->get_records('local_sellcourses_product', null, 'sortorder, name') as $p) {
    $products[$p->id] = format_string($p->name);
}
$venues = $DB->get_records_menu('local_sellcourses_venue', null, 'name', 'id, name');
$lines = $quote ? quotes::lines($quote->id) : [];
$form = new quote_form($PAGE->url, ['customers' => $customers, 'products' => $products, 'venues' => $venues,
    'linecount' => count($lines)]);
if ($quote) {
    $data = (array)$quote;
    if ($quote->sessionid) {
        $data['venueid'] = (int)$DB->get_field('local_sellcourses_session', 'venueid', ['id' => $quote->sessionid]);
    }
    foreach ($lines as $i => $l) {
        $data["ldesc[$i]"] = $l->description;
        $data["lqty[$i]"] = format_float((float)$l->quantity, -1, false);
        $data["lprice[$i]"] = format_float((float)$l->unitprice, 2, false);
        $data["ltype[$i]"] = $l->type;
        $data["lgstfree[$i]"] = (int)$l->gstfree;
    }
    $form->set_data($data);
}
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $now = time();
    $record = (object)[
        'customerid' => (int)$data->customerid,
        'productid' => (int)$data->productid,
        'participants' => (int)$data->participants,
        'days' => (int)$data->days,
        'location' => $data->location,
        'traveldistance' => max(0, (int)$data->traveldistance),
        'preferreddates' => $data->preferreddates,
        'notes' => $data->notes,
        'proposeddate' => (int)($data->proposeddate ?? 0),
    ];
    if (!$quote) {
        $record->userid = (int)$USER->id;
        $contact = $DB->get_field_sql(
            'SELECT MIN(userid) FROM {local_sellcourses_custuser} WHERE customerid = ?',
            [$record->customerid]
        );
        if ($contact) {
            $record->userid = (int)$contact;
        }
        $quote = quotes::request($record);
        $DB->set_field('local_sellcourses_quote', 'status', 'draft', ['id' => $quote->id]);
    } else {
        $record->id = $quote->id;
        $record->timemodified = $now;
        if ($quote->status === 'requested') {
            $record->status = 'draft';
        }
        $DB->update_record('local_sellcourses_quote', $record);
        $quote = $DB->get_record('local_sellcourses_quote', ['id' => $quote->id], '*', MUST_EXIST);
        if (!empty($data->recalculate)) {
            quotes::recalculate($quote);
        } else {
            $newlines = [];
            foreach ((array)($data->ldesc ?? []) as $i => $desc) {
                if (trim((string)$desc) === '') {
                    continue;
                }
                $newlines[] = (object)['type' => $data->ltype[$i] ?? 'custom', 'description' => trim($desc),
                    'quantity' => (float)($data->lqty[$i] ?? 1) ?: 1, 'unitprice' => (float)($data->lprice[$i] ?? 0),
                    'gstfree' => (int)($data->lgstfree[$i] ?? 0)];
            }
            quotes::save_lines($quote, $newlines);
        }
        if ($quote->sessionid && $quote->proposeddate) {
            quotes::reserve($quote->id, (int)$quote->proposeddate, (int)($data->venueid ?? 0) ?: null);
        }
    }
    redirect(
        new moodle_url('/local/sellcourses/admin/quote_edit.php', ['id' => $quote->id]),
        get_string('changessaved'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$title = $quote ? get_string('quoteref', 'local_sellcourses', $quote->reference) : get_string('addquote', 'local_sellcourses');
$PAGE->set_title($title);
$actions = '';
if ($quote) {
    $open = in_array($quote->status, ['requested', 'draft', 'sent']);
    $publicurl = new moodle_url('/local/sellcourses/quote.php', ['token' => $quote->token]);
    $actions .= ui::button($publicurl, get_string('previewquote', 'local_sellcourses'), 'secondary', 'fa-eye');
    if ($open && !$quote->sessionid) {
        $actions .= ' ' . ui::post_button(new moodle_url($PAGE->url, ['action' => 'reserve']), get_string(
            'reservedate',
            'local_sellcourses'
        ), 'secondary', 'fa-calendar-check');
    }
    if ($open) {
        $actions .= ' ' . ui::post_button(new moodle_url($PAGE->url, ['action' => 'decline']), get_string(
            'declinequote',
            'local_sellcourses'
        ), 'outline-danger', '');
        $actions .= ' ' . ui::post_button(new moodle_url($PAGE->url, ['action' => 'send']), get_string($quote->status === 'sent'
            ? 'resendquote' : 'sendquote', 'local_sellcourses'), 'primary', 'fa-paper-plane');
    }
    if ($quote->orderid) {
        $actions .= ' ' . ui::button(
            new moodle_url('/local/sellcourses/order.php', ['id' => $quote->orderid]),
            get_string('vieworder', 'local_sellcourses'),
            'primary',
            'fa-receipt'
        );
    }
}
echo $OUTPUT->header();
echo ui::admin_start('quotes', get_string('nav_quotes', 'local_sellcourses'), $title, '', $actions);
if ($quote) {
    $facts = [
        get_string('status') => ui::badge_html($quote->status),
        get_string('subtotal', 'local_sellcourses') => ui::money((float)$quote->subtotal),
        get_string('gst', 'local_sellcourses') => ui::money((float)$quote->gst),
        get_string('total', 'local_sellcourses') => html_writer::tag('strong', ui::money((float)$quote->total)),
    ];
    if ($quote->validuntil) {
        $facts[get_string('validuntil', 'local_sellcourses')] = userdate(
            $quote->validuntil,
            get_string('strftimedate', 'langconfig')
        );
    }
    if ($quote->sessionid) {
        $facts[get_string('reservedsession', 'local_sellcourses')] = html_writer::link(new moodle_url(
            '/local/sellcourses/admin/session_edit.php',
            ['id' => $quote->sessionid]
        ), get_string(
            'viewsession',
            'local_sellcourses'
        ));
    }
    $html = '';
    foreach ($facts as $label => $value) {
        $html .= html_writer::div(
            html_writer::span($label, 'lx-fact__label') . html_writer::div($value, 'lx-fact__value'),
            'lx-fact'
        );
    }
    echo html_writer::div($html, 'lx-facts mb-4');
}
$form->display();
echo ui::admin_end();
echo $OUTPUT->footer();
