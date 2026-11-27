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
 * Waitlist for full sessions.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Waitlist: people queue for a full session; freed seats are offered to them in turn for a limited time.
 *
 * Statuses: waiting, offered, booked, expired, cancelled.
 */
class waitlist {
    /**
     * Join the waitlist (or update the number of seats wanted).
     *
     * @param int $sessionid
     * @param int $productid
     * @param int $userid
     * @param int $quantity
     * @return int waitlist id
     */
    public static function join(int $sessionid, int $productid, int $userid, int $quantity): int {
        global $DB;
        $now = time();
        $existing = $DB->get_record_select(
            'local_sellcourses_waitlist',
            "sessionid = :s AND productid = :p AND userid = :u AND status IN ('waiting', 'offered')",
            ['s' => $sessionid, 'p' => $productid, 'u' => $userid],
            '*',
            IGNORE_MULTIPLE
        );
        if ($existing) {
            $DB->update_record('local_sellcourses_waitlist', (object)['id' => $existing->id,
                'quantity' => max(1, $quantity), 'timemodified' => $now]);
            return (int)$existing->id;
        }
        return $DB->insert_record('local_sellcourses_waitlist', (object)[
            'sessionid' => $sessionid, 'productid' => $productid, 'userid' => $userid, 'quantity' => max(1, $quantity),
            'status' => 'waiting', 'token' => null, 'offerexpires' => 0, 'timecreated' => $now, 'timemodified' => $now,
        ]);
    }

    /**
     * Leave the waitlist.
     *
     * @param int $id
     * @param int $userid
     */
    public static function leave(int $id, int $userid): void {
        global $DB;
        $entry = $DB->get_record('local_sellcourses_waitlist', ['id' => $id, 'userid' => $userid], '*', MUST_EXIST);
        $DB->update_record('local_sellcourses_waitlist', (object)['id' => $entry->id, 'status' => 'cancelled',
            'timemodified' => time()]);
        if ($entry->status === 'offered') {
            self::offer_freed([(int)$entry->sessionid]);
        }
    }

    /**
     * Seats currently offered to other people on a session's waitlist.
     *
     * @param int $sessionid
     * @param int $exceptuserid
     * @return int
     */
    public static function offered(int $sessionid, int $exceptuserid = 0): int {
        global $DB;
        return (int)$DB->get_field_sql(
            "SELECT COALESCE(SUM(quantity), 0) FROM {local_sellcourses_waitlist}
              WHERE sessionid = :s AND status = 'offered' AND offerexpires > :now AND userid <> :u",
            ['s' => $sessionid, 'now' => time(), 'u' => $exceptuserid]
        );
    }

    /**
     * People waiting (or holding an offer) for a session, in queue order.
     *
     * @param int $sessionid
     * @return array
     */
    public static function queue(int $sessionid): array {
        global $DB;
        return $DB->get_records_select(
            'local_sellcourses_waitlist',
            "sessionid = :s AND status IN ('waiting', 'offered')",
            ['s' => $sessionid],
            'timecreated, id'
        );
    }

    /**
     * Offer freed seats to the people next in line.
     *
     * @param array $sessionids
     * @return int offers made
     */
    public static function offer_freed(array $sessionids): int {
        global $DB;
        $made = 0;
        $hours = max(1, (int)get_config('local_sellcourses', 'waitlistofferhours'));
        foreach (array_unique(array_map('intval', $sessionids)) as $sessionid) {
            $session = $DB->get_record('local_sellcourses_session', ['id' => $sessionid]);
            if (!$session || $session->status !== 'scheduled' || $session->timestart < time()) {
                continue;
            }
            $free = (int)$session->capacity - capacity::taken($sessionid) - self::offered($sessionid, 0);
            foreach (self::queue($sessionid) as $entry) {
                if ($free <= 0) {
                    break;
                }
                if ($entry->status !== 'waiting' || $entry->quantity > $free) {
                    continue;
                }
                $entry->status = 'offered';
                $entry->token = random_string(40);
                $entry->offerexpires = time() + $hours * HOURSECS;
                $entry->timemodified = time();
                $DB->update_record('local_sellcourses_waitlist', $entry);
                $free -= (int)$entry->quantity;
                notifier::waitlist_offer($entry, $session);
                $made++;
            }
        }
        return $made;
    }

    /**
     * Expire lapsed offers and pass the seats on.
     *
     * @param int|null $now
     * @return int offers expired
     */
    public static function expire_offers(?int $now = null): int {
        global $DB;
        $now = $now ?? time();
        $lapsed = $DB->get_records_select(
            'local_sellcourses_waitlist',
            "status = 'offered' AND offerexpires < :now",
            ['now' => $now]
        );
        foreach ($lapsed as $entry) {
            $DB->update_record('local_sellcourses_waitlist', (object)['id' => $entry->id, 'status' => 'expired',
                'timemodified' => $now]);
        }
        if ($lapsed) {
            self::offer_freed(array_map(fn($e) => (int)$e->sessionid, $lapsed));
        }
        return count($lapsed);
    }

    /**
     * Mark a person's waitlist entries for these sessions as booked.
     *
     * @param int $userid
     * @param array $sessionids
     */
    public static function mark_booked(int $userid, array $sessionids): void {
        global $DB;
        if (!$sessionids) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal(array_map('intval', $sessionids), SQL_PARAMS_NAMED);
        $params['u'] = $userid;
        $DB->execute("UPDATE {local_sellcourses_waitlist} SET status = 'booked'
                       WHERE userid = :u AND status IN ('waiting', 'offered') AND sessionid $in", $params);
    }
}
