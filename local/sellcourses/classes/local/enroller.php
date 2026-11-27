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
 * Enrols attendees into the courses behind a product.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Enrols attendees through enrol_sellcourses.
 */
class enroller {
    /**
     * Course ids a product gives access to.
     *
     * @param \stdClass $product
     * @return int[]
     */
    public static function course_ids(\stdClass $product): array {
        global $DB;
        $ids = array_filter(array_map('intval', explode(',', (string)$product->courseids)));
        return array_values(array_filter($ids, fn($id) => $id != SITEID && $DB->record_exists('course', ['id' => $id])));
    }

    /**
     * The enrolment plugin.
     *
     * @return \enrol_sellcourses_plugin
     */
    protected static function plugin(): \enrol_sellcourses_plugin {
        $plugin = enrol_get_plugin('sellcourses');
        if (!$plugin) {
            throw new \moodle_exception('error_noenrolplugin', 'local_sellcourses');
        }
        return $plugin;
    }

    /**
     * Enrol the seat's attendee into the product's courses.
     *
     * @param \stdClass $seat
     */
    public static function enrol_seat(\stdClass $seat): void {
        global $DB;
        if (empty($seat->userid)) {
            return;
        }
        $product = $DB->get_record('local_sellcourses_product', ['id' => $seat->productid], '*', MUST_EXIST);
        $plugin = self::plugin();
        foreach (self::course_ids($product) as $courseid) {
            $instance = $plugin->get_or_create_instance($courseid);
            $plugin->enrol_user(
                $instance,
                $seat->userid,
                $instance->roleid ?: $plugin->get_config('roleid'),
                time(),
                $product->validitydays ? time() + (int)$product->validitydays * DAYSECS : 0,
                ENROL_USER_ACTIVE
            );
        }
    }

    /**
     * Unenrol the seat's attendee unless another live seat still gives them the course.
     *
     * @param \stdClass $seat
     */
    public static function unenrol_seat(\stdClass $seat): void {
        global $DB;
        if (empty($seat->userid)) {
            return;
        }
        $product = $DB->get_record('local_sellcourses_product', ['id' => $seat->productid]);
        if (!$product) {
            return;
        }
        $plugin = self::plugin();
        foreach (self::course_ids($product) as $courseid) {
            if (self::other_seat_covers($seat, $courseid)) {
                continue;
            }
            $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'sellcourses'], '*', IGNORE_MULTIPLE);
            if ($instance) {
                $plugin->unenrol_user($instance, $seat->userid);
            }
        }
    }

    /**
     * Whether another booked seat of the same user covers a course.
     *
     * @param \stdClass $seat
     * @param int $courseid
     * @return bool
     */
    protected static function other_seat_covers(\stdClass $seat, int $courseid): bool {
        global $DB;
        $sql = "SELECT s.id, p.courseids
                  FROM {local_sellcourses_seat} s
                  JOIN {local_sellcourses_product} p ON p.id = s.productid
                 WHERE s.userid = :userid AND s.id <> :seatid AND s.status IN ('booked', 'attended')";
        foreach ($DB->get_records_sql($sql, ['userid' => $seat->userid, 'seatid' => $seat->id]) as $other) {
            if (in_array($courseid, array_map('intval', explode(',', (string)$other->courseids)))) {
                return true;
            }
        }
        return false;
    }
}
