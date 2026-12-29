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
 * Setup hub: venues, brands, pricing groups, documents, Xero, import and widget.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\ui;
use local_sellcourses\local\xero;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/options.php'));
$context = context_system::instance();
require_capability('local/sellcourses:manageproducts', $context);
$PAGE->set_title(get_string('nav_setup', 'local_sellcourses'));

$count = fn($table) => $DB->count_records('local_sellcourses_' . $table);
$tiles = [
    ['url' => '/local/sellcourses/admin/venues.php', 'icon' => 'fa-location-dot', 'key' => 'venues',
        'meta' => get_string('ncount', 'local_sellcourses', $count('venue'))],
    ['url' => '/local/sellcourses/admin/brands.php', 'icon' => 'fa-palette', 'key' => 'brands',
        'meta' => get_string('ncount', 'local_sellcourses', $count('brand'))],
    ['url' => '/local/sellcourses/admin/pricegroups.php', 'icon' => 'fa-tags', 'key' => 'pricegroups',
        'meta' => get_string('ncount', 'local_sellcourses', $count('pricegroup'))],
    ['url' => '/local/sellcourses/admin/terms.php', 'icon' => 'fa-file-signature', 'key' => 'terms',
        'meta' => get_string('ncount', 'local_sellcourses', $count('terms'))],
    ['url' => '/local/sellcourses/admin/xero.php', 'icon' => 'fa-arrows-rotate', 'key' => 'xero',
        'meta' => xero::connected() ? get_string(
            'xero_connectedto',
            'local_sellcourses',
            format_string((string)get_config('local_sellcourses', 'xerotenantname'))
        ) : get_string(
            'xero_notconnected',
            'local_sellcourses'
        )],
    ['url' => '/local/sellcourses/admin/import.php', 'icon' => 'fa-file-csv', 'key' => 'import', 'meta' => ''],
    ['url' => '/local/sellcourses/admin/widget.php', 'icon' => 'fa-code', 'key' => 'widget', 'meta' => ''],
    ['url' => '/admin/settings.php?section=local_sellcourses', 'icon' => 'fa-sliders', 'key' => 'settings', 'meta' => ''],
];
$out = [];
foreach ($tiles as $t) {
    $out[] = ['url' => (new moodle_url($t['url']))->out(false), 'icon' => $t['icon'],
        'title' => get_string('setup_' . $t['key'], 'local_sellcourses'),
        'desc' => get_string('setup_' . $t['key'] . '_desc', 'local_sellcourses'), 'meta' => $t['meta']];
}
echo $OUTPUT->header();
echo ui::admin_start(
    'setup',
    get_string('pluginname', 'local_sellcourses'),
    get_string('nav_setup', 'local_sellcourses'),
    get_string('setup_lead', 'local_sellcourses')
);
echo $OUTPUT->render_from_template('local_sellcourses/tiles', ['tiles' => $out]);
echo ui::admin_end();
echo $OUTPUT->footer();
