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
 * Pricing groups.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/pricegroups.php'));
$context = context_system::instance();
require_capability('local/sellcourses:managecustomers', $context);
$PAGE->set_title(get_string('setup_pricegroups', 'local_sellcourses'));

$sql = "SELECT g.*, (SELECT COUNT(1) FROM {local_sellcourses_customer} c WHERE c.pricegroupid = g.id) AS customers,
               (SELECT COUNT(1) FROM {local_sellcourses_groupprice} gp WHERE gp.pricegroupid = g.id) AS fixed
          FROM {local_sellcourses_pricegroup} g
      ORDER BY g.name";
$rows = [];
foreach ($DB->get_records_sql($sql) as $g) {
    $rows[] = ['cells' => [
        ['html' => html_writer::tag('strong', format_string($g->name)) . html_writer::span(s($g->description), 'lx-sub')],
        ['html' => (float)$g->discountpct > 0 ? get_string(
            'promo_pctoff',
            'local_sellcourses',
            format_float((float)$g->discountpct, -1)
        ) : '–'],
        ['html' => (string)$g->fixed, 'num' => true],
        ['html' => (string)$g->customers, 'num' => true],
        ['html' => ui::button(
            new moodle_url('/local/sellcourses/admin/pricegroup_edit.php', ['id' => $g->id]),
            get_string('edit'),
            'ghost',
            '',
            'sm'
        ), 'num' => true],
    ]];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('pricegroups'),
    'eyebrow' => get_string('nav_setup', 'local_sellcourses'),
    'title' => get_string('setup_pricegroups', 'local_sellcourses'),
    'lead' => get_string('pricegroups_lead', 'local_sellcourses'),
    'addurl' => (new moodle_url('/local/sellcourses/admin/pricegroup_edit.php'))->out(false),
    'addlabel' => get_string('addpricegroup', 'local_sellcourses'),
    'columns' => [['label' => get_string('pricegroupname', 'local_sellcourses')],
        ['label' => get_string('discount', 'local_sellcourses')],
        ['label' => get_string('fixedprices', 'local_sellcourses'), 'num' => true],
        ['label' => get_string('nav_customers', 'local_sellcourses'), 'num' => true], ['label' => '', 'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_pricegroups', 'local_sellcourses'), 'emptyicon' => 'fa-tags',
    'emptydesc' => get_string('pricegroups_lead', 'local_sellcourses'),
]);
echo $OUTPUT->footer();
