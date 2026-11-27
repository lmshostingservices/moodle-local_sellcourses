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
 * Promo codes.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\promo;
use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/promos.php'));
$context = context_system::instance();
require_capability('local/sellcourses:manageproducts', $context);
$PAGE->set_title(get_string('nav_promos', 'local_sellcourses'));

$stats = $DB->get_records_sql("SELECT promoid, COALESCE(SUM(discount), 0) AS discount, COALESCE(SUM(total), 0) AS revenue
                                 FROM {local_sellcourses_order}
                                WHERE promoid > 0 AND status IN ('confirmed', 'paid')
                             GROUP BY promoid");
$products = $DB->get_records_menu('local_sellcourses_product', null, '', 'id, name');
$rows = [];
$now = time();
foreach ($DB->get_records('local_sellcourses_promo', null, 'active DESC, code') as $p) {
    $live = $p->active && (!$p->validto || $p->validto > $now) && (!$p->maxuses || $p->uses < $p->maxuses);
    $scope = [];
    foreach (array_filter(explode(',', (string)$p->productids)) as $pid) {
        $scope[] = format_string($products[$pid] ?? '');
    }
    $window = ($p->validfrom ? userdate($p->validfrom, get_string('strftimedate', 'langconfig')) : '') . ' – ' .
        ($p->validto ? userdate($p->validto, get_string('strftimedate', 'langconfig')) : get_string('noend', 'local_sellcourses'));
    $s = $stats[$p->id] ?? null;
    $rows[] = ['cells' => [
        ['html' => html_writer::tag('code', s($p->code), ['class' => 'lx-code']) . html_writer::span(s($p->description), 'lx-sub')],
        ['html' => s(promo::describe($p)) . html_writer::span($scope ? implode(', ', $scope) :
            get_string('allproducts', 'local_sellcourses'), 'lx-sub')],
        ['html' => s($window)],
        ['html' => $p->uses . ($p->maxuses ? ' / ' . $p->maxuses : ''), 'num' => true],
        ['html' => ui::money((float)($s->revenue ?? 0)) . html_writer::span(get_string(
            'discountgiven',
            'local_sellcourses',
            ui::money((float)($s->discount ?? 0))
        ), 'lx-sub'), 'num' => true],
        ['html' => ui::badge_html($live ? 'active' : 'inactive')],
        ['html' => ui::button(
            new moodle_url('/local/sellcourses/admin/promo_edit.php', ['id' => $p->id]),
            get_string('edit'),
            'ghost',
            '',
            'sm'
        ), 'num' => true],
    ]];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('promos'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_promos', 'local_sellcourses'),
    'lead' => get_string('promos_lead', 'local_sellcourses'),
    'addurl' => (new moodle_url('/local/sellcourses/admin/promo_edit.php'))->out(false),
    'addlabel' => get_string('addpromo', 'local_sellcourses'),
    'columns' => [['label' => get_string('promocode', 'local_sellcourses')], ['label' => get_string(
        'discount',
        'local_sellcourses'
    )],
        ['label' => get_string('validdates', 'local_sellcourses')], ['label' => get_string(
            'uses',
            'local_sellcourses'
        ), 'num' => true],
        ['label' => get_string('revenue', 'local_sellcourses'), 'num' => true], ['label' => get_string('status')],
        ['label' => '', 'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_promos', 'local_sellcourses'), 'emptyicon' => 'fa-ticket',
    'emptydesc' => get_string('promos_lead', 'local_sellcourses'),
]);
echo $OUTPUT->footer();
