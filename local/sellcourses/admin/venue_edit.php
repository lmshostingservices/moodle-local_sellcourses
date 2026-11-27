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
 * Add or edit a venue.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\venue_form;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/venue_edit.php',
    ['id' => $id]
));
require_capability('local/sellcourses:manageproducts', context_system::instance());
$returnurl = new moodle_url('/local/sellcourses/admin/venues.php');
$form = new venue_form($PAGE->url);
if ($id) {
    $form->set_data($DB->get_record('local_sellcourses_venue', ['id' => $id], '*', MUST_EXIST));
}
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $record = (object)['name' => $data->name, 'address' => $data->address, 'capacity' => max(0, (int)$data->capacity),
        'timemodified' => time()];
    if ($id) {
        $record->id = $id;
        $DB->update_record('local_sellcourses_venue', $record);
    } else {
        $record->timecreated = time();
        $DB->insert_record('local_sellcourses_venue', $record);
    }
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$PAGE->set_title(get_string($id ? 'editvenue' : 'addvenue', 'local_sellcourses'));
echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo $OUTPUT->render_from_template('local_sellcourses/nav', ui::admin_nav('venues'));
echo html_writer::div(html_writer::div(get_string('nav_venues', 'local_sellcourses'), 'lx-eyebrow') .
    html_writer::tag('h2', get_string($id ? 'editvenue' : 'addvenue', 'local_sellcourses'), ['class' => 'lx-title']), 'lx-hero');
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
