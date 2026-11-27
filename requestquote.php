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
 * Request a quote for private training.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\form\requestquote_form;
use local_sellcourses\local\notifier;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\quotes;
use local_sellcourses\local\ui;

$productid = required_param('productid', PARAM_INT);
require_login(null, false);
if (isguestuser()) {
    require_login(null, false, null, true, true);
}
$context = context_system::instance();
$product = $DB->get_record('local_sellcourses_product', ['id' => $productid, 'privateenabled' => 1], '*', MUST_EXIST);
$url = new moodle_url('/local/sellcourses/requestquote.php', ['productid' => $productid]);
$producturl = new moodle_url('/local/sellcourses/product.php', ['id' => $productid]);
$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('requestquote', 'local_sellcourses'));
$PAGE->set_heading(format_string($SITE->fullname));

$companies = order_manager::user_companies((int)$USER->id);
$form = new requestquote_form($url, ['product' => $product, 'companies' => $companies]);
if ($form->is_cancelled()) {
    redirect($producturl);
}
if ($data = $form->get_data()) {
    if (!empty($data->companyid) && isset($companies[$data->companyid])) {
        $customerid = (int)$data->companyid;
    } else {
        $customerid = order_manager::create_customer((object)['type' => 'company', 'name' => trim($data->companyname),
            'billingemail' => $USER->email]);
        order_manager::link_user($customerid, (int)$USER->id, 'admin');
    }
    $quote = quotes::request((object)[
        'productid' => $product->id, 'userid' => $USER->id, 'customerid' => $customerid,
        'participants' => (int)$data->participants, 'location' => $data->location,
        'preferreddates' => $data->preferreddates, 'notes' => $data->notes,
    ]);
    notifier::quote_requested($quote);
    redirect(new moodle_url('/local/sellcourses/mybookings.php'), get_string(
        'quoterequested',
        'local_sellcourses',
        $quote->reference
    ), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo html_writer::link($producturl, html_writer::tag('i', '', ['class' => 'fa fa-arrow-left me-1', 'aria-hidden' => 'true']) .
    format_string($product->name), ['class' => 'lx-eyebrow d-inline-block mb-2']);
echo html_writer::div(html_writer::div(html_writer::div(get_string('privatetraining', 'local_sellcourses'), 'lx-eyebrow') .
    html_writer::tag(
        'h2',
        get_string('requestquote_title', 'local_sellcourses', format_string($product->name)),
        ['class' => 'lx-title']
    ) .
    html_writer::tag('p', get_string('requestquote_lead', 'local_sellcourses'), ['class' => 'lx-lead mb-0'])), 'lx-hero');
$facts = [];
if ((float)$product->dayrate > 0) {
    $facts[] = get_string('fromdayrate', 'local_sellcourses', ui::money((float)$product->dayrate));
}
if ((float)$product->privateperhead > 0) {
    $facts[] = get_string('fromperhead', 'local_sellcourses', ui::money((float)$product->privateperhead));
}
if ((int)$product->minparticipants > 1) {
    $facts[] = get_string('minparticipantsn', 'local_sellcourses', (int)$product->minparticipants);
}
if ($facts) {
    echo html_writer::div(implode(' · ', $facts), 'lx-card lx-card--subtle mb-4 small');
}
echo html_writer::start_div('lx-card');
$form->display();
echo html_writer::end_div();
echo html_writer::end_div();
echo $OUTPUT->footer();
