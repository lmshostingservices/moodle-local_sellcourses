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
 * Commercial reports.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Commercial reports: revenue by month, product, customer and brand; room fill; promo codes.
 *
 * Amounts are order totals (GST as charged) for confirmed and paid orders, dated by when they were booked.
 */
class reports {
    /**
     * Confirmed and paid order lines in a date range.
     *
     * @param int $from
     * @param int $to
     * @return array
     */
    protected static function lines(int $from, int $to): array {
        global $DB;
        $sql = "SELECT l.id, l.productid, l.quantity, l.linetotal, l.listprice, o.customerid, o.brandid, o.timecreated,
                       o.promoid, o.discount, o.id AS orderid
                  FROM {local_sellcourses_orderline} l
                  JOIN {local_sellcourses_order} o ON o.id = l.orderid
                 WHERE o.status IN ('confirmed', 'paid') AND o.timecreated >= :f AND o.timecreated < :t";
        return $DB->get_records_sql($sql, ['f' => $from, 't' => $to]);
    }

    /**
     * Revenue and seats by month.
     *
     * @param int $from
     * @param int $to
     * @return array month label => [revenue, seats]
     */
    public static function by_month(int $from, int $to): array {
        $out = [];
        for ($t = $from; $t < $to; $t = strtotime('+1 month', $t)) {
            $out[userdate($t, '%Y-%m')] = ['label' => userdate($t, '%b %Y'), 'revenue' => 0.0, 'seats' => 0];
        }
        foreach (self::lines($from, $to) as $l) {
            $k = userdate($l->timecreated, '%Y-%m');
            if (isset($out[$k])) {
                $out[$k]['revenue'] += (float)$l->linetotal;
                $out[$k]['seats'] += (int)$l->quantity;
            }
        }
        return $out;
    }

    /**
     * Revenue grouped by a field.
     *
     * @param int $from
     * @param int $to
     * @param string $field productid, customerid or brandid
     * @return array id => [revenue, seats, orders]
     */
    public static function grouped(int $from, int $to, string $field): array {
        $out = [];
        $orders = [];
        foreach (self::lines($from, $to) as $l) {
            $k = (int)$l->$field;
            $out[$k] = $out[$k] ?? ['revenue' => 0.0, 'seats' => 0, 'orders' => 0];
            $out[$k]['revenue'] += (float)$l->linetotal;
            $out[$k]['seats'] += (int)$l->quantity;
            if (empty($orders[$k][$l->orderid])) {
                $orders[$k][$l->orderid] = true;
                $out[$k]['orders']++;
            }
        }
        uasort($out, fn($a, $b) => $b['revenue'] <=> $a['revenue']);
        return $out;
    }

    /**
     * Room fill by venue for sessions starting in the range.
     *
     * @param int $from
     * @param int $to
     * @return array venueid => [sessions, capacity, taken]
     */
    public static function fill_by_venue(int $from, int $to): array {
        global $DB;
        $out = [];
        $sessions = $DB->get_records_select(
            'local_sellcourses_session',
            "status = 'scheduled' AND timestart >= :f AND timestart < :t",
            ['f' => $from, 't' => $to]
        );
        foreach ($sessions as $s) {
            $k = (int)$s->venueid;
            $out[$k] = $out[$k] ?? ['sessions' => 0, 'capacity' => 0, 'taken' => 0];
            $out[$k]['sessions']++;
            $out[$k]['capacity'] += (int)$s->capacity;
            $out[$k]['taken'] += capacity::taken((int)$s->id);
        }
        return $out;
    }

    /**
     * Promo code use in the range.
     *
     * @param int $from
     * @param int $to
     * @return array promoid => [orders, discount, revenue]
     */
    public static function promos(int $from, int $to): array {
        global $DB;
        $sql = "SELECT promoid, COUNT(1) AS orders, COALESCE(SUM(discount), 0) AS discount, COALESCE(SUM(total), 0) AS revenue
                  FROM {local_sellcourses_order}
                 WHERE promoid > 0 AND status IN ('confirmed', 'paid') AND timecreated >= :f AND timecreated < :t
              GROUP BY promoid";
        return $DB->get_records_sql($sql, ['f' => $from, 't' => $to]);
    }

    /**
     * Revenue from seats sold below list price (pricing groups, last-minute deals and promo codes).
     *
     * @param int $from
     * @param int $to
     * @return array [discounted seats, list value, charged]
     */
    public static function discounts(int $from, int $to): array {
        $seats = 0;
        $list = 0.0;
        $charged = 0.0;
        foreach (self::lines($from, $to) as $l) {
            if ((float)$l->listprice > 0 && (float)$l->linetotal < (float)$l->listprice * $l->quantity - 0.005) {
                $seats += (int)$l->quantity;
                $list += (float)$l->listprice * $l->quantity;
                $charged += (float)$l->linetotal;
            }
        }
        return [$seats, round($list, 2), round($charged, 2)];
    }
}
