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
 * Orders list with payment and cancellation actions.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\order_manager;
use local_sellcourses\local\ui;

$filter = optional_param('filter', 'all', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
$orderid = optional_param('orderid', 0, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/orders.php',
    ['filter' => $filter]
));
$context = context_system::instance();
require_capability('local/sellcourses:viewreports', $context);
$PAGE->set_title(get_string('nav_orders', 'local_sellcourses'));

if ($action && $orderid) {
    require_capability('local/sellcourses:manageorders', $context);
    $order = $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
    $confirm = optional_param('confirm', 0, PARAM_BOOL);
    if ($confirm && confirm_sesskey()) {
        $note = optional_param('note', '', PARAM_TEXT);
        if ($action === 'markpaid') {
            order_manager::mark_paid($orderid, null, $note ?: get_string('paidexternally', 'local_sellcourses'));
        } else if ($action === 'cancel') {
            order_manager::cancel($orderid, $note);
        }
        redirect($PAGE->url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo html_writer::start_div('local-sellcourses');
    $form = html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out_omit_querystring(),
        'class' => 'lx-card']);
    foreach (
        ['filter' => $filter, 'action' => $action, 'orderid' => $orderid, 'confirm' => 1,
        'sesskey' => sesskey()] as $k => $v
    ) {
        $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $k, 'value' => $v]);
    }
    $form .= html_writer::tag(
        'h2',
        get_string('confirm_' . $action, 'local_sellcourses', $order->reference),
        ['class' => 'lx-title mb-2']
    );
    $form .= html_writer::tag('p', get_string(
        'confirm_' . $action . '_desc',
        'local_sellcourses',
        ui::money((float)$order->total, $order->currency)
    ), ['class' => 'lx-lead mb-3']);
    $form .= html_writer::label(get_string($action === 'markpaid' ? 'paymentref' : 'reason', 'local_sellcourses'), 'note');
    $form .= html_writer::empty_tag('input', ['type' => 'text', 'name' => 'note', 'id' => 'note', 'class' => 'form-control mb-3']);
    $form .= html_writer::link($PAGE->url, get_string('cancel'), ['class' => 'mds-btn btn btn-secondary mds-btn--size-md me-2']);
    $form .= html_writer::tag(
        'button',
        get_string('confirm_' . $action . '_button', 'local_sellcourses'),
        ['type' => 'submit', 'class' => 'mds-btn btn mds-btn--size-md ' . ($action === 'cancel' ? 'btn-danger' : 'btn-primary')]
    );
    $form .= html_writer::end_tag('form');
    echo $form;
    echo html_writer::end_div();
    echo $OUTPUT->footer();
    die();
}

$where = "o.status <> 'expired'";
$params = ['now' => time()];
switch ($filter) {
    case 'unpaid':
        $where = "i.status = 'issued'";
        break;
    case 'overdue':
        $where = "i.status = 'issued' AND i.timedue < :now2";
        $params['now2'] = time();
        break;
    case 'held':
        $where = "o.status = 'held'";
        break;
    case 'unnamed':
        $where = "o.status IN ('confirmed', 'paid') AND EXISTS (SELECT 1 FROM {local_sellcourses_seat} us
                   WHERE us.orderid = o.id AND us.status = 'booked' AND us.userid IS NULL)";
        break;
    case 'cancelled':
        $where = "o.status = 'cancelled'";
        break;
}
$sql = "SELECT o.*, c.name AS customername, i.id AS invoiceid, i.number AS invoicenumber, i.status AS invoicestatus,
               i.timedue, (SELECT COUNT(1) FROM {local_sellcourses_seat} s WHERE s.orderid = o.id) AS seats,
               (SELECT COUNT(1) FROM {local_sellcourses_seat} s WHERE s.orderid = o.id AND s.status = 'booked'
                   AND s.userid IS NULL AND o.timecreated < :now) AS unnamed
          FROM {local_sellcourses_order} o
          JOIN {local_sellcourses_customer} c ON c.id = o.customerid
     LEFT JOIN {local_sellcourses_invoice} i ON i.id = (CASE WHEN o.invoiceid > 0 THEN o.invoiceid ELSE
                   (SELECT MIN(i2.id) FROM {local_sellcourses_invoice} i2 WHERE i2.orderid = o.id) END)
         WHERE $where
      ORDER BY o.timecreated DESC";
$rows = [];
$canmanage = has_capability('local/sellcourses:manageorders', $context);
foreach ($DB->get_records_sql($sql, $params, 0, 300) as $o) {
    $status = order_manager::display_status($o);
    $invoice = '';
    if ($o->invoiceid) {
        $istatus = $o->invoicestatus === 'issued' && $o->timedue < time() ? 'overdue' : $o->invoicestatus;
        $invoice = html_writer::link(
            new moodle_url('/local/sellcourses/invoice.php', ['id' => $o->invoiceid]),
            s($o->invoicenumber)
        ) .
            ' ' . $OUTPUT->render_from_template('local_sellcourses/badge', ui::badge($istatus));
    }
    $actions = '';
    if ($canmanage && $o->status === 'confirmed') {
        $actions .= html_writer::link(
            new moodle_url($PAGE->url, ['action' => 'markpaid', 'orderid' => $o->id]),
            get_string('markpaid', 'local_sellcourses'),
            ['class' => 'mds-btn btn btn-outline-primary mds-btn--size-sm me-1']
        );
    }
    if ($canmanage && in_array($o->status, ['held', 'confirmed', 'paid'])) {
        $actions .= html_writer::link(
            new moodle_url($PAGE->url, ['action' => 'cancel', 'orderid' => $o->id]),
            get_string('cancelorder', 'local_sellcourses'),
            ['class' => 'mds-btn btn btn-ghost mds-btn--size-sm']
        );
    }
    $rows[] = ['cells' => [
        ['html' => html_writer::link(
            new moodle_url('/local/sellcourses/order.php', ['id' => $o->id]),
            html_writer::tag('strong', s($o->reference))
        ) .
            html_writer::span(userdate($o->timecreated, get_string('strftimedatetimeshort', 'langconfig')), 'lx-sub')],
        ['html' => format_string($o->customername) . ($o->ponumber ? html_writer::span(get_string('ponumber', 'local_sellcourses') .
            ' ' . s($o->ponumber), 'lx-sub') : '')],
        ['html' => (string)$o->seats . ($o->unnamed ? html_writer::span(
            get_string('nunnamed', 'local_sellcourses', $o->unnamed),
            'lx-sub'
        ) : ''), 'num' => true],
        ['html' => ui::money((float)$o->total, $o->currency) . html_writer::span(get_string(
            'path_' . $o->paymentpath,
            'local_sellcourses'
        ), 'lx-sub'), 'num' => true],
        ['html' => $OUTPUT->render_from_template('local_sellcourses/badge', ui::badge($status))],
        ['html' => $invoice],
        ['html' => $actions, 'num' => true],
    ]];
}
$filters = '';
foreach (['all', 'unpaid', 'overdue', 'held', 'unnamed', 'cancelled'] as $f) {
    $filters .= html_writer::link(
        new moodle_url('/local/sellcourses/admin/orders.php', ['filter' => $f]),
        get_string('filter_' . $f, 'local_sellcourses'),
        $f === $filter ? ['aria-current' => 'page'] : []
    );
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('orders'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_orders', 'local_sellcourses'),
    'addurl' => (new moodle_url('/local/sellcourses/index.php'))->out(false),
    'addlabel' => get_string('bookforcustomer', 'local_sellcourses'),
    'filters' => html_writer::div($filters, 'lx-nav mb-0'),
    'columns' => [['label' => get_string('reference', 'local_sellcourses')], ['label' => get_string(
        'customer',
        'local_sellcourses'
    )],
        ['label' => get_string('seats', 'local_sellcourses'), 'num' => true], ['label' => get_string(
            'total',
            'local_sellcourses'
        ), 'num' => true],
        ['label' => get_string('status')], ['label' => get_string('invoice', 'local_sellcourses')], ['label' => '', 'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_orders_admin', 'local_sellcourses'), 'emptyicon' => 'fa-receipt',
]);
echo $OUTPUT->footer();
