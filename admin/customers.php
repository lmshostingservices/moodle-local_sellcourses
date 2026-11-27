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
 * Customers list.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/customers.php'));
$context = context_system::instance();
require_capability('local/sellcourses:managecustomers', $context);
$PAGE->set_title(get_string('nav_customers', 'local_sellcourses'));
$type = optional_param('type', 'company', PARAM_ALPHA);

$sql = "SELECT c.*, (SELECT COUNT(1) FROM {local_sellcourses_order} o WHERE o.customerid = c.id
                       AND o.status IN ('confirmed', 'paid')) AS orders,
               (SELECT COALESCE(SUM(i.total), 0) FROM {local_sellcourses_invoice} i WHERE i.customerid = c.id
                       AND i.status = 'issued') AS owing
          FROM {local_sellcourses_customer} c
         WHERE c.type = :type
      ORDER BY c.name";
$rows = [];
foreach ($DB->get_records_sql($sql, ['type' => $type], 0, 500) as $c) {
    $terms = $c->creditapproved
        ? $OUTPUT->render_from_template('local_sellcourses/badge', ['label' => get_string('creditapproved', 'local_sellcourses'),
            'variant' => 'success']) . html_writer::span(get_string('ndays', 'local_sellcourses', $c->paymentterms), 'lx-sub')
        : $OUTPUT->render_from_template('local_sellcourses/badge', ['label' => get_string('payupfront', 'local_sellcourses'),
            'variant' => 'secondary']);
    $rows[] = ['cells' => [
        ['html' => html_writer::tag('strong', format_string($c->name)) . html_writer::span(s(trim($c->abn ? 'ABN ' . $c->abn : '') .
            ($c->billingemail ? ' · ' . $c->billingemail : ''), " ·"), 'lx-sub')],
        ['html' => $terms],
        ['html' => $c->porequired ? get_string('yes') : get_string('no')],
        ['html' => (string)$c->orders, 'num' => true],
        ['html' => ui::money((float)$c->owing), 'num' => true],
        ['html' => html_writer::link(
            new moodle_url('/local/sellcourses/admin/customer_edit.php', ['id' => $c->id]),
            get_string('edit'),
            ['class' => 'mds-btn btn btn-ghost mds-btn--size-sm']
        ), 'num' => true],
    ]];
}
$filters = '';
foreach (['company', 'person'] as $t) {
    $filters .= html_writer::link(
        new moodle_url($PAGE->url, ['type' => $t]),
        get_string('customers_' . $t, 'local_sellcourses'),
        $t === $type ? ['aria-current' => 'page'] : []
    );
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('customers'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_customers', 'local_sellcourses'),
    'lead' => get_string('customers_lead', 'local_sellcourses'),
    'addurl' => (new moodle_url('/local/sellcourses/admin/customer_edit.php'))->out(false),
    'addlabel' => get_string('addcustomer', 'local_sellcourses'),
    'filters' => html_writer::div($filters, 'lx-nav mb-0'),
    'columns' => [['label' => get_string('customer', 'local_sellcourses')], ['label' => get_string(
        'paymentterms',
        'local_sellcourses'
    )],
        ['label' => get_string('porequired_short', 'local_sellcourses')], ['label' => get_string(
            'orders',
            'local_sellcourses'
        ), 'num' => true],
        ['label' => get_string('owing', 'local_sellcourses'), 'num' => true], ['label' => '', 'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_customers', 'local_sellcourses'), 'emptyicon' => 'fa-building',
]);
echo $OUTPUT->footer();
