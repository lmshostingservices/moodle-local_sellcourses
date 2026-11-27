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
 * Seat transfers between sessions.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Move a booked seat to another session of the same product.
 */
class transfers {
    /**
     * Sessions a seat can move to: upcoming, open, offering the same product, with a free seat.
     *
     * @param \stdClass $seat
     * @return array session records with an extra 'available' field
     */
    public static function targets(\stdClass $seat): array {
        global $DB;
        $sql = "SELECT s.* FROM {local_sellcourses_session} s
                  JOIN {local_sellcourses_offer} o ON o.sessionid = s.id
                 WHERE o.productid = :p AND s.id <> :current AND s.status = 'scheduled' AND s.private = 0
                   AND s.timestart > :now
              ORDER BY s.timestart";
        $out = [];
        foreach ($DB->get_records_sql($sql, ['p' => $seat->productid, 'current' => $seat->sessionid, 'now' => time()]) as $s) {
            $s->available = capacity::available($s);
            if ($s->available > 0 && capacity::state($s, $s->available) !== 'closed') {
                $out[$s->id] = $s;
            }
        }
        return $out;
    }

    /**
     * Move a seat.
     *
     * @param int $seatid
     * @param int $tosessionid
     * @param int $byuserid
     * @param string $reason
     */
    public static function move(int $seatid, int $tosessionid, int $byuserid, string $reason = ''): void {
        global $DB;
        $seat = $DB->get_record('local_sellcourses_seat', ['id' => $seatid], '*', MUST_EXIST);
        if ($seat->status !== 'booked') {
            throw new \moodle_exception('error_cannottransfer', 'local_sellcourses');
        }
        if (!$DB->record_exists('local_sellcourses_offer', ['sessionid' => $tosessionid, 'productid' => $seat->productid])) {
            throw new \moodle_exception('error_cannottransfer', 'local_sellcourses');
        }
        $from = (int)$seat->sessionid;
        capacity::with_seats([$tosessionid => 1], function () use ($seat, $tosessionid, $byuserid, $reason, $from) {
            global $DB;
            $now = time();
            $DB->update_record('local_sellcourses_seat', (object)['id' => $seat->id, 'sessionid' => $tosessionid,
                'timemodified' => $now]);
            $DB->insert_record('local_sellcourses_transfer', (object)['seatid' => $seat->id, 'fromsessionid' => $from,
                'tosessionid' => $tosessionid, 'userid' => $byuserid, 'reason' => \core_text::substr($reason, 0, 255) ?: null,
                'timecreated' => $now]);
        });
        if ($seat->userid) {
            $seat->sessionid = $tosessionid;
            notifier::enrolled($seat);
        }
        waitlist::offer_freed([$from]);
    }

    /**
     * Whether a user may transfer a seat: staff, or the booker / company admin before the cut-off.
     *
     * @param \stdClass $seat
     * @param int $userid
     * @return bool
     */
    public static function can_transfer(\stdClass $seat, int $userid): bool {
        global $DB;
        if ($seat->status !== 'booked') {
            return false;
        }
        if (has_capability('local/sellcourses:manageorders', \context_system::instance())) {
            return true;
        }
        $order = $DB->get_record('local_sellcourses_order', ['id' => $seat->orderid], '*', MUST_EXIST);
        $session = $DB->get_record('local_sellcourses_session', ['id' => $seat->sessionid], '*', MUST_EXIST);
        $cutoff = $session->timestart - max(1, (int)$session->cutoffhours) * HOURSECS;
        return time() < $cutoff && order_manager::can_manage($order, $userid);
    }
}
