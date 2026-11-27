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
 * Invoices, credit notes and orders waiting to be invoiced.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\invoicing;
use local_sellcourses\local\ui;

$view = optional_param('view', 'invoices', PARAM_ALPHA);
$filter = optional_param('filter', 'all', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/invoices.php',
    ['view' => $view, 'filter' => $filter]
));
$context = context_system::instance();
require_capability('local/sellcourses:viewreports', $context);
$PAGE->set_title(get_string('nav_invoices', 'local_sellcourses'));

if ($action !== '' && confirm_sesskey()) {
    require_capability('local/sellcourses:manageorders', $context);
    if ($action === 'run') {
        $n = invoicing::run();
        redirect(
            $PAGE->url,
            get_string('invoicesissued', 'local_sellcourses', $n),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } else if ($action === 'invoicenow') {
        $n = invoicing::run(null, required_param('customerid', PARAM_INT), true);
        redirect(
            new moodle_url($PAGE->url, ['view' => 'invoices']),
            get_string('invoicesissued', 'local_sellcourses', $n),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } else if ($action === 'markpaid') {
        invoicing::mark_paid(required_param('invoiceid', PARAM_INT), optional_param('ref', '', PARAM_TEXT) ?:
            get_string('paidexternally', 'local_sellcourses'));
        redirect($PAGE->url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$canmanage = has_capability('local/sellcourses:manageorders', $context);
$customers = $DB->get_records_menu('local_sellcourses_customer', null, '', 'id, name');
$rows = [];
$columns = [];
$empty = 'empty_invoices';
if ($view === 'creditnotes') {
    $sql = "SELECT c.*, i.number AS invoicenumber, o.reference
              FROM {local_sellcourses_creditnote} c
              JOIN {local_sellcourses_invoice} i ON i.id = c.invoiceid
         LEFT JOIN {local_sellcourses_order} o ON o.id = c.orderid
          ORDER BY c.timecreated DESC";
    foreach ($DB->get_records_sql($sql, null, 0, 300) as $c) {
        $rows[] = ['cells' => [
            ['html' => html_writer::tag('strong', s($c->number)) . html_writer::span(userdate(
                $c->timecreated,
                get_string('strftimedate', 'langconfig')
            ), 'lx-sub')],
            ['html' => format_string($customers[$c->customerid] ?? '')],
            ['html' => html_writer::link(
                new moodle_url('/local/sellcourses/invoice.php', ['id' => $c->invoiceid]),
                s($c->invoicenumber)
            ) . html_writer::span(s($c->reference), 'lx-sub')],
            ['html' => s($c->reason)],
            ['html' => ui::money((float)$c->total), 'num' => true],
            ['html' => $c->xeroid ? ui::badge_html('ok') : '–'],
        ]];
    }
    $columns = ['creditnote', 'customer', 'invoice', 'reason', 'total', 'xero'];
    $empty = 'empty_creditnotes';
} else if ($view === 'toinvoice') {
    foreach (invoicing::uninvoiced() as $cid => $orders) {
        $c = $DB->get_record('local_sellcourses_customer', ['id' => $cid]);
        $total = array_sum(array_map(fn($o) => (float)$o->total, $orders));
        $refs = implode(', ', array_map(fn($o) => $o->reference, $orders));
        $rows[] = ['cells' => [
            ['html' => html_writer::tag('strong', format_string($c->name))],
            ['html' => get_string('timing_' . ($c->invoicetiming ?: 'perbooking'), 'local_sellcourses')],
            ['html' => count($orders) . html_writer::span(s($refs), 'lx-sub')],
            ['html' => ui::money($total), 'num' => true],
            ['html' => $canmanage ? ui::post_button(
                new moodle_url($PAGE->url, ['action' => 'invoicenow', 'customerid' => $cid]),
                get_string('invoicenow', 'local_sellcourses'),
                'outline-primary',
                'fa-file-invoice',
                'sm'
            ) : '', 'num' => true],
        ]];
    }
    $columns = ['customer', 'invoicetiming', 'orders', 'total', ''];
    $empty = 'empty_toinvoice';
} else {
    $where = '1 = 1';
    $params = ['now' => time()];
    if ($filter === 'unpaid') {
        $where = "i.status = 'issued'";
    } else if ($filter === 'overdue') {
        $where = "i.status = 'issued' AND i.timedue < :now";
    } else if ($filter === 'paid') {
        $where = "i.status = 'paid'";
    } else if ($filter === 'monthly') {
        $where = 'i.consolidated = 1';
    }
    $sql = "SELECT i.*, (SELECT COUNT(1) FROM {local_sellcourses_order} o WHERE o.invoiceid = i.id) AS orders
              FROM {local_sellcourses_invoice} i
             WHERE $where
          ORDER BY i.timeissued DESC, i.id DESC";
    foreach ($DB->get_records_sql($sql, $params, 0, 300) as $i) {
        $status = invoicing::display_status($i);
        $actions = ui::button(
            new moodle_url('/local/sellcourses/invoice.php', ['id' => $i->id]),
            get_string('view'),
            'ghost',
            '',
            'sm'
        );
        if ($canmanage && $i->status === 'issued') {
            $actions .= ' ' . ui::post_button(
                new moodle_url($PAGE->url, ['action' => 'markpaid', 'invoiceid' => $i->id]),
                get_string('markpaid', 'local_sellcourses'),
                'outline-primary',
                '',
                'sm'
            );
        }
        $rows[] = ['cells' => [
            ['html' => html_writer::tag('strong', s($i->number)) . ($i->consolidated ? ' ' . ui::badge_html('consolidated') : '')],
            ['html' => format_string($customers[$i->customerid] ?? '')],
            ['html' => userdate($i->timeissued, get_string('strftimedate', 'langconfig')) . html_writer::span(
                get_string('duedate', 'local_sellcourses', userdate($i->timedue, get_string('strftimedate', 'langconfig'))),
                'lx-sub'
            )],
            ['html' => (string)max(1, (int)$i->orders), 'num' => true],
            ['html' => ui::money((float)$i->total, $i->currency), 'num' => true],
            ['html' => ui::badge_html($status)],
            ['html' => $i->xeroid ? ui::badge_html('ok') : '–'],
            ['html' => $actions, 'num' => true],
        ]];
    }
    $columns = ['invoice', 'customer', 'issued', 'orders', 'total', 'status', 'xero', ''];
}
$cols = [];
foreach ($columns as $c) {
    $num = in_array($c, ['total', 'orders', '']);
    $cols[] = ['label' => $c === '' ? '' : ($c === 'status' ? get_string('status') : get_string('col_' . $c, 'local_sellcourses')),
        'num' => $num];
}
$base = new moodle_url('/local/sellcourses/admin/invoices.php');
$pills = ui::filter_pills($base, 'view', ['invoices' => get_string('nav_invoices', 'local_sellcourses'),
    'creditnotes' => get_string('creditnotes', 'local_sellcourses'),
    'toinvoice' => get_string('toinvoice', 'local_sellcourses', count(invoicing::uninvoiced()))], $view);
if ($view === 'invoices') {
    $pills .= ui::filter_pills(new moodle_url($base, ['view' => 'invoices']), 'filter', [
        'all' => get_string('filter_all', 'local_sellcourses'), 'unpaid' => get_string('filter_unpaid', 'local_sellcourses'),
        'overdue' => get_string('filter_overdue', 'local_sellcourses'), 'paid' => get_string('status_paid', 'local_sellcourses'),
        'monthly' => get_string('status_consolidated', 'local_sellcourses')], $filter);
}
echo $OUTPUT->header();
$runbutton = $canmanage ? ui::post_button(new moodle_url($base, ['action' => 'run']), get_string(
    'runinvoicing',
    'local_sellcourses'
), 'secondary', 'fa-play') : '';
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('invoices'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_invoices', 'local_sellcourses'),
    'lead' => get_string('invoices_lead', 'local_sellcourses'),
    'actionshtml' => $runbutton,
    'filters' => $pills,
    'columns' => $cols,
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string($empty, 'local_sellcourses'), 'emptyicon' => 'fa-file-invoice-dollar',
]);
echo $OUTPUT->footer();
