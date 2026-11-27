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
 * Pre-enrolment documents and terms.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_sellcourses\local\ui;

admin_externalpage_setup('local_sellcourses_manage', '', null, new moodle_url('/local/sellcourses/admin/terms.php'));
require_capability('local/sellcourses:manageterms', context_system::instance());
$PAGE->set_title(get_string('nav_terms', 'local_sellcourses'));

$rows = [];
foreach ($DB->get_records('local_sellcourses_terms', null, 'active DESC, title') as $t) {
    $acks = $DB->count_records('local_sellcourses_termsack', ['termsid' => $t->id]);
    $rows[] = ['cells' => [
        ['html' => html_writer::link(
            new moodle_url('/local/sellcourses/terms.php', ['id' => $t->id]),
            html_writer::tag('strong', format_string($t->title)),
            ['target' => '_blank']
        ) .
            html_writer::span(get_string('versionn', 'local_sellcourses', $t->version) . ' · ' .
            userdate($t->timemodified, get_string('strftimedate', 'langconfig')), 'lx-sub')],
        ['html' => get_string('audience_' . $t->audience, 'local_sellcourses')],
        ['html' => $t->required ? get_string('yes') : get_string('no')],
        ['html' => (string)$acks, 'num' => true],
        ['html' => $OUTPUT->render_from_template('local_sellcourses/badge', $t->active
            ? ['label' => get_string('active'), 'variant' => 'success'] : ['label' => get_string('inactive'),
                'variant' => 'secondary'])],
        ['html' => html_writer::link(
            new moodle_url('/local/sellcourses/admin/terms_edit.php', ['id' => $t->id]),
            get_string('edit'),
            ['class' => 'mds-btn btn btn-ghost mds-btn--size-sm']
        ), 'num' => true],
    ]];
}
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_sellcourses/list', [
    'nav' => ui::admin_nav('terms'),
    'eyebrow' => get_string('pluginname', 'local_sellcourses'),
    'title' => get_string('nav_terms', 'local_sellcourses'),
    'lead' => get_string('terms_lead', 'local_sellcourses'),
    'addurl' => (new moodle_url('/local/sellcourses/admin/terms_edit.php'))->out(false),
    'addlabel' => get_string('addterms', 'local_sellcourses'),
    'columns' => [['label' => get_string('termstitle', 'local_sellcourses')], ['label' => get_string(
        'audience',
        'local_sellcourses'
    )],
        ['label' => get_string('termsrequired_short', 'local_sellcourses')], ['label' => get_string(
            'acceptances',
            'local_sellcourses'
        ), 'num' => true],
        ['label' => get_string('status')], ['label' => '', 'num' => true]],
    'rows' => $rows, 'hasrows' => !empty($rows),
    'emptytitle' => get_string('empty_terms', 'local_sellcourses'), 'emptyicon' => 'fa-file-signature',
]);
echo $OUTPUT->footer();
