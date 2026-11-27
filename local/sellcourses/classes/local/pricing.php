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
 * Price and tax helpers.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Price and tax helpers.
 */
class pricing {
    /**
     * Site currency.
     *
     * @return string
     */
    public static function currency(): string {
        $currency = strtoupper((string)get_config('local_sellcourses', 'currency'));
        return $currency ?: 'AUD';
    }

    /**
     * The unit price for an offer: the session price override or the product price.
     *
     * @param \stdClass $offer offer record
     * @param \stdClass $product product record
     * @param \stdClass|null $customer the paying customer, for pricing groups
     * @param \stdClass|null $session the session, for last-minute pricing
     * @return float
     */
    public static function unit_price(
        \stdClass $offer,
        \stdClass $product,
        ?\stdClass $customer = null,
        ?\stdClass $session = null
    ): float {
        return self::price_for($offer, $product, $customer, $session)->price;
    }

    /**
     * The list price for an offer, before groups, last-minute deals and promo codes.
     *
     * @param \stdClass $offer
     * @param \stdClass $product
     * @return float
     */
    public static function list_price(\stdClass $offer, \stdClass $product): float {
        return round((float)($offer->price !== null && $offer->price !== '' ? $offer->price : $product->price), 2);
    }

    /**
     * Work out a price with the reason for any reduction.
     *
     * The customer gets the better of their pricing group price and any last-minute deal; they never stack.
     *
     * @param \stdClass $offer
     * @param \stdClass $product
     * @param \stdClass|null $customer
     * @param \stdClass|null $session
     * @return \stdClass price, listprice, reason (group, lastminute or empty)
     */
    public static function price_for(
        \stdClass $offer,
        \stdClass $product,
        ?\stdClass $customer = null,
        ?\stdClass $session = null
    ): \stdClass {
        $list = self::list_price($offer, $product);
        $best = (object)['price' => $list, 'listprice' => $list, 'reason' => ''];
        $group = $customer ? self::group_price($customer, $product, $list) : null;
        if ($group !== null && $group < $best->price) {
            $best->price = $group;
            $best->reason = 'group';
        }
        if ($session && self::lastminute_active($session)) {
            $deal = round($list * (1 - (float)$session->lmpct / 100), 2);
            if ($deal < $best->price) {
                $best->price = $deal;
                $best->reason = 'lastminute';
            }
        }
        return $best;
    }

    /**
     * The pricing group price for a customer, or null if they have no group.
     *
     * @param \stdClass $customer
     * @param \stdClass $product
     * @param float $list list price
     * @return float|null
     */
    public static function group_price(\stdClass $customer, \stdClass $product, float $list): ?float {
        global $DB;
        if (empty($customer->pricegroupid)) {
            return null;
        }
        $fixed = $DB->get_field('local_sellcourses_groupprice', 'price', ['pricegroupid' => $customer->pricegroupid,
            'productid' => $product->id]);
        if ($fixed !== false) {
            return round((float)$fixed, 2);
        }
        $pct = (float)$DB->get_field('local_sellcourses_pricegroup', 'discountpct', ['id' => $customer->pricegroupid]);
        return $pct > 0 ? round($list * (1 - $pct / 100), 2) : null;
    }

    /**
     * Whether a session's last-minute deal applies now.
     *
     * @param \stdClass $session
     * @param int|null $now
     * @return bool
     */
    public static function lastminute_active(\stdClass $session, ?int $now = null): bool {
        $now = $now ?? time();
        if (empty($session->lmdays) || empty($session->lmpct) || (float)$session->lmpct <= 0) {
            return false;
        }
        return $session->timestart > $now && $session->timestart - $now <= (int)$session->lmdays * DAYSECS;
    }

    /**
     * GST contained in (or added to) an amount.
     *
     * @param float $amount line amount as charged
     * @param bool $gstfree
     * @return float
     */
    public static function gst_for(float $amount, bool $gstfree): float {
        if ($gstfree || $amount <= 0) {
            return 0.0;
        }
        $rate = (float)get_config('local_sellcourses', 'gstrate') / 100;
        if ($rate <= 0) {
            return 0.0;
        }
        if (get_config('local_sellcourses', 'gstinclusive')) {
            return round($amount - ($amount / (1 + $rate)), 2);
        }
        return round($amount * $rate, 2);
    }

    /**
     * Totals for a set of lines, each with linetotal and gstfree.
     *
     * @param array $lines
     * @return array [subtotal, gst, total]
     */
    public static function totals(array $lines): array {
        $subtotal = 0.0;
        $gst = 0.0;
        foreach ($lines as $line) {
            $subtotal += (float)$line->linetotal;
            $gst += self::gst_for((float)$line->linetotal, !empty($line->gstfree));
        }
        $subtotal = round($subtotal, 2);
        $gst = round($gst, 2);
        $total = get_config('local_sellcourses', 'gstinclusive') ? $subtotal : round($subtotal + $gst, 2);
        return [$subtotal, $gst, $total];
    }
}
