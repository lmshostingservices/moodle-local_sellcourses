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
 * Checkout.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Public shop page; access is checked below (guest catalogue setting).
require(__DIR__ . '/../../config.php');

use local_sellcourses\form\checkout_form;
use local_sellcourses\local\cart;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\pricing;
use local_sellcourses\local\terms_manager;
use local_sellcourses\local\ui;
use local_sellcourses\local\users;

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/sellcourses/checkout.php'));
$PAGE->set_pagelayout('standard');

$loggedin = isloggedin() && !isguestuser();
if (!$loggedin && !get_config('local_sellcourses', 'guestcheckout')) {
    require_login();
}
if ($loggedin) {
    require_capability('local/sellcourses:purchase', $context);
}

$lines = cart::lines();
if (!$lines) {
    redirect(new moodle_url('/local/sellcourses/cart.php'));
}
foreach ($lines as $line) {
    if ($line->state === 'closed' || $line->available < $line->quantity) {
        redirect(
            new moodle_url('/local/sellcourses/cart.php'),
            get_string('error_cartchanged', 'local_sellcourses'),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }
}

$admin = $loggedin && has_capability('local/sellcourses:bookforothers', $context);
$companies = $loggedin ? order_manager::user_companies($USER->id) : [];
$customers = $admin ? $DB->get_records('local_sellcourses_customer', null, 'name') : [];
$terms = array_values(terms_manager::active('company') + terms_manager::active('student'));
$account = (int)get_config('local_sellcourses', 'paymentaccount');
$cardenabled = $account && $DB->get_field('payment_accounts', 'enabled', ['id' => $account]);

$form = new checkout_form($PAGE->url, [
    'lines' => $lines,
    'companies' => $companies,
    'customers' => $customers,
    'terms' => $terms,
    'admin' => $admin,
    'cardenabled' => $cardenabled,
]);

if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/sellcourses/cart.php'));
}
if ($data = $form->get_data()) {
    // The booker.
    if ($loggedin) {
        $booker = $USER;
    } else {
        [$booker] = users::find_or_create($data->email, $data->firstname, $data->lastname);
        complete_user_login($booker);
    }

    // The customer who pays.
    if ($data->bookingfor === 'customer' && $admin) {
        $customer = $customers[$data->customerid];
    } else if ($data->bookingfor === 'company') {
        if (!empty($data->companyid) && isset($companies[$data->companyid])) {
            $customer = $companies[$data->companyid];
        } else {
            $cid = order_manager::create_customer((object)['type' => 'company', 'name' => trim($data->companyname),
                'abn' => trim($data->abn ?? '') ?: null, 'billingemail' => $booker->email]);
            order_manager::link_user($cid, $booker->id, 'admin');
            $customer = $DB->get_record('local_sellcourses_customer', ['id' => $cid], '*', MUST_EXIST);
        }
    } else {
        $customer = order_manager::person_customer($booker);
    }

    // Price for the paying customer: their pricing group and the promo code in the cart.
    $lines = cart::lines($customer);

    $path = $data->paymentpath ?? 'card';
    $options = ['ponumber' => trim($data->ponumber ?? '') ?: null, 'attendees' => []];
    if ($path === 'complimentary' && $admin) {
        $options['complimentary'] = true;
        $path = order_manager::PATH_FREE;
    } else if ($path === 'external' && $admin) {
        $options['paymentref'] = trim($data->paymentref ?? '');
    } else if ($path === 'invoice' && !$admin && empty($customer->creditapproved)) {
        $path = order_manager::PATH_CARD;
    }
    if ($path === order_manager::PATH_CARD && !$cardenabled) {
        throw new moodle_exception('error_nocard', 'local_sellcourses');
    }
    foreach (array_values($lines) as $i => $line) {
        for ($j = 0; $j < $line->quantity; $j++) {
            $email = trim($data->{"att_{$i}_{$j}_email"} ?? '');
            if ($email !== '') {
                $options['attendees'][$i][$j] = [
                    'firstname' => $data->{"att_{$i}_{$j}_firstname"},
                    'lastname' => $data->{"att_{$i}_{$j}_lastname"},
                    'email' => $email,
                ];
            }
        }
    }
    $accepted = [];
    foreach ($form->required_terms($data->bookingfor, false) as $t) {
        if (!empty($data->{'terms_' . $t->id})) {
            $accepted[] = $t;
        }
    }
    $options['terms'] = $accepted;

    try {
        $order = order_manager::create($lines, $booker, $customer, $path, $options);
    } catch (moodle_exception $e) {
        redirect(
            new moodle_url('/local/sellcourses/cart.php'),
            $e->getMessage(),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }
    cart::clear();
    redirect(new moodle_url('/local/sellcourses/order.php', ['id' => $order->id]));
}

$PAGE->set_title(get_string('checkout', 'local_sellcourses'));
$PAGE->set_heading(format_string($SITE->fullname));
[$subtotal, $gst, $total] = pricing::totals($lines);
$discount = array_sum(array_map(fn($l) => (float)$l->discount, $lines));
$summary = [];
foreach ($lines as $line) {
    $summary[] = ['name' => format_string($line->product->name), 'dates' => ui::session_dates($line->session),
        'quantity' => $line->quantity, 'linetotal' => ui::money($line->linetotal)];
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/checkout', [
    'form' => $form->render(),
    'lines' => $summary,
    'totals' => ['subtotal' => ui::money($subtotal), 'gst' => ui::money($gst), 'total' => ui::money($total),
        'gstinclusive' => (bool)get_config('local_sellcourses', 'gstinclusive'),
        'discount' => $discount > 0 ? ui::money($discount) : '',
        'discountlabel' => get_string('promo_line', 'local_sellcourses', s(cart::promo_code()))],
]);
echo $OUTPUT->footer();
