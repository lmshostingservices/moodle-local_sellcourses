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
 * Commercial reports: revenue, seats, room fill, customers, brands, promo codes and discounts.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/csvlib.class.php');

use local_sellcourses\local\reports;
use local_sellcourses\local\ui;

$period = optional_param('period', '12m', PARAM_ALPHANUM);
$download = optional_param('download', '', PARAM_ALPHA);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/reports.php',
    ['period' => $period]
));
require_capability('local/sellcourses:viewreports', context_system::instance());
$PAGE->set_title(get_string('nav_reports', 'local_sellcourses'));

// Periods: whole months, plus the Australian financial year (1 July to 30 June).
$now = time();
$monthstart = make_timestamp((int)date('Y', $now), (int)date('n', $now), 1);
$to = strtotime('+1 month', $monthstart);
if ($period === 'month') {
    $from = $monthstart;
} else if ($period === '3m') {
    $from = strtotime('-2 months', $monthstart);
} else if ($period === 'fy') {
    $year = (int)date('n', $now) >= 7 ? (int)date('Y', $now) : (int)date('Y', $now) - 1;
    $from = make_timestamp($year, 7, 1);
    $to = make_timestamp($year + 1, 7, 1);
} else {
    $period = '12m';
    $from = strtotime('-11 months', $monthstart);
}

$products = $DB->get_records_menu('local_sellcourses_product', null, '', 'id, name');
$customers = $DB->get_records_menu('local_sellcourses_customer', null, '', 'id, name');
$brands = $DB->get_records_menu('local_sellcourses_brand', null, '', 'id, name');
$venues = $DB->get_records_menu('local_sellcourses_venue', null, '', 'id, name');
$promocodes = $DB->get_records_menu('local_sellcourses_promo', null, '', 'id, code');

/**
 * Rows for a grouped report.
 *
 * @param array $data
 * @param array $names
 * @param string $none label for id 0
 * @return array
 */
function local_sellcourses_report_rows(array $data, array $names, string $none): array {
    $rows = [];
    foreach ($data as $id => $d) {
        $rows[] = ['name' => $id ? format_string($names[$id] ?? '#' . $id) : $none] + $d;
    }
    return $rows;
}

$byproduct = local_sellcourses_report_rows(reports::grouped($from, $to, 'productid'), $products, '–');
$bycustomer = local_sellcourses_report_rows(
    reports::grouped($from, $to, 'customerid'),
    $customers,
    get_string('individuals', 'local_sellcourses')
);
$bybrand = $brands ? local_sellcourses_report_rows(
    reports::grouped($from, $to, 'brandid'),
    $brands,
    get_string('mainbrand', 'local_sellcourses')
) : [];

if ($download !== '') {
    $sets = ['products' => $byproduct, 'customers' => $bycustomer, 'brands' => $bybrand];
    if (!isset($sets[$download])) {
        throw new moodle_exception('invalidparameter');
    }
    $csv = new csv_export_writer();
    $csv->set_filename('sellcourses-' . $download . '-' . userdate($from, '%Y%m%d'));
    $csv->add_data([get_string('name'), get_string('col_seats', 'local_sellcourses'), get_string(
        'col_orders',
        'local_sellcourses'
    ), get_string('col_revenue', 'local_sellcourses')]);
    foreach ($sets[$download] as $r) {
        $csv->add_data([$r['name'], $r['seats'], $r['orders'], format_float($r['revenue'], 2, false)]);
    }
    $csv->download_file();
}

$months = reports::by_month($from, $to);
$revenue = array_sum(array_column($months, 'revenue'));
$seats = array_sum(array_column($months, 'seats'));
$fill = reports::fill_by_venue($from, $to);
$cap = array_sum(array_column($fill, 'capacity'));
$taken = array_sum(array_column($fill, 'taken'));
[$dseats, $dlist, $dcharged] = reports::discounts($from, $to);

/**
 * A bar list: name, value label and a bar scaled to the largest value.
 *
 * @param array $items each with name, value, label, sub
 * @return string HTML
 */
function local_sellcourses_bars(array $items): string {
    if (!$items) {
        return html_writer::div(get_string('nodatayet', 'local_sellcourses'), 'text-muted');
    }
    $max = max(array_column($items, 'value')) ?: 1;
    $html = '';
    foreach ($items as $i) {
        $pct = round(100 * $i['value'] / $max, 1);
        $html .= html_writer::div(
            html_writer::div(
                html_writer::span($i['name'], 'lx-bar__name') . html_writer::span($i['label'], 'lx-bar__value'),
                'lx-bar__head'
            ) .
            html_writer::div(html_writer::div('', 'lx-bar__fill', ['style' => "width: {$pct}%"]), 'lx-bar__track') .
            (!empty($i['sub']) ? html_writer::div($i['sub'], 'lx-bar__sub') : ''),
            'lx-bar'
        );
    }
    return html_writer::div($html, 'lx-bars');
}

/**
 * A titled card with optional CSV link.
 *
 * @param string $title
 * @param string $body
 * @param moodle_url|null $csv
 * @return string
 */
function local_sellcourses_report_card(string $title, string $body, ?moodle_url $csv = null): string {
    $head = html_writer::tag('h3', $title, ['class' => 'h6 mb-0']);
    if ($csv) {
        $head .= ui::button($csv, get_string('downloadcsv', 'local_sellcourses'), 'ghost', 'fa-download', 'sm');
    }
    return html_writer::div(
        html_writer::div($head, 'd-flex align-items-center justify-content-between mb-3') . $body,
        'lx-card'
    );
}

$monthbars = '';
$maxmonth = max(array_column($months, 'revenue') ?: [0]) ?: 1;
foreach ($months as $m) {
    $h = round(100 * $m['revenue'] / $maxmonth, 1);
    $monthbars .= html_writer::div(
        html_writer::div(html_writer::div('', 'lx-col__fill', ['style' => "height: {$h}%",
            'title' => $m['label'] . ': ' . ui::money($m['revenue'])]), 'lx-col__track') .
        html_writer::div(s($m['label']), 'lx-col__label'),
        'lx-col'
    );
}

$baseurl = new moodle_url('/local/sellcourses/admin/reports.php', ['period' => $period]);
$topn = function (array $rows, int $n = 8): array {
    $out = [];
    foreach (array_slice($rows, 0, $n) as $r) {
        $out[] = ['name' => $r['name'], 'value' => $r['revenue'], 'label' => ui::money($r['revenue']),
            'sub' => get_string('seatsorders', 'local_sellcourses', (object)$r)];
    }
    return $out;
};
$fillitems = [];
foreach ($fill as $vid => $f) {
    $pct = $f['capacity'] ? round(100 * $f['taken'] / $f['capacity']) : 0;
    $fillitems[] = ['name' => $vid ? format_string($venues[$vid] ?? '') : get_string('atclientsite', 'local_sellcourses'),
        'value' => $pct, 'label' => $pct . '%', 'sub' => get_string('fillsub', 'local_sellcourses', (object)$f)];
}
usort($fillitems, fn($a, $b) => $b['value'] <=> $a['value']);
$promoitems = [];
foreach (reports::promos($from, $to) as $p) {
    $promoitems[] = ['name' => s($promocodes[$p->promoid] ?? '#' . $p->promoid), 'value' => (float)$p->revenue,
        'label' => ui::money((float)$p->revenue), 'sub' => get_string(
            'promosub',
            'local_sellcourses',
            (object)['orders' => (int)$p->orders, 'discount' => ui::money((float)$p->discount)]
        )];
}

echo $OUTPUT->header();
$pills = ui::filter_pills(new moodle_url('/local/sellcourses/admin/reports.php'), 'period', [
    'month' => get_string('period_month', 'local_sellcourses'), '3m' => get_string('period_3m', 'local_sellcourses'),
    '12m' => get_string('period_12m', 'local_sellcourses'), 'fy' => get_string('period_fy', 'local_sellcourses')], $period);
echo ui::admin_start(
    'reports',
    get_string('pluginname', 'local_sellcourses'),
    get_string('nav_reports', 'local_sellcourses'),
    get_string('reports_lead', 'local_sellcourses')
);
echo html_writer::div($pills, 'mb-4');
$kpis = [
    [get_string('kpi_revenue', 'local_sellcourses'), ui::money($revenue), get_string('kpi_revenue_note', 'local_sellcourses')],
    [get_string('kpi_seats', 'local_sellcourses'), (string)$seats, $seats ? get_string(
        'kpi_avgprice',
        'local_sellcourses',
        ui::money($revenue / $seats)
    ) : ''],
    [get_string('kpi_fill', 'local_sellcourses'), ($cap ? round(100 * $taken / $cap) : 0) . '%',
        get_string('kpi_fill_note', 'local_sellcourses', (object)['taken' => $taken, 'capacity' => $cap])],
    [get_string('kpi_discounts', 'local_sellcourses'), ui::money(max(0, $dlist - $dcharged)),
        get_string('kpi_discounts_note', 'local_sellcourses', $dseats)],
];
$k = '';
foreach ($kpis as [$label, $value, $note]) {
    $k .= html_writer::div(html_writer::div($label, 'lx-stat-label') . html_writer::div($value, 'lx-stat') .
        html_writer::div($note, 'lx-stat-note'), 'lx-card');
}
echo html_writer::div($k, 'lx-grid lx-grid--4 mb-4');
echo html_writer::div(local_sellcourses_report_card(
    get_string('report_bymonth', 'local_sellcourses'),
    html_writer::div($monthbars, 'lx-cols')
), 'mb-4');
$cards = local_sellcourses_report_card(
    get_string('report_byproduct', 'local_sellcourses'),
    local_sellcourses_bars($topn($byproduct)),
    new moodle_url($baseurl, ['download' => 'products'])
);
$cards .= local_sellcourses_report_card(
    get_string('report_bycustomer', 'local_sellcourses'),
    local_sellcourses_bars($topn($bycustomer)),
    new moodle_url($baseurl, ['download' => 'customers'])
);
$cards .= local_sellcourses_report_card(get_string('report_fill', 'local_sellcourses'), local_sellcourses_bars($fillitems));
$cards .= local_sellcourses_report_card(get_string('report_promos', 'local_sellcourses'), local_sellcourses_bars($promoitems));
if ($bybrand) {
    $cards .= local_sellcourses_report_card(
        get_string('report_bybrand', 'local_sellcourses'),
        local_sellcourses_bars($topn($bybrand)),
        new moodle_url($baseurl, ['download' => 'brands'])
    );
}
echo html_writer::div($cards, 'lx-grid lx-grid--2');
echo ui::admin_end();
echo $OUTPUT->footer();
