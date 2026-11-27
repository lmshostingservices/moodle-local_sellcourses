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
 * Task: remind bookers to name attendees.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\task;

use local_sellcourses\local\notifier;

/**
 * Reminds bookers with unnamed seats in sessions starting soon.
 */
class nominate_reminders extends \core\task\scheduled_task {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_nominatereminders', 'local_sellcourses');
    }

    /**
     * Run.
     */
    public function execute() {
        global $DB;
        $days = max(1, (int)get_config('local_sellcourses', 'nominatedays'));
        $now = time();
        $sql = "SELECT o.id, COUNT(s.id) AS unnamed
                  FROM {local_sellcourses_order} o
                  JOIN {local_sellcourses_seat} s ON s.orderid = o.id
                  JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
                 WHERE o.status IN ('confirmed', 'paid') AND s.status = 'booked' AND s.userid IS NULL
                   AND ss.timestart > :now AND ss.timestart < :until
              GROUP BY o.id";
        $rows = $DB->get_records_sql($sql, ['now' => $now, 'until' => $now + $days * DAYSECS]);
        foreach ($rows as $row) {
            $order = $DB->get_record('local_sellcourses_order', ['id' => $row->id]);
            notifier::nominate_reminder($order, (int)$row->unnamed);
        }
        mtrace('Sell Courses: sent ' . count($rows) . ' nominate reminders.');
    }
}
