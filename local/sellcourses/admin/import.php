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
 * Import customers, products and sessions from CSV, with a dry run first.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\import_form;
use local_sellcourses\local\importer;
use local_sellcourses\local\ui;

$sample = optional_param('sample', '', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/import.php'));
$context = context_system::instance();
require_capability('local/sellcourses:manageproducts', $context);
$url = new moodle_url('/local/sellcourses/admin/import.php');

if ($sample !== '' && in_array($sample, ['customers', 'products', 'sessions'])) {
    send_file(importer::sample($sample), 'sellcourses-' . $sample . '-sample.csv', 0, 0, true, true, 'text/csv');
}

$results = null;
$type = '';
$applied = false;
if ($action === 'apply' && confirm_sesskey()) {
    $pending = $SESSION->local_sellcourses_import ?? null;
    unset($SESSION->local_sellcourses_import);
    if (!$pending) {
        redirect($url);
    }
    $type = $pending['type'];
    $results = importer::run($type, $pending['content'], true);
    $applied = true;
}

$form = new import_form($url);
if (!$applied && ($data = $form->get_data())) {
    $type = $data->type;
    $content = (string)$form->get_file_content('csvfile');
    $results = importer::run($type, $content, false);
    $SESSION->local_sellcourses_import = ['type' => $type, 'content' => $content];
}

$PAGE->set_title(get_string('import', 'local_sellcourses'));
$samples = [];
foreach (['customers', 'products', 'sessions'] as $t) {
    $samples[] = html_writer::link(new moodle_url($url, ['sample' => $t]), get_string('import_' . $t, 'local_sellcourses'));
}
echo $OUTPUT->header();
echo ui::admin_start(
    'import',
    get_string('nav_setup', 'local_sellcourses'),
    get_string('import', 'local_sellcourses'),
    get_string('import_lead', 'local_sellcourses')
);

if ($results === null) {
    echo html_writer::div(html_writer::tag('p', get_string('import_samples', 'local_sellcourses') . ' ' .
        implode(' · ', $samples), ['class' => 'mb-0']), 'lx-card mb-4');
    $form->display();
} else {
    $counts = ['create' => 0, 'update' => 0, 'error' => 0];
    $table = new html_table();
    $table->attributes['class'] = 'lx-table table';
    $table->head = [get_string('import_row', 'local_sellcourses'), get_string('name'), get_string(
        'import_result',
        'local_sellcourses'
    ), get_string('message', 'local_sellcourses')];
    foreach ($results as $r) {
        $counts[$r['action']] = ($counts[$r['action']] ?? 0) + 1;
        $badge = $r['action'] === 'error' ? 'error' : ($r['action'] === 'create' ? 'active' : 'ok');
        $table->data[] = [(int)$r['row'], s($r['name']), ui::badge_html($badge, get_string(
            'import_' . $r['action'],
            'local_sellcourses'
        )), s($r['message'] ?? '')];
    }
    $key = $applied ? 'import_done' : 'import_checked';
    $type2 = $counts['error'] ? \core\output\notification::NOTIFY_WARNING : \core\output\notification::NOTIFY_SUCCESS;
    echo $OUTPUT->notification(get_string($key, 'local_sellcourses', (object)$counts), $type2, false);
    $buttons = ui::button(
        $url,
        $applied ? get_string('import_another', 'local_sellcourses') : get_string('cancel'),
        'secondary'
    );
    if (!$applied && ($counts['create'] + $counts['update']) > 0) {
        $buttons .= ' ' . ui::post_button(new moodle_url($url, ['action' => 'apply']), get_string(
            'import_apply',
            'local_sellcourses',
            $counts['create'] + $counts['update']
        ), 'primary', 'fa-file-import');
    }
    echo html_writer::div($buttons, 'd-flex gap-2 mb-4');
    echo html_writer::div(html_writer::table($table), 'lx-card p-0 lx-table-wrap');
}
echo ui::admin_end();
echo $OUTPUT->footer();
