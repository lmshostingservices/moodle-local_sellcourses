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
 * Promo codes.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Promo codes: lookup, eligibility and discount.
 */
class promo {
    /**
     * Find an active promo by code.
     *
     * @param string $code
     * @return \stdClass|null
     */
    public static function find(string $code): ?\stdClass {
        global $DB;
        $code = \core_text::strtoupper(trim($code));
        if ($code === '') {
            return null;
        }
        $promo = $DB->get_record('local_sellcourses_promo', ['code' => $code, 'active' => 1]);
        return $promo ?: null;
    }

    /**
     * Why a promo can't be used on these lines, or null if it can.
     *
     * @param \stdClass $promo
     * @param array $lines cart lines
     * @param int|null $now
     * @return string|null lang string key
     */
    public static function problem(\stdClass $promo, array $lines, ?int $now = null): ?string {
        $now = $now ?? time();
        if (!$promo->active || ($promo->validfrom && $now < $promo->validfrom) || ($promo->validto && $now > $promo->validto)) {
            return 'promo_expired';
        }
        if ($promo->maxuses && $promo->uses >= $promo->maxuses) {
            return 'promo_usedup';
        }
        $eligible = array_filter($lines, fn($l) => self::covers($promo, (int)$l->product->id));
        if (!$eligible) {
            return 'promo_noproducts';
        }
        $seats = array_sum(array_map(fn($l) => (int)$l->quantity, $eligible));
        if ($promo->minseats && $seats < $promo->minseats) {
            return 'promo_minseats';
        }
        return null;
    }

    /**
     * Whether a promo applies to a product.
     *
     * @param \stdClass $promo
     * @param int $productid
     * @return bool
     */
    public static function covers(\stdClass $promo, int $productid): bool {
        $ids = array_filter(array_map('intval', explode(',', (string)$promo->productids)));
        return !$ids || in_array($productid, $ids);
    }

    /**
     * Apply the discount to eligible lines, in place.
     *
     * @param \stdClass $promo
     * @param array $lines
     * @return float total discount
     */
    public static function apply(\stdClass $promo, array $lines): float {
        $total = 0.0;
        foreach ($lines as $line) {
            if (!self::covers($promo, (int)$line->product->id)) {
                continue;
            }
            $unit = (float)$line->unitprice;
            if ($promo->discounttype === 'fixed') {
                $new = max(0.0, $unit - (float)$promo->amount);
            } else {
                $new = $unit * (1 - min(100.0, (float)$promo->amount) / 100);
            }
            $new = round($new, 2);
            $line->discount = round(($unit - $new) * $line->quantity, 2);
            $line->unitprice = $new;
            $line->linetotal = round($new * $line->quantity, 2);
            $line->promoid = (int)$promo->id;
            $total += $line->discount;
        }
        return round($total, 2);
    }

    /**
     * Count one use of a promo.
     *
     * @param int $promoid
     */
    public static function record_use(int $promoid): void {
        global $DB;
        $DB->execute('UPDATE {local_sellcourses_promo} SET uses = uses + 1 WHERE id = :id', ['id' => $promoid]);
    }

    /**
     * A short description of the discount, e.g. "15% off" or "$20.00 off each seat".
     *
     * @param \stdClass $promo
     * @return string
     */
    public static function describe(\stdClass $promo): string {
        if ($promo->discounttype === 'fixed') {
            return get_string('promo_fixedoff', 'local_sellcourses', ui::money((float)$promo->amount));
        }
        return get_string('promo_pctoff', 'local_sellcourses', format_float((float)$promo->amount, -1));
    }
}
