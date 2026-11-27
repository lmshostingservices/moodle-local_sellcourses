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
 * An invited attendee completes their registration.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Public shop page; access is checked below (guest catalogue setting).
require(__DIR__ . '/../../config.php');

use local_sellcourses\form\invite_form;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\terms_manager;
use local_sellcourses\local\users;

$token = required_param('token', PARAM_ALPHANUM);
$context = context_system::instance();
$PAGE->set_context($context);
// The token is the invitee's key, so visitors without an account can register. Signed-in users get the usual checks.
if (isloggedin() && !isguestuser()) {
    require_login(null, false);
}
$PAGE->set_url(new moodle_url('/local/sellcourses/invite.php', ['token' => $token]));
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('invite_title', 'local_sellcourses'));
$PAGE->set_heading(format_string($SITE->fullname));

$invite = $DB->get_record('local_sellcourses_invite', ['token' => $token, 'status' => 'pending']);
if (!$invite || $invite->expires < time()) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('invite_invalid', 'local_sellcourses'), 'error');
    echo $OUTPUT->footer();
    die();
}
$seat = $DB->get_record('local_sellcourses_seat', ['id' => $invite->seatid], '*', MUST_EXIST);
$order = $DB->get_record('local_sellcourses_order', ['id' => $seat->orderid], '*', MUST_EXIST);
$product = $DB->get_record('local_sellcourses_product', ['id' => $seat->productid], '*', MUST_EXIST);
$terms = terms_manager::active('student');

$form = new invite_form($PAGE->url, ['terms' => $terms, 'email' => $invite->email]);
$form->set_data(['token' => $token, 'firstname' => $invite->firstname, 'lastname' => $invite->lastname]);
if ($data = $form->get_data()) {
    [$user] = users::find_or_create($invite->email, $data->firstname, $data->lastname);
    $accepted = array_filter($terms, fn($t) => !empty($data->{'terms_' . $t->id}));
    terms_manager::record($accepted, (int)$user->id, (int)$order->customerid, (int)$order->id);
    order_manager::assign_seat((int)$seat->id, (int)$user->id);
    $DB->set_field('local_sellcourses_invite', 'status', 'accepted', ['id' => $invite->id]);
    $target = isloggedin() && !isguestuser() ? new moodle_url('/my/courses.php') : new moodle_url('/login/index.php');
    redirect($target, get_string('invite_done', 'local_sellcourses'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo html_writer::div(
    html_writer::div(get_string('invite_eyebrow', 'local_sellcourses'), 'lx-eyebrow') .
    html_writer::tag('h2', format_string($product->name), ['class' => 'lx-title']) .
    html_writer::tag('p', get_string('invite_lead', 'local_sellcourses'), ['class' => 'lx-lead']),
    'lx-hero'
);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
