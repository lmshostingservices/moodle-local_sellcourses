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
 * The waitlist for one session.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\capacity;
use local_sellcourses\local\ui;
use local_sellcourses\local\waitlist;

$sessionid = required_param('sessionid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/waitlist.php',
    ['sessionid' => $sessionid]
));
require_capability('local/sellcourses:manageorders', context_system::instance());
$session = $DB->get_record('local_sellcourses_session', ['id' => $sessionid], '*', MUST_EXIST);

if ($action !== '' && confirm_sesskey()) {
    if ($action === 'offer') {
        $n = waitlist::offer_freed([$sessionid]);
        redirect(
            $PAGE->url,
            get_string('waitlist_offersmade', 'local_sellcourses', $n),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } else if ($action === 'remove') {
        $entry = $DB->get_record('local_sellcourses_waitlist', ['id' => required_param('entryid', PARAM_INT),
            'sessionid' => $sessionid], '*', MUST_EXIST);
        waitlist::leave((int)$entry->id, (int)$entry->userid);
        redirect($PAGE->url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$title = get_string('waitlistfor', 'local_sellcourses', format_string($session->name));
$PAGE->set_title($title);
$products = $DB->get_records_menu('local_sellcourses_product', null, '', 'id, name');
$free = max(0, (int)$session->capacity - capacity::taken($sessionid) - waitlist::offered($sessionid));
$fmt = get_string('strftimedatetimeshort', 'langconfig');
$rows = [];
$pos = 0;
foreach (waitlist::queue($sessionid) as $e) {
    $pos++;
    $user = core_user::get_user($e->userid);
    $status = $e->status === 'offered' ? ui::badge_html('offered') . html_writer::span(get_string(
        'offeruntil',
        'local_sellcourses',
        userdate($e->offerexpires, $fmt)
    ), 'lx-sub') : ui::badge_html('waiting');
    $rows[] = ['cells' => [
        ['html' => (string)$pos, 'num' => true],
        ['html' => $user ? html_writer::tag('strong', fullname($user)) . html_writer::span(s($user->email), 'lx-sub') : '–'],
        ['html' => format_string($products[$e->productid] ?? '')],
        ['html' => (string)(int)$e->quantity, 'num' => true],
        ['html' => userdate($e->timecreated, $fmt)],
        ['html' => $status],
        ['html' => ui::post_button(
            new moodle_url($PAGE->url, ['action' => 'remove', 'entryid' => $e->id]),
            get_string('remove'),
            'ghost',
            '',
            'sm'
        ), 'num' => true],
    ]];
}
$cols = [];
foreach (['#', 'person', 'course', 'seats', 'joined', 'status', ''] as $c) {
    $cols[] = ['label' => in_array($c, ['#', '']) ? $c : ($c === 'status' ? get_string('status') :
        get_string('col_' . $c, 'local_sellcourses')), 'num' => in_array($c, ['#', 'seats', ''])];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('sessions'),
    'eyebrow' => userdate($session->timestart, get_string('strftimedaydatetime', 'langconfig')),
    'title' => $title,
    'lead' => get_string('waitlist_lead', 'local_sellcourses', (object)['free' => $free,
        'hours' => (int)get_config('local_sellcourses', 'waitlistofferhours')]),
    'actionshtml' => ui::button(new moodle_url('/local/sellcourses/admin/sessions.php'), get_string('back'), 'secondary') . ' ' .
        ($free > 0 && $rows ? ui::post_button(new moodle_url($PAGE->url, ['action' => 'offer']), get_string(
            'waitlist_offernow',
            'local_sellcourses'
        ), 'primary', 'fa-bell') : ''),
    'filters' => '',
    'columns' => $cols,
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('waitlist_empty', 'local_sellcourses'), 'emptyicon' => 'fa-user-clock',
]);
echo $OUTPUT->footer();
