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
 * Add or edit a product.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\product_form;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/product_edit.php',
    ['id' => $id]
));
$context = context_system::instance();
require_capability('local/sellcourses:manageproducts', $context);
$returnurl = new moodle_url('/local/sellcourses/admin/products.php');

$form = new product_form($PAGE->url);
if ($id) {
    $product = $DB->get_record('local_sellcourses_product', ['id' => $id], '*', MUST_EXIST);
    $data = (array)$product;
    $data['summary_editor'] = ['text' => $product->summary, 'format' => $product->summaryformat];
    $data['courseids'] = array_filter(explode(',', (string)$product->courseids));
    $data['price'] = format_float($product->price, 2, false);
    foreach (['dayrate', 'privateperhead', 'minimumcharge'] as $f) {
        $data[$f] = format_float((float)$product->$f, 2, false);
    }
    $data['validitydays'] = $product->validitydays ?: '';
    $form->set_data($data);
}
if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $now = time();
    $record = (object)[
        'name' => $data->name,
        'code' => $data->code,
        'summary' => $data->summary_editor['text'],
        'summaryformat' => $data->summary_editor['format'],
        'courseids' => implode(',', array_map('intval', (array)($data->courseids ?? []))),
        'price' => round((float)$data->price, 2),
        'gstfree' => (int)$data->gstfree,
        'delivery' => $data->delivery,
        'duration' => $data->duration,
        'visible' => (int)$data->visible,
        'brandid' => (int)($data->brandid ?? 0),
        'prereqcourseid' => (int)($data->prereqcourseid ?? 0),
        'validitydays' => max(0, (int)$data->validitydays),
        'privateenabled' => (int)$data->privateenabled,
        'dayrate' => round((float)$data->dayrate, 2),
        'privateperhead' => round((float)$data->privateperhead, 2),
        'minimumcharge' => round((float)$data->minimumcharge, 2),
        'minparticipants' => max(1, (int)$data->minparticipants),
        'timemodified' => $now,
    ];
    if ($id) {
        $record->id = $id;
        $DB->update_record('local_sellcourses_product', $record);
    } else {
        $record->timecreated = $now;
        $record->sortorder = (int)$DB->get_field_sql('SELECT COALESCE(MAX(sortorder), 0) + 1 FROM {local_sellcourses_product}');
        $DB->insert_record('local_sellcourses_product', $record);
    }
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->set_title(get_string($id ? 'editproduct' : 'addproduct', 'local_sellcourses'));
echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo $OUTPUT->render_from_template('local_sellcourses/nav', ui::admin_nav('products'));
echo html_writer::div(html_writer::div(get_string('nav_products', 'local_sellcourses'), 'lx-eyebrow') .
    html_writer::tag('h2', get_string($id ? 'editproduct' : 'addproduct', 'local_sellcourses'), ['class' => 'lx-title']) .
    html_writer::tag('p', get_string('product_lead', 'local_sellcourses'), ['class' => 'lx-lead']), 'lx-hero');
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
