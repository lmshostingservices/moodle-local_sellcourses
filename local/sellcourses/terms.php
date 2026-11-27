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
 * Read a pre-enrolment document. Public, so prospects can read it before paying.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Public shop page; access is checked below (guest catalogue setting).
require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$context = context_system::instance();
$PAGE->set_context($context);
if (!get_config('local_sellcourses', 'guestcatalogue')) {
    require_login();
}
$PAGE->set_url(new moodle_url('/local/sellcourses/terms.php', ['id' => $id]));
$PAGE->set_pagelayout('popup');
$terms = $DB->get_record('local_sellcourses_terms', ['id' => $id, 'active' => 1], '*', MUST_EXIST);
$PAGE->set_title(format_string($terms->title));

echo $OUTPUT->header();
echo html_writer::start_div('local-sellcourses p-3');
echo html_writer::div(get_string('versionn', 'local_sellcourses', $terms->version) . ' · ' .
    userdate($terms->timemodified, get_string('strftimedate', 'langconfig')), 'lx-eyebrow');
echo html_writer::tag('h2', format_string($terms->title), ['class' => 'lx-title mb-3']);
echo html_writer::div(format_text($terms->content, $terms->contentformat, ['context' => $context]), 'lx-card');
echo html_writer::end_div();
echo $OUTPUT->footer();
