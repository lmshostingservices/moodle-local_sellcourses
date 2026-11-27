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
 * Add or edit a pricing group.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\pricegroup_form;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/pricegroup_edit.php',
    ['id' => $id]
));
require_capability('local/sellcourses:managecustomers', context_system::instance());
$returnurl = new moodle_url('/local/sellcourses/admin/pricegroups.php');
$products = $DB->get_records('local_sellcourses_product', null, 'sortorder, name');
$form = new pricegroup_form($PAGE->url, ['products' => $products]);
if ($id) {
    $group = $DB->get_record('local_sellcourses_pricegroup', ['id' => $id], '*', MUST_EXIST);
    $data = (array)$group;
    $data['discountpct'] = format_float((float)$group->discountpct, -1, false);
    foreach ($DB->get_records('local_sellcourses_groupprice', ['pricegroupid' => $id]) as $gp) {
        $data['price_' . $gp->productid] = format_float((float)$gp->price, 2, false);
    }
    $form->set_data($data);
}
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $now = time();
    $record = (object)['name' => $data->name, 'discountpct' => round((float)$data->discountpct, 2),
        'description' => $data->description, 'timemodified' => $now];
    if ($id) {
        $record->id = $id;
        $DB->update_record('local_sellcourses_pricegroup', $record);
    } else {
        $record->timecreated = $now;
        $id = $DB->insert_record('local_sellcourses_pricegroup', $record);
    }
    $DB->delete_records('local_sellcourses_groupprice', ['pricegroupid' => $id]);
    foreach ($products as $p) {
        $v = $data->{'price_' . $p->id} ?? '';
        if ($v !== '') {
            $DB->insert_record('local_sellcourses_groupprice', (object)['pricegroupid' => $id, 'productid' => $p->id,
                'price' => round((float)$v, 2)]);
        }
    }
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$title = get_string($id ? 'editpricegroup' : 'addpricegroup', 'local_sellcourses');
$PAGE->set_title($title);
echo $OUTPUT->header();
echo ui::admin_start(
    'pricegroups',
    get_string('setup_pricegroups', 'local_sellcourses'),
    $title,
    get_string('pricegroups_lead', 'local_sellcourses')
);
$form->display();
echo ui::admin_end();
echo $OUTPUT->footer();
