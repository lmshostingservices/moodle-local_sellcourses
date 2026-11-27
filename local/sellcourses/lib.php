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
 * Library callbacks for Sell Courses.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add Sell Courses links to the flat navigation (themes that still use it).
 *
 * @param global_navigation $navigation
 */
function local_sellcourses_extend_navigation(global_navigation $navigation) {
    if (!\local_sellcourses\local\ui::catalogue_visible()) {
        return;
    }
    $navigation->add(
        \local_sellcourses\local\ui::catalogue_title(),
        new moodle_url('/local/sellcourses/index.php'),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_sellcourses',
        new pix_icon('i/cohort', '')
    );
}

/**
 * Serve plugin files.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function local_sellcourses_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    return false;
}
