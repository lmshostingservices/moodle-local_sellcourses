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
 * Join, leave or claim a seat from a session waitlist.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_sellcourses\local\capacity;
use local_sellcourses\local\cart;
use local_sellcourses\local\waitlist;

$action = optional_param('action', 'claim', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);
$token = optional_param('token', '', PARAM_ALPHANUM);
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/sellcourses/waitlist.php'));
require_login(null, false);
if (isguestuser()) {
    require_login(null, false, null, true, true);
}

if ($action === 'join') {
    require_sesskey();
    $sessionid = required_param('sessionid', PARAM_INT);
    $productid = required_param('productid', PARAM_INT);
    $qty = max(1, min(cart::MAX_QTY, required_param('qty', PARAM_INT)));
    $offer = $DB->get_record('local_sellcourses_offer', ['sessionid' => $sessionid, 'productid' => $productid], '*', MUST_EXIST);
    $session = $DB->get_record('local_sellcourses_session', ['id' => $offer->sessionid, 'private' => 0], '*', MUST_EXIST);
    if ($session->status !== 'scheduled' || $session->timestart < time()) {
        throw new moodle_exception('error_notavailable', 'local_sellcourses');
    }
    waitlist::join($sessionid, $productid, (int)$USER->id, $qty);
    redirect(
        new moodle_url('/local/sellcourses/product.php', ['id' => $productid], 'session-' . $sessionid),
        get_string('waitlist_joined', 'local_sellcourses'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

if ($action === 'leave') {
    require_sesskey();
    $entry = $DB->get_record(
        'local_sellcourses_waitlist',
        ['id' => required_param('id', PARAM_INT), 'userid' => $USER->id],
        '*',
        MUST_EXIST
    );
    waitlist::leave((int)$entry->id, (int)$USER->id);
    $return = optional_param('returnurl', '', PARAM_LOCALURL);
    redirect(
        $return ?: new moodle_url('/local/sellcourses/product.php', ['id' => $entry->productid]),
        get_string('waitlist_left', 'local_sellcourses'),
        null,
        \core\output\notification::NOTIFY_INFO
    );
}

// Claim an offered seat: from the email link (token) or the product page (id).
$params = $token !== '' ? ['token' => $token] : ['id' => $id];
$entry = $DB->get_record('local_sellcourses_waitlist', $params + ['userid' => $USER->id]);
if (!$entry || $entry->status !== 'offered' || $entry->offerexpires < time()) {
    redirect(
        new moodle_url('/local/sellcourses/mybookings.php'),
        get_string('waitlist_offergone', 'local_sellcourses'),
        null,
        \core\output\notification::NOTIFY_WARNING
    );
}
$offer = $DB->get_record(
    'local_sellcourses_offer',
    ['sessionid' => $entry->sessionid, 'productid' => $entry->productid],
    '*',
    MUST_EXIST
);
$session = $DB->get_record('local_sellcourses_session', ['id' => $entry->sessionid], '*', MUST_EXIST);
if (capacity::available($session) < $entry->quantity) {
    redirect(
        new moodle_url('/local/sellcourses/mybookings.php'),
        get_string('waitlist_offergone', 'local_sellcourses'),
        null,
        \core\output\notification::NOTIFY_WARNING
    );
}
cart::add((int)$offer->id, (int)$entry->quantity);
redirect(
    new moodle_url('/local/sellcourses/cart.php'),
    get_string(
        'waitlist_claimed',
        'local_sellcourses',
        userdate($entry->offerexpires, get_string('strftimedatetimeshort', 'langconfig'))
    ),
    null,
    \core\output\notification::NOTIFY_SUCCESS
);
