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
 * Shopping cart.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Public shop page; access is checked below (guest catalogue setting).
require(__DIR__ . '/../../config.php');

use local_sellcourses\local\cart;
use local_sellcourses\local\pricing;
use local_sellcourses\local\promo;
use local_sellcourses\local\ui;

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/sellcourses/cart.php'));
$PAGE->set_pagelayout('standard');
if (!get_config('local_sellcourses', 'guestcatalogue')) {
    require_login();
}

$action = optional_param('action', '', PARAM_ALPHA);
if ($action === 'update' && confirm_sesskey()) {
    $remove = optional_param('remove', 0, PARAM_INT);
    $qtys = optional_param_array('qty', [], PARAM_INT);
    foreach ($qtys as $offerid => $qty) {
        cart::set((int)$offerid, (int)$qty);
    }
    if ($remove) {
        cart::set($remove, 0);
    }
    redirect($PAGE->url);
}
if ($action === 'promo' && confirm_sesskey()) {
    $code = core_text::strtoupper(trim(optional_param('code', '', PARAM_ALPHANUMEXT)));
    $found = $code !== '' ? promo::find($code) : null;
    if (!$found) {
        redirect($PAGE->url, get_string('promo_notfound', 'local_sellcourses'), null, \core\output\notification::NOTIFY_ERROR);
    }
    $problem = promo::problem($found, cart::lines(null, false));
    if ($problem !== null) {
        redirect(
            $PAGE->url,
            get_string($problem, 'local_sellcourses', (int)$found->minseats),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }
    cart::set_promo_code($code);
    redirect(
        $PAGE->url,
        get_string('promo_applied', 'local_sellcourses', promo::describe($found)),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}
if ($action === 'removepromo' && confirm_sesskey()) {
    cart::set_promo_code('');
    redirect($PAGE->url);
}

$PAGE->set_title(get_string('cart_title', 'local_sellcourses'));
$PAGE->set_heading(format_string($SITE->fullname));

$lines = cart::lines();
[$subtotal, $gst, $total] = pricing::totals($lines);
$discount = array_sum(array_map(fn($l) => (float)$l->discount, $lines));
$promocode = cart::promo_code();
$promonote = '';
if ($promocode !== '' && $lines && $discount <= 0) {
    $p = promo::find($promocode);
    $problem = $p ? promo::problem($p, cart::lines(null, false)) : 'promo_notfound';
    $promonote = $problem ? get_string($problem, 'local_sellcourses', $p ? (int)$p->minseats : 0) : '';
}
$venues = $DB->get_records_menu('local_sellcourses_venue', null, '', 'id, name');
$out = [];
foreach ($lines as $line) {
    $warning = '';
    if ($line->state === 'closed') {
        $warning = get_string('status_closed', 'local_sellcourses');
    } else if ($line->available < $line->quantity) {
        $warning = get_string('onlyleft', 'local_sellcourses', $line->available);
    }
    $out[] = [
        'name' => format_string($line->product->name),
        'dates' => ui::session_dates($line->session),
        'venue' => !empty($venues[$line->session->venueid]) ? format_string($venues[$line->session->venueid]) : '',
        'quantity' => $line->quantity,
        'unit' => ui::money($line->unitprice),
        'was' => $line->unitprice < $line->listprice - 0.004 ? ui::money($line->listprice) : '',
        'reason' => $line->pricereason ? ui::badge($line->pricereason === 'lastminute' ? 'lastminute' : 'group') : null,
        'linetotal' => ui::money($line->linetotal),
        'offerid' => $line->offerid,
        'warning' => $warning,
    ];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/cart', [
    'nav' => ui::public_nav('cart'),
    'haslines' => !empty($out),
    'lines' => $out,
    'seats' => cart::count(),
    'actionurl' => $PAGE->url->out(false),
    'sesskey' => sesskey(),
    'checkouturl' => (new moodle_url('/local/sellcourses/checkout.php'))->out(false),
    'catalogueurl' => (new moodle_url('/local/sellcourses/index.php'))->out(false),
    'holdminutes' => (int)get_config('local_sellcourses', 'holdminutes'),
    'totals' => [
        'subtotal' => ui::money($subtotal), 'gst' => ui::money($gst), 'total' => ui::money($total),
        'gstinclusive' => (bool)get_config('local_sellcourses', 'gstinclusive'),
        'discount' => $discount > 0 ? ui::money($discount) : '',
        'discountlabel' => get_string('promo_line', 'local_sellcourses', s($promocode)),
    ],
    'promocode' => $promocode,
    'promoactive' => $discount > 0,
    'promonote' => $promonote,
]);
echo $OUTPUT->footer();
