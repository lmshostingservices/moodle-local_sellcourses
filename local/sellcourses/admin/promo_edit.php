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
 * Add or edit a promo code.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\promo_form;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/promo_edit.php',
    ['id' => $id]
));
require_capability('local/sellcourses:manageproducts', context_system::instance());
$returnurl = new moodle_url('/local/sellcourses/admin/promos.php');
$form = new promo_form($PAGE->url, ['products' => $DB->get_records('local_sellcourses_product', null, 'sortorder, name')]);
if ($id) {
    $promo = $DB->get_record('local_sellcourses_promo', ['id' => $id], '*', MUST_EXIST);
    $data = (array)$promo;
    $data['productids'] = array_filter(explode(',', (string)$promo->productids));
    $data['amount'] = format_float((float)$promo->amount, -1, false);
    $data['maxuses'] = $promo->maxuses ?: '';
    $data['minseats'] = $promo->minseats ?: '';
    $form->set_data($data);
}
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $now = time();
    $record = (object)[
        'code' => core_text::strtoupper(trim($data->code)),
        'description' => $data->description,
        'discounttype' => $data->discounttype,
        'amount' => round((float)$data->amount, 2),
        'productids' => implode(',', array_map('intval', (array)($data->productids ?? []))) ?: null,
        'validfrom' => (int)($data->validfrom ?? 0),
        'validto' => (int)($data->validto ?? 0),
        'maxuses' => max(0, (int)$data->maxuses),
        'minseats' => max(0, (int)$data->minseats),
        'active' => (int)$data->active,
        'timemodified' => $now,
    ];
    if ($id) {
        $record->id = $id;
        $DB->update_record('local_sellcourses_promo', $record);
    } else {
        $record->uses = 0;
        $record->timecreated = $now;
        $DB->insert_record('local_sellcourses_promo', $record);
    }
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}
$title = get_string($id ? 'editpromo' : 'addpromo', 'local_sellcourses');
$PAGE->set_title($title);
echo $OUTPUT->header();
echo ui::admin_start('promos', get_string('nav_promos', 'local_sellcourses'), $title, get_string(
    'promos_lead',
    'local_sellcourses'
));
$form->display();
echo ui::admin_end();
echo $OUTPUT->footer();
