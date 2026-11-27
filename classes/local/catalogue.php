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
 * What's on sale: products and their open dates, for the shop and the website feed.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Catalogue queries shared by the shop page and the JSON feed.
 */
class catalogue {
    /**
     * Visible products, optionally for one brand.
     *
     * @param int|null $brandid null for all brands, 0 for the main brand
     * @param string $code only this product code
     * @return array
     */
    public static function products(?int $brandid = null, string $code = ''): array {
        global $DB;
        $params = ['visible' => 1];
        if ($brandid !== null) {
            $params['brandid'] = $brandid;
        }
        if ($code !== '') {
            $params['code'] = $code;
        }
        return $DB->get_records('local_sellcourses_product', $params, 'sortorder, name');
    }

    /**
     * Upcoming public sessions for a product with their offer, state and seats left.
     *
     * @param \stdClass $product
     * @param bool $openonly leave out closed sessions
     * @return array of objects: session, offer, available, state, price
     */
    public static function sessions(\stdClass $product, bool $openonly = true): array {
        global $DB;
        $sql = "SELECT s.*, o.id AS offerid, o.price AS offerprice
                  FROM {local_sellcourses_session} s
                  JOIN {local_sellcourses_offer} o ON o.sessionid = s.id
                 WHERE o.productid = :pid AND s.status = 'scheduled' AND s.private = 0 AND s.timestart > :now
              ORDER BY s.timestart";
        $out = [];
        foreach ($DB->get_records_sql($sql, ['pid' => $product->id, 'now' => time()]) as $s) {
            $available = capacity::available($s);
            $state = capacity::state($s, $available);
            if ($openonly && $state === 'closed') {
                continue;
            }
            $offer = (object)['id' => $s->offerid, 'sessionid' => $s->id, 'productid' => $product->id, 'price' => $s->offerprice];
            $out[] = (object)['session' => $s, 'offer' => $offer, 'available' => max(0, $available), 'state' => $state,
                'price' => pricing::price_for($offer, $product, null, $s)];
        }
        return $out;
    }

    /**
     * The public JSON feed.
     *
     * @param int|null $brandid
     * @param string $code
     * @param int $limit dates per product
     * @return array
     */
    public static function feed(?int $brandid = null, string $code = '', int $limit = 6): array {
        global $DB, $SITE;
        $venues = $DB->get_records_menu('local_sellcourses_venue', null, '', 'id, name');
        $products = [];
        foreach (self::products($brandid, $code) as $p) {
            $dates = [];
            foreach (array_slice(self::sessions($p), 0, max(1, $limit)) as $row) {
                $s = $row->session;
                $dates[] = [
                    'id' => (int)$s->id,
                    'start' => userdate($s->timestart, '%Y-%m-%dT%H:%M', 99, false),
                    'end' => userdate($s->timeend, '%Y-%m-%dT%H:%M', 99, false),
                    'timestart' => (int)$s->timestart,
                    'label' => userdate($s->timestart, get_string('strftimedaydatetime', 'langconfig')),
                    'venue' => $s->venueid ? format_string($venues[$s->venueid] ?? '') : '',
                    'seatsleft' => (int)$row->available,
                    'status' => $row->state,
                    'price' => round((float)$row->price->price, 2),
                    'listprice' => round((float)$row->price->listprice, 2),
                    'lastminute' => $row->price->reason === 'lastminute',
                    'bookurl' => (new \moodle_url('/local/sellcourses/product.php', ['id' => $p->id, 'session' => $s->id]))
                        ->out(false),
                ];
            }
            $products[] = [
                'id' => (int)$p->id,
                'code' => $p->code,
                'name' => format_string($p->name),
                'summary' => shorten_text(html_to_text(format_text($p->summary, $p->summaryformat), 0, false), 200),
                'delivery' => $p->delivery,
                'deliverylabel' => get_string('delivery_' . $p->delivery, 'local_sellcourses'),
                'duration' => format_string((string)$p->duration),
                'price' => round((float)$p->price, 2),
                'url' => (new \moodle_url('/local/sellcourses/product.php', ['id' => $p->id]))->out(false),
                'dates' => $dates,
            ];
        }
        return [
            'site' => format_string($SITE->fullname),
            'currency' => pricing::currency(),
            'gstinclusive' => (bool)get_config('local_sellcourses', 'gstinclusive'),
            'pricenote' => get_string(
                get_config('local_sellcourses', 'gstinclusive') ? 'feed_incgst' : 'feed_exgst',
                'local_sellcourses'
            ),
            'generated' => time(),
            'products' => $products,
        ];
    }
}
