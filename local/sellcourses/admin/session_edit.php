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
 * Add or edit a session and the products sold into it.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\form\session_form;
use local_sellcourses\local\ui;

$id = optional_param('id', 0, PARAM_INT);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url(
    '/local/sellcourses/admin/session_edit.php',
    ['id' => $id]
));
$context = context_system::instance();
require_capability('local/sellcourses:manageproducts', $context);
$returnurl = new moodle_url('/local/sellcourses/admin/sessions.php');

$form = new session_form($PAGE->url);
if ($id) {
    $session = $DB->get_record('local_sellcourses_session', ['id' => $id], '*', MUST_EXIST);
    $data = (array)$session;
    foreach ($DB->get_records('local_sellcourses_offer', ['sessionid' => $id]) as $offer) {
        $data['offer_' . $offer->productid] = 1;
        $data['offerprice_' . $offer->productid] = $offer->price !== null ? format_float($offer->price, 2, false) : '';
    }
    $form->set_data($data);
} else {
    $start = usergetmidnight(time() + 7 * DAYSECS) + 9 * HOURSECS;
    $form->set_data(['timestart' => $start, 'timeend' => $start + 4 * HOURSECS, 'capacity' => 20, 'cutoffhours' => 24]);
}

if ($form->is_cancelled()) {
    redirect($returnurl);
}
if ($data = $form->get_data()) {
    $now = time();
    $record = (object)[
        'name' => $data->name,
        'venueid' => $data->venueid ?: null,
        'timestart' => $data->timestart,
        'timeend' => $data->timeend,
        'capacity' => $data->capacity,
        'minseats' => (int)$data->minseats,
        'bookopen' => (int)($data->bookopen ?? 0),
        'bookclose' => (int)($data->bookclose ?? 0),
        'cutoffhours' => max(0, (int)$data->cutoffhours),
        'private' => (int)$data->private,
        'status' => $data->status,
        'notes' => $data->notes,
        'lmdays' => max(0, (int)$data->lmdays),
        'lmpct' => min(90, max(0, round((float)$data->lmpct, 2))),
        'timemodified' => $now,
    ];
    $transaction = $DB->start_delegated_transaction();
    if ($id) {
        $record->id = $id;
        $DB->update_record('local_sellcourses_session', $record);
    } else {
        $record->timecreated = $now;
        $id = $DB->insert_record('local_sellcourses_session', $record);
    }
    $existing = $DB->get_records('local_sellcourses_offer', ['sessionid' => $id], '', 'productid, id, price');
    foreach ($DB->get_records('local_sellcourses_product', null, '', 'id') as $p) {
        $wanted = !empty($data->{'offer_' . $p->id});
        $price = trim((string)($data->{'offerprice_' . $p->id} ?? ''));
        $price = $price === '' ? null : round((float)unformat_float($price), 2);
        if ($wanted && isset($existing[$p->id])) {
            $DB->set_field('local_sellcourses_offer', 'price', $price, ['id' => $existing[$p->id]->id]);
        } else if ($wanted) {
            $DB->insert_record('local_sellcourses_offer', (object)['sessionid' => $id, 'productid' => $p->id, 'price' => $price]);
        } else if (isset($existing[$p->id])) {
            // Keep offers that already have seats so history stays intact; remove unused ones.
            if (!$DB->record_exists('local_sellcourses_orderline', ['offerid' => $existing[$p->id]->id])) {
                $DB->delete_records('local_sellcourses_offer', ['id' => $existing[$p->id]->id]);
            }
        }
    }
    $transaction->allow_commit();
    \local_sellcourses\local\waitlist::offer_freed([(int)$id]);
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$PAGE->set_title(get_string($id ? 'editsession' : 'addsession', 'local_sellcourses'));
echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses');
echo $OUTPUT->render_from_template('local_sellcourses/nav', ui::admin_nav('sessions'));
echo html_writer::div(html_writer::div(get_string('nav_sessions', 'local_sellcourses'), 'lx-eyebrow') .
    html_writer::tag('h2', get_string($id ? 'editsession' : 'addsession', 'local_sellcourses'), ['class' => 'lx-title']) .
    html_writer::tag('p', get_string('session_lead', 'local_sellcourses'), ['class' => 'lx-lead']), 'lx-hero');
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
