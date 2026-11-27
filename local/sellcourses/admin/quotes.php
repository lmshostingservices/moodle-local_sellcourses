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
 * Quotes for private and group training.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\ui;

$filter = optional_param('filter', 'open', PARAM_ALPHA);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/quotes.php',
    ['filter' => $filter]
));
require_capability('local/sellcourses:manageorders', context_system::instance());
$PAGE->set_title(get_string('nav_quotes', 'local_sellcourses'));

$where = "q.status IN ('requested', 'draft', 'sent')";
if ($filter === 'requested') {
    $where = "q.status = 'requested'";
} else if ($filter === 'accepted') {
    $where = "q.status = 'accepted'";
} else if ($filter === 'closed') {
    $where = "q.status IN ('declined', 'expired')";
} else if ($filter === 'all') {
    $where = '1 = 1';
}
$sql = "SELECT q.*, c.name AS customername, p.name AS productname
          FROM {local_sellcourses_quote} q
     LEFT JOIN {local_sellcourses_customer} c ON c.id = q.customerid
     LEFT JOIN {local_sellcourses_product} p ON p.id = q.productid
         WHERE $where
      ORDER BY q.timecreated DESC";
$rows = [];
$datefmt = get_string('strftimedate', 'langconfig');
foreach ($DB->get_records_sql($sql, null, 0, 300) as $q) {
    $date = $q->proposeddate ? userdate($q->proposeddate, $datefmt) : html_writer::span(s(shorten_text(
        (string)$q->preferreddates,
        40
    )), 'text-muted');
    $rows[] = ['cells' => [
        ['html' => html_writer::link(
            new moodle_url('/local/sellcourses/admin/quote_edit.php', ['id' => $q->id]),
            html_writer::tag('strong', s($q->reference))
        ) . html_writer::span(userdate($q->timecreated, $datefmt), 'lx-sub')],
        ['html' => format_string((string)$q->customername)],
        ['html' => format_string((string)$q->productname) . html_writer::span(get_string(
            'participantsn',
            'local_sellcourses',
            (int)$q->participants
        ), 'lx-sub')],
        ['html' => $date],
        ['html' => ui::money((float)$q->total), 'num' => true],
        ['html' => ui::badge_html($q->status)],
    ]];
}
$cols = [];
foreach (['quote', 'customer', 'course', 'trainingdate', 'total', 'status'] as $c) {
    $cols[] = ['label' => $c === 'status' ? get_string('status') : get_string('col_' . $c, 'local_sellcourses'),
        'num' => $c === 'total'];
}
$requested = $DB->count_records('local_sellcourses_quote', ['status' => 'requested']);
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('quotes'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_quotes', 'local_sellcourses'),
    'lead' => get_string('quotes_lead', 'local_sellcourses'),
    'actionshtml' => '',
    'addurl' => (new moodle_url('/local/sellcourses/admin/quote_edit.php'))->out(false),
    'addlabel' => get_string('addquote', 'local_sellcourses'),
    'filters' => ui::filter_pills(new moodle_url('/local/sellcourses/admin/quotes.php'), 'filter', [
        'open' => get_string('filter_open', 'local_sellcourses'),
        'requested' => get_string('filter_requested', 'local_sellcourses', $requested),
        'accepted' => get_string('status_accepted', 'local_sellcourses'),
        'closed' => get_string('filter_closed', 'local_sellcourses'),
        'all' => get_string('filter_all', 'local_sellcourses')], $filter),
    'columns' => $cols,
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_quotes', 'local_sellcourses'), 'emptyicon' => 'fa-file-signature',
]);
echo $OUTPUT->footer();
