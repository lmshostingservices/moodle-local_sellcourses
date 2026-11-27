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
 * Task: remind learners before their enrolment ends.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\task;

/**
 * Reminds learners when an enrolment from Sell Courses is about to end.
 */
class expiry_reminders extends \core\task\scheduled_task {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_expiry_reminders', 'local_sellcourses');
    }

    /**
     * Run.
     */
    public function execute() {
        global $DB;
        $days = array_filter(array_map("intval", explode(",", (string)get_config("local_sellcourses", "reminderdays"))));
        $sent = 0;
        $today = usergetmidnight(time());
        foreach ($days as $d) {
            $from = $today + $d * DAYSECS;
            $sql = "SELECT ue.id, ue.userid, ue.timeend, e.courseid
                      FROM {user_enrolments} ue
                      JOIN {enrol} e ON e.id = ue.enrolid AND e.enrol = :plugin
                     WHERE ue.status = 0 AND ue.timeend >= :from AND ue.timeend < :to";
            $rows = $DB->get_records_sql($sql, ["plugin" => "sellcourses", "from" => $from, "to" => $from + DAYSECS]);
            foreach ($rows as $r) {
                $user = \core_user::get_user($r->userid);
                $course = get_course($r->courseid);
                if ($user && !$user->deleted && !$user->suspended) {
                    \local_sellcourses\local\notifier::expiry_reminder($user, $course, (int)$r->timeend, $d);
                    $sent++;
                }
            }
        }
        mtrace("Sell Courses: sent {$sent} enrolment expiry reminders.");
    }
}
