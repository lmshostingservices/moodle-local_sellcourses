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
 * Shared session capacity.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Shared session capacity.
 *
 * Capacity belongs to the session, not the product, so every product sold into a
 * session draws seats from one pool. A seat counts as taken when it is booked or
 * attended, or held with a hold that has not yet expired.
 */
class capacity {
    /** Seats at or below this number show as "few left". */
    const FEW_LEFT = 3;

    /**
     * Seats taken in a session across every product.
     *
     * @param int $sessionid
     * @param int|null $now
     * @return int
     */
    public static function taken(int $sessionid, ?int $now = null): int {
        global $DB;
        $now = $now ?? time();
        $sql = "SELECT COUNT(1)
                  FROM {local_sellcourses_seat}
                 WHERE sessionid = :sessionid
                   AND (status IN ('booked', 'attended') OR (status = 'held' AND holdexpiry > :now))";
        return (int)$DB->count_records_sql($sql, ['sessionid' => $sessionid, 'now' => $now]);
    }

    /**
     * Seats taken per product in a session.
     *
     * @param int $sessionid
     * @return array productid => count
     */
    public static function taken_by_product(int $sessionid): array {
        global $DB;
        $sql = "SELECT productid, COUNT(1) AS seats
                  FROM {local_sellcourses_seat}
                 WHERE sessionid = :sessionid
                   AND (status IN ('booked', 'attended') OR (status = 'held' AND holdexpiry > :now))
              GROUP BY productid";
        return $DB->get_records_sql_menu($sql, ['sessionid' => $sessionid, 'now' => time()]);
    }

    /**
     * Seats still available in a session.
     *
     * Seats offered to someone on the waitlist count as taken for everyone except that person.
     *
     * @param \stdClass $session
     * @param int|null $userid the person asking (defaults to the current user)
     * @return int
     */
    public static function available(\stdClass $session, ?int $userid = null): int {
        global $USER;
        $userid = $userid ?? (int)($USER->id ?? 0);
        $free = (int)$session->capacity - self::taken((int)$session->id) - waitlist::offered((int)$session->id, $userid);
        return max(0, $free);
    }

    /**
     * Booking state of a session: open, fewleft, full or closed.
     *
     * @param \stdClass $session
     * @param int|null $available pre-computed availability
     * @return string
     */
    public static function state(\stdClass $session, ?int $available = null): string {
        $now = time();
        if ($session->status !== 'scheduled') {
            return 'closed';
        }
        if (!empty($session->bookopen) && $now < $session->bookopen) {
            return 'closed';
        }
        if (!empty($session->bookclose) && $now > $session->bookclose) {
            return 'closed';
        }
        if ($now > $session->timestart - ((int)$session->cutoffhours * HOURSECS)) {
            return 'closed';
        }
        $available = $available ?? self::available($session);
        if ($available <= 0) {
            return 'full';
        }
        return $available <= self::FEW_LEFT ? 'fewleft' : 'open';
    }

    /**
     * Run a callback while holding a lock on each session, after checking capacity.
     *
     * @param array $requests sessionid => seats wanted
     * @param callable $callback run inside the locks once every session has room
     * @return mixed the callback's return value
     * @throws \moodle_exception when a session lacks room or cannot be locked
     */
    public static function with_seats(array $requests, callable $callback) {
        global $DB;
        $factory = \core\lock\lock_config::get_lock_factory('local_sellcourses');
        $locks = [];
        ksort($requests);
        try {
            foreach ($requests as $sessionid => $wanted) {
                $lock = $factory->get_lock('session_' . $sessionid, 10);
                if (!$lock) {
                    throw new \moodle_exception('error_busy', 'local_sellcourses');
                }
                $locks[] = $lock;
                $session = $DB->get_record('local_sellcourses_session', ['id' => $sessionid], '*', MUST_EXIST);
                $available = self::available($session);
                $state = self::state($session, $available);
                if ($state === 'closed') {
                    throw new \moodle_exception('error_sessionclosed', 'local_sellcourses', '', format_string($session->name));
                }
                if ($available < $wanted) {
                    throw new \moodle_exception(
                        'error_notenoughseats',
                        'local_sellcourses',
                        '',
                        (object)['name' => format_string($session->name), 'available' => $available]
                    );
                }
            }
            return $callback();
        } finally {
            foreach ($locks as $lock) {
                $lock->release();
            }
        }
    }
}
