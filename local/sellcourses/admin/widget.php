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
 * Website widget: embed code and a live preview.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\brands;
use local_sellcourses\local\ui;

$brand = optional_param('brand', '', PARAM_ALPHANUMEXT);
$limit = optional_param('limit', 4, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/widget.php'));
require_capability('local/sellcourses:manageproducts', context_system::instance());
$PAGE->set_title(get_string('widget', 'local_sellcourses'));

$enabled = (bool)get_config('local_sellcourses', 'feedenabled');
$scripturl = (new moodle_url('/local/sellcourses/widget/widget.js'))->out(false);
$attrs = 'src="' . $scripturl . '"';
if ($brand !== '') {
    $attrs .= ' data-brand="' . s($brand) . '"';
}
$attrs .= ' data-limit="' . max(1, min(20, $limit)) . '" data-title="' . s(get_string('widget_defaulttitle', 'local_sellcourses')) .
    '" async';
$snippet = '<script ' . $attrs . '></script>';
$feedurl = new moodle_url('/local/sellcourses/feed.php', $brand !== '' ? ['brand' => $brand] : []);

$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'local_sellcourses'], 'admin-feedenabled');
echo $OUTPUT->header();
echo ui::admin_start(
    'widget',
    get_string('nav_setup', 'local_sellcourses'),
    get_string('widget', 'local_sellcourses'),
    get_string('widget_lead', 'local_sellcourses'),
    ui::button($settingsurl, get_string('settings'), 'secondary', 'fa-gear')
);
if (!$enabled) {
    echo $OUTPUT->notification(get_string('widget_off', 'local_sellcourses'), \core\output\notification::NOTIFY_WARNING, false);
}

// Options.
$brandopts = '';
foreach (
    ['' => get_string('allbrands', 'local_sellcourses')] + array_column(array_map(fn($b) => ['k' => $b->shortname,
    'v' => format_string($b->name)], brands::all()), 'v', 'k') as $k => $v
) {
    $brandopts .= html_writer::tag('option', $v, ['value' => $k] + ($k === $brand ? ['selected' => 'selected'] : []));
}
$form = html_writer::start_tag('form', ['method' => 'get', 'class' => 'd-flex flex-wrap gap-3 align-items-end mb-4']);
if (brands::all()) {
    $form .= html_writer::div(html_writer::label(
        get_string('brand', 'local_sellcourses'),
        'wbrand',
        true,
        ['class' => 'form-label']
    ) .
        html_writer::tag('select', $brandopts, ['name' => 'brand', 'id' => 'wbrand', 'class' => 'form-select']));
}
$form .= html_writer::div(html_writer::label(
    get_string('widget_limit', 'local_sellcourses'),
    'wlimit',
    true,
    ['class' => 'form-label']
) . html_writer::empty_tag('input', ['type' => 'number', 'min' => 1, 'max' => 20, 'name' => 'limit',
    'id' => 'wlimit', 'value' => $limit, 'class' => 'form-control', 'style' => 'width: 7rem']));
$form .= html_writer::tag('button', get_string('widget_update', 'local_sellcourses'), ['type' => 'submit',
    'class' => 'mds-btn btn btn-secondary mds-btn--size-md']);
$form .= html_writer::end_tag('form');
echo $form;

echo html_writer::tag('h3', get_string('widget_embed', 'local_sellcourses'), ['class' => 'h6']);
echo html_writer::tag('p', get_string('widget_embed_help', 'local_sellcourses'), ['class' => 'text-muted small']);
echo html_writer::tag('pre', s($snippet), ['class' => 'lx-code mb-2', 'id' => 'lx-widget-code']);
echo html_writer::div(
    html_writer::link($feedurl, get_string('widget_feed', 'local_sellcourses'), ['target' => '_blank']),
    'small mb-4'
);

echo html_writer::tag('h3', get_string('preview'), ['class' => 'h6']);
if ($enabled) {
    $previewattrs = ['src' => $scripturl, 'data-limit' => max(1, min(20, $limit)), 'data-title' =>
        get_string('widget_defaulttitle', 'local_sellcourses')];
    if ($brand !== '') {
        $previewattrs['data-brand'] = $brand;
    }
    echo html_writer::div(html_writer::tag('script', '', $previewattrs), 'lx-card lx-widget-preview');
} else {
    echo html_writer::div(get_string('widget_off', 'local_sellcourses'), 'lx-card text-muted');
}
echo ui::admin_end();
echo $OUTPUT->footer();
