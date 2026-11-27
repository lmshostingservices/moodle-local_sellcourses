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
 * Session-based shopping cart.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * The shopping cart, kept in the user's Moodle session.
 *
 * Items are keyed by offer id (a product in a session) with a quantity.
 */
class cart {
    /** Maximum seats per line. */
    const MAX_QTY = 50;

    /**
     * Raw items.
     *
     * @return array offerid => qty
     */
    public static function items(): array {
        global $SESSION;
        return isset($SESSION->local_sellcourses_cart) && is_array($SESSION->local_sellcourses_cart)
            ? $SESSION->local_sellcourses_cart : [];
    }

    /**
     * Save items.
     *
     * @param array $items
     */
    protected static function save(array $items): void {
        global $SESSION;
        $SESSION->local_sellcourses_cart = array_filter($items, fn($q) => $q > 0);
    }

    /**
     * Add seats.
     *
     * @param int $offerid
     * @param int $qty
     */
    public static function add(int $offerid, int $qty): void {
        $items = self::items();
        $items[$offerid] = min(self::MAX_QTY, ($items[$offerid] ?? 0) + max(1, $qty));
        self::save($items);
    }

    /**
     * Set a line's quantity; zero removes it.
     *
     * @param int $offerid
     * @param int $qty
     */
    public static function set(int $offerid, int $qty): void {
        $items = self::items();
        $items[$offerid] = min(self::MAX_QTY, max(0, $qty));
        self::save($items);
    }

    /**
     * Empty the cart and forget any promo code.
     */
    public static function clear(): void {
        global $SESSION;
        self::save([]);
        unset($SESSION->local_sellcourses_promo);
    }

    /**
     * The promo code entered in the cart, if any.
     *
     * @return string
     */
    public static function promo_code(): string {
        global $SESSION;
        return (string)($SESSION->local_sellcourses_promo ?? '');
    }

    /**
     * Remember or forget the promo code.
     *
     * @param string $code empty to remove
     */
    public static function set_promo_code(string $code): void {
        global $SESSION;
        $code = \core_text::strtoupper(trim($code));
        if ($code === '') {
            unset($SESSION->local_sellcourses_promo);
        } else {
            $SESSION->local_sellcourses_promo = $code;
        }
    }

    /**
     * The customer whose prices the cart shows: the user's company if they book for one, else nobody.
     *
     * @return \stdClass|null
     */
    public static function default_customer(): ?\stdClass {
        global $USER;
        if (!isloggedin() || isguestuser()) {
            return null;
        }
        $companies = order_manager::user_companies((int)$USER->id);
        return $companies ? reset($companies) : null;
    }

    /**
     * Seats in the cart.
     *
     * @return int
     */
    public static function count(): int {
        return array_sum(self::items());
    }

    /**
     * Cart lines with product, session, prices and availability.
     *
     * @param \stdClass|null $customer price for this customer (pricing group); defaults to the user's company
     * @param bool $withpromo apply the cart's promo code
     * @return array of stdClass
     */
    public static function lines(?\stdClass $customer = null, bool $withpromo = true): array {
        global $DB;
        $customer = $customer ?? self::default_customer();
        $lines = [];
        foreach (self::items() as $offerid => $qty) {
            $offer = $DB->get_record('local_sellcourses_offer', ['id' => $offerid]);
            if (!$offer) {
                continue;
            }
            $product = $DB->get_record('local_sellcourses_product', ['id' => $offer->productid]);
            $session = $DB->get_record('local_sellcourses_session', ['id' => $offer->sessionid]);
            if (!$product || !$session) {
                continue;
            }
            $price = pricing::price_for($offer, $product, $customer, $session);
            $unit = $price->price;
            $available = capacity::available($session);
            $lines[] = (object)[
                'offerid' => (int)$offerid,
                'offer' => $offer,
                'product' => $product,
                'session' => $session,
                'quantity' => (int)$qty,
                'unitprice' => $unit,
                'listprice' => $price->listprice,
                'pricereason' => $price->reason,
                'discount' => 0.0,
                'linetotal' => round($unit * $qty, 2),
                'gstfree' => (int)$product->gstfree,
                'available' => $available,
                'state' => capacity::state($session, $available),
            ];
        }
        if ($withpromo && $lines && ($code = self::promo_code()) !== '') {
            $promo = promo::find($code);
            if ($promo && promo::problem($promo, $lines) === null) {
                promo::apply($promo, $lines);
            }
        }
        return $lines;
    }
}
