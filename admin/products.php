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
 * Products list.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\enroller;
use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/products.php'));
$context = context_system::instance();
require_capability('local/sellcourses:manageproducts', $context);
$PAGE->set_title(get_string('nav_products', 'local_sellcourses'));

$rows = [];
foreach ($DB->get_records('local_sellcourses_product', null, 'sortorder, name') as $p) {
    $courses = [];
    foreach (enroller::course_ids($p) as $cid) {
        $courses[] = format_string(get_course($cid)->shortname);
    }
    $upcoming = $DB->count_records_sql(
        "SELECT COUNT(1) FROM {local_sellcourses_offer} o
                                          JOIN {local_sellcourses_session} s ON s.id = o.sessionid
                                         WHERE o.productid = :p AND s.timestart > :now AND s.status = 'scheduled'",
        ['p' => $p->id, 'now' => time()]
    );
    $rows[] = ['cells' => [
        ['html' => html_writer::tag('strong', format_string($p->name)) . html_writer::span(s($p->code) . ' · ' .
            get_string('delivery_' . $p->delivery, 'local_sellcourses'), 'lx-sub')],
        ['html' => $courses ? s(implode(', ', $courses)) : html_writer::span(
            get_string('nocourses', 'local_sellcourses'),
            'lx-badge lx-badge--warning'
        )],
        ['html' => ui::money((float)$p->price) . ($p->gstfree ? html_writer::span(
            get_string('gstfree', 'local_sellcourses'),
            'lx-sub'
        ) : ''), 'num' => true],
        ['html' => (string)$upcoming, 'num' => true],
        ['html' => $OUTPUT->render_from_template('local_sellcourses/badge', $p->visible
            ? ['label' => get_string('visible'), 'variant' => 'success'] : ['label' => get_string('hidden', 'local_sellcourses'),
            'variant' => 'secondary'])],
        ['html' => html_writer::link(
            new moodle_url('/local/sellcourses/admin/product_edit.php', ['id' => $p->id]),
            get_string('edit'),
            ['class' => 'mds-btn btn btn-ghost mds-btn--size-sm']
        ), 'num' => true],
    ]];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('products'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_products', 'local_sellcourses'),
    'lead' => get_string('products_lead', 'local_sellcourses'),
    'addurl' => (new moodle_url('/local/sellcourses/admin/product_edit.php'))->out(false),
    'addlabel' => get_string('addproduct', 'local_sellcourses'),
    'columns' => [['label' => get_string('product', 'local_sellcourses')], ['label' => get_string(
        'productcourses',
        'local_sellcourses'
    )],
        ['label' => get_string('price', 'local_sellcourses'), 'num' => true],
        ['label' => get_string('upcomingsessions', 'local_sellcourses'), 'num' => true],
        ['label' => get_string('visible')], ['label' => '', 'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_products', 'local_sellcourses'), 'emptyicon' => 'fa-box-open',
]);
echo $OUTPUT->footer();
