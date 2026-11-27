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
 * Brands.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\brands;
use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/brands.php'));
require_capability('local/sellcourses:manageproducts', context_system::instance());
$PAGE->set_title(get_string('setup_brands', 'local_sellcourses'));

$rows = [];
foreach (brands::all() as $b) {
    $products = $DB->count_records('local_sellcourses_product', ['brandid' => $b->id]);
    $colour = brands::safe_colour((string)$b->colour);
    $swatch = $colour ? html_writer::span('', 'lx-swatch', ['style' => 'background:' . $colour]) : '';
    $catalogue = new moodle_url('/local/sellcourses/index.php', ['brand' => $b->shortname]);
    $rows[] = ['cells' => [
        ['html' => $swatch . html_writer::tag('strong', format_string($b->name)) . html_writer::span(s($b->website), 'lx-sub')],
        ['html' => html_writer::tag('code', s($b->shortname), ['class' => 'lx-code'])],
        ['html' => s($b->abn)],
        ['html' => (string)$products, 'num' => true],
        ['html' => ui::button($catalogue, get_string('viewcatalogue', 'local_sellcourses'), 'ghost', 'fa-store', 'sm') . ' ' .
            ui::button(
                new moodle_url('/local/sellcourses/admin/brand_edit.php', ['id' => $b->id]),
                get_string('edit'),
                'ghost',
                '',
                'sm'
            ), 'num' => true],
    ]];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('brands'),
    'eyebrow' => get_string('nav_setup', 'local_sellcourses'),
    'title' => get_string('setup_brands', 'local_sellcourses'),
    'lead' => get_string('brands_lead', 'local_sellcourses'),
    'addurl' => (new moodle_url('/local/sellcourses/admin/brand_edit.php'))->out(false),
    'addlabel' => get_string('addbrand', 'local_sellcourses'),
    'columns' => [['label' => get_string('brandname', 'local_sellcourses')], ['label' => get_string(
        'brandshortname',
        'local_sellcourses'
    )], ['label' => get_string('abn', 'local_sellcourses')],
        ['label' => get_string('nav_products', 'local_sellcourses'), 'num' => true], ['label' => '', 'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_brands', 'local_sellcourses'), 'emptyicon' => 'fa-palette',
    'emptydesc' => get_string('brands_lead', 'local_sellcourses'),
]);
echo $OUTPUT->footer();
