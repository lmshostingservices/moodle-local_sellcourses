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
 * Public catalogue.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Public shop page; access is checked below (guest catalogue setting).
require(__DIR__ . '/../../config.php');

use local_sellcourses\local\brands;
use local_sellcourses\local\catalogue;
use local_sellcourses\local\ui;

$brandname = optional_param('brand', '', PARAM_ALPHANUMEXT);
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/sellcourses/index.php', $brandname !== '' ? ['brand' => $brandname] : []));
$PAGE->set_pagelayout('standard');
if (!get_config('local_sellcourses', 'guestcatalogue')) {
    require_login();
}
$allbrands = brands::all();
$brand = brands::by_shortname($brandname);
$title = $brand ? format_string($brand->name) : ui::catalogue_title();
$PAGE->set_title($title);
$PAGE->set_heading(format_string($SITE->fullname));

$icons = ['facetoface' => 'fa-people-group', 'blended' => 'fa-laptop-medical', 'online' => 'fa-laptop'];
$products = [];
foreach (catalogue::products($brand ? (int)$brand->id : null) as $p) {
    $open = catalogue::sessions($p);
    $next = reset($open);
    $deal = false;
    foreach ($open as $row) {
        $deal = $deal || $row->price->reason === 'lastminute';
    }
    $products[] = [
        'name' => format_string($p->name),
        'code' => s($p->code),
        'summary' => shorten_text(html_to_text(format_text($p->summary, $p->summaryformat), 0, false), 110),
        'url' => (new moodle_url('/local/sellcourses/product.php', ['id' => $p->id]))->out(false),
        'price' => ui::money((float)$p->price),
        'delivery' => get_string('delivery_' . $p->delivery, 'local_sellcourses'),
        'duration' => format_string($p->duration),
        'icon' => $icons[$p->delivery] ?? 'fa-graduation-cap',
        'nextdate' => $next ? userdate($next->session->timestart, get_string('strftimedaydate', 'langconfig')) : '',
        'sessions' => count($open),
        'deal' => $deal,
        'private' => (bool)$p->privateenabled,
    ];
}
$brandpills = [];
if ($allbrands && !$brand) {
    $brandpills[] = ['label' => get_string('allbrands', 'local_sellcourses'),
        'url' => (new moodle_url('/local/sellcourses/index.php'))
        ->out(false), 'selected' => true];
    foreach ($allbrands as $b) {
        $brandpills[] = ['label' => format_string($b->name), 'url' => (new moodle_url(
            '/local/sellcourses/index.php',
            ['brand' => $b->shortname]
        ))->out(false), 'selected' => false];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/catalogue', [
    'title' => $title,
    'nav' => ui::public_nav('catalogue'),
    'brands' => $brandpills ? ['items' => $brandpills, 'sub' => true] : null,
    'accent' => $brand ? brands::safe_colour((string)$brand->colour) : '',
    'logourl' => $brand ? clean_param((string)$brand->logourl, PARAM_URL) : '',
    'products' => $products,
    'hasproducts' => !empty($products),
]);
echo $OUTPUT->footer();
