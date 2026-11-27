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
 * Venues list.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/venues.php'));
$context = context_system::instance();
require_capability('local/sellcourses:manageproducts', $context);
$PAGE->set_title(get_string('nav_venues', 'local_sellcourses'));

$rows = [];
foreach ($DB->get_records('local_sellcourses_venue', null, 'name') as $v) {
    $rows[] = ['cells' => [
        ['html' => html_writer::tag('strong', format_string($v->name))],
        ['html' => nl2br(s($v->address))],
        ['html' => (string)(int)$v->capacity, 'num' => true],
        ['html' => html_writer::link(
            new moodle_url('/local/sellcourses/admin/venue_edit.php', ['id' => $v->id]),
            get_string('edit'),
            ['class' => 'mds-btn btn btn-ghost mds-btn--size-sm']
        ), 'num' => true],
    ]];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('venues'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_venues', 'local_sellcourses'),
    'addurl' => (new moodle_url('/local/sellcourses/admin/venue_edit.php'))->out(false),
    'addlabel' => get_string('addvenue', 'local_sellcourses'),
    'columns' => [['label' => get_string('venuename', 'local_sellcourses')], ['label' => get_string('address')],
        ['label' => get_string('roomcapacity', 'local_sellcourses'), 'num' => true], ['label' => '', 'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_venues', 'local_sellcourses'), 'emptyicon' => 'fa-location-dot',
]);
echo $OUTPUT->footer();
