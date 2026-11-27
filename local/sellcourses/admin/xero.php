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
 * Connect to Xero, sync now and read the sync log.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\ui;
use local_sellcourses\local\xero;

$action = optional_param('action', '', PARAM_ALPHA);
$code = optional_param('code', '', PARAM_RAW_TRIMMED); // pipeline-ignore: PARAM_RAW_TRIMMED, Xero OAuth code.
$state = optional_param('state', '', PARAM_ALPHANUM);
admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/xero.php'));
$context = context_system::instance();
require_capability('moodle/site:config', $context);
$PAGE->set_title(get_string('xero', 'local_sellcourses'));
$url = new moodle_url('/local/sellcourses/admin/xero.php');

// Back from Xero sign-in.
if ($code !== '' || optional_param('error', '', PARAM_ALPHANUMEXT) !== '') {
    $expected = $SESSION->local_sellcourses_xerostate ?? '';
    unset($SESSION->local_sellcourses_xerostate);
    if ($code === '' || $expected === '' || !hash_equals($expected, $state)) {
        redirect($url, get_string('xero_connectfailed', 'local_sellcourses'), null, \core\output\notification::NOTIFY_ERROR);
    }
    try {
        $name = xero::connect(clean_param($code, PARAM_ALPHANUMEXT));
        redirect(
            $url,
            get_string('xero_connected', 'local_sellcourses', s($name)),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (\moodle_exception $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

if ($action !== '' && confirm_sesskey()) {
    if ($action === 'connect') {
        $SESSION->local_sellcourses_xerostate = random_string(32);
        redirect(xero::authorize_url($SESSION->local_sellcourses_xerostate));
    } else if ($action === 'disconnect') {
        xero::disconnect();
        redirect($url, get_string('xero_disconnected', 'local_sellcourses'), null, \core\output\notification::NOTIFY_INFO);
    } else if ($action === 'sync') {
        $counts = xero::sync();
        $type = $counts['errors'] ? \core\output\notification::NOTIFY_WARNING : \core\output\notification::NOTIFY_SUCCESS;
        redirect($url, get_string('xero_synced', 'local_sellcourses', (object)$counts), null, $type);
    } else if ($action === 'sendearlier') {
        set_config('xerosyncfrom', 0, 'local_sellcourses');
        redirect($url, get_string('xero_sendearlier_done', 'local_sellcourses'), null, \core\output\notification::NOTIFY_INFO);
    }
}

$enabled = (bool)get_config('local_sellcourses', 'xeroenabled');
$hascreds = (string)get_config('local_sellcourses', 'xeroclientid') !== ''
    && (string)get_config('local_sellcourses', 'xeroclientsecret') !== '';
$connected = xero::connected();
$settingsurl = new moodle_url('/admin/settings.php', ['section' => 'local_sellcourses'], 'admin-xeroenabled');
$actions = ui::button($settingsurl, get_string('settings'), 'secondary', 'fa-gear');
if ($connected) {
    $actions .= ' ' . ui::post_button(new moodle_url($url, ['action' => 'disconnect']), get_string(
        'xero_disconnect',
        'local_sellcourses'
    ), 'outline-danger', '');
    $actions .= ' ' . ui::post_button(new moodle_url($url, ['action' => 'sync']), get_string(
        'xero_syncnow',
        'local_sellcourses'
    ), 'primary', 'fa-rotate');
} else if ($enabled && $hascreds) {
    $actions .= ' ' . ui::post_button(new moodle_url($url, ['action' => 'connect']), get_string(
        'xero_connect',
        'local_sellcourses'
    ), 'primary', 'fa-link');
}

echo $OUTPUT->header();
echo ui::admin_start(
    'xero',
    get_string('nav_setup', 'local_sellcourses'),
    get_string('xero', 'local_sellcourses'),
    get_string('xero_lead', 'local_sellcourses'),
    $actions
);

if (!$enabled || !$hascreds) {
    echo $OUTPUT->notification(get_string('xero_setupfirst', 'local_sellcourses', [
        'redirect' => s(xero::redirect_uri()->out(false)),
    ]), \core\output\notification::NOTIFY_INFO, false);
}

$fmt = get_string('strftimedatetimeshort', 'langconfig');
$syncfrom = (int)get_config('local_sellcourses', 'xerosyncfrom');
$last = (int)get_config('local_sellcourses', 'xerolastsync');
$pending = $DB->count_records_select('local_sellcourses_invoice', "(xeroid IS NULL OR xeroid = '') AND status IN ('issued', 'paid')
    AND timecreated >= :since", ['since' => $syncfrom]);
$earlier = $syncfrom ? $DB->count_records_select('local_sellcourses_invoice', "(xeroid IS NULL OR xeroid = '')
    AND status IN ('issued', 'paid') AND timecreated < :since", ['since' => $syncfrom]) : 0;
$errors = $DB->count_records_select(
    'local_sellcourses_xerolog',
    "status = 'error' AND timecreated > :since",
    ['since' => time() - 7 * DAYSECS]
);
$facts = [
    get_string('xero_organisation', 'local_sellcourses') => $connected ? s(get_config('local_sellcourses', 'xerotenantname')) .
        ' ' . ui::badge_html('ok') : ui::badge_html('inactive'),
    get_string('xero_lastsync', 'local_sellcourses') => $last ? userdate($last, $fmt) : '–',
    get_string('xero_waiting', 'local_sellcourses') => (string)$pending,
    get_string('xero_errors7', 'local_sellcourses') => $errors ? ui::badge_html('error') . ' ' . $errors : '0',
];
$html = '';
foreach ($facts as $label => $value) {
    $html .= html_writer::div(
        html_writer::span($label, 'lx-fact__label') . html_writer::div($value, 'lx-fact__value'),
        'lx-fact'
    );
}
echo html_writer::div($html, 'lx-facts mb-4');

if ($connected && $earlier) {
    echo html_writer::div(html_writer::div(get_string('xero_earlier', 'local_sellcourses', $earlier), 'flex-grow-1') .
        ui::post_button(
            new moodle_url($url, ['action' => 'sendearlier']),
            get_string('xero_sendearlier', 'local_sellcourses'),
            'secondary',
            '',
            'sm'
        ), 'lx-card d-flex align-items-center gap-3 mb-4');
}

echo html_writer::tag('h3', get_string('xero_log', 'local_sellcourses'), ['class' => 'h5 mt-4 mb-3']);
$logs = $DB->get_records('local_sellcourses_xerolog', null, 'timecreated DESC, id DESC', '*', 0, 50);
if (!$logs) {
    echo html_writer::div(get_string('xero_nolog', 'local_sellcourses'), 'lx-card text-muted');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'lx-table table';
    $table->head = [get_string('time'), get_string('xero_direction', 'local_sellcourses'), get_string(
        'type',
        'local_sellcourses'
    ), get_string('status'), get_string('message', 'local_sellcourses')];
    foreach ($logs as $l) {
        $table->data[] = [
            userdate($l->timecreated, $fmt),
            get_string('xero_' . $l->direction, 'local_sellcourses'),
            s($l->objecttype) . ($l->objectid ? ' #' . (int)$l->objectid : ''),
            ui::badge_html($l->status),
            s(shorten_text((string)$l->message, 140)),
        ];
    }
    echo html_writer::div(html_writer::table($table), 'lx-card p-0 lx-table-wrap');
}
echo ui::admin_end();
echo $OUTPUT->footer();
