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
 * Add or edit a brand.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\brand_form;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/brand_edit.php',
    ['id' => $id]
));
require_capability('local/sellcourses:manageproducts', context_system::instance());
$returnurl = new moodle_url('/local/sellcourses/admin/brands.php');
$form = new brand_form($PAGE->url);
if ($id) {
    $form->set_data($DB->get_record('local_sellcourses_brand', ['id' => $id], '*', MUST_EXIST));
}
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $now = time();
    $record = (object)['shortname' => $data->shortname, 'name' => $data->name, 'colour' => trim($data->colour) ?: null,
        'logourl' => $data->logourl ?: null, 'abn' => $data->abn ?: null, 'address' => $data->address ?: null,
        'email' => $data->email ?: null, 'website' => $data->website ?: null, 'invoicefooter' => $data->invoicefooter ?: null,
        'timemodified' => $now];
    if ($id) {
        $record->id = $id;
        $DB->update_record('local_sellcourses_brand', $record);
    } else {
        $record->timecreated = $now;
        $DB->insert_record('local_sellcourses_brand', $record);
    }
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$title = get_string($id ? 'editbrand' : 'addbrand', 'local_sellcourses');
$PAGE->set_title($title);
echo $OUTPUT->header();
echo ui::admin_start('brands', get_string('setup_brands', 'local_sellcourses'), $title, get_string(
    'brands_lead',
    'local_sellcourses'
));
$form->display();
echo ui::admin_end();
echo $OUTPUT->footer();
