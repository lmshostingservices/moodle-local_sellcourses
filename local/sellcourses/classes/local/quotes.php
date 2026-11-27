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
 * Quotes for private and on-site training.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Quotes: request, price, send, reserve a date, accept and convert to a booking with no re-entry.
 *
 * Statuses: requested, draft, sent, accepted (converted to an order), declined, expired.
 */
class quotes {
    /**
     * Create a quote request.
     *
     * @param \stdClass $data productid, userid, customerid, participants, location, preferreddates, notes, traveldistance
     * @return \stdClass the quote
     */
    public static function request(\stdClass $data): \stdClass {
        global $DB;
        $now = time();
        $quote = (object)[
            'reference' => self::new_reference(),
            'customerid' => (int)$data->customerid,
            'userid' => (int)$data->userid,
            'productid' => (int)$data->productid,
            'status' => 'requested',
            'participants' => max(1, (int)$data->participants),
            'location' => $data->location ?? null,
            'preferreddates' => $data->preferreddates ?? null,
            'notes' => $data->notes ?? null,
            'days' => max(1, (int)($data->days ?? 1)),
            'traveldistance' => max(0, (int)($data->traveldistance ?? 0)),
            'proposeddate' => (int)($data->proposeddate ?? 0),
            'subtotal' => 0, 'gst' => 0, 'total' => 0,
            'validuntil' => 0,
            'token' => random_string(40),
            'sessionid' => 0, 'orderid' => 0, 'timesent' => 0, 'timeaccepted' => 0,
            'timecreated' => $now, 'timemodified' => $now,
        ];
        $quote->id = $DB->insert_record('local_sellcourses_quote', $quote);
        self::recalculate($quote);
        return $DB->get_record('local_sellcourses_quote', ['id' => $quote->id], '*', MUST_EXIST);
    }

    /**
     * Build the standard lines for a quote from the product's private training rates.
     *
     * Day rate x days (trainer), participants x per-head price, a top-up to the minimum charge,
     * and travel beyond the free distance (there and back).
     *
     * @param \stdClass $quote
     * @param \stdClass $product
     * @return array of line objects (type, description, quantity, unitprice, gstfree)
     */
    public static function standard_lines(\stdClass $quote, \stdClass $product): array {
        $lines = [];
        $name = format_string($product->name);
        $gstfree = (int)$product->gstfree;
        if ((float)$product->dayrate > 0) {
            $lines[] = (object)['type' => 'dayrate', 'description' => get_string('quoteline_dayrate', 'local_sellcourses', $name),
                'quantity' => (int)$quote->days, 'unitprice' => (float)$product->dayrate, 'gstfree' => $gstfree];
        }
        $perhead = (float)$product->privateperhead > 0 ? (float)$product->privateperhead
            : ((float)$product->dayrate > 0 ? 0.0 : (float)$product->price);
        if ($perhead > 0) {
            $lines[] = (object)['type' => 'perhead', 'description' => get_string('quoteline_perhead', 'local_sellcourses', $name),
                'quantity' => (int)$quote->participants, 'unitprice' => $perhead, 'gstfree' => $gstfree];
        }
        $sum = array_sum(array_map(fn($l) => $l->quantity * $l->unitprice, $lines));
        if ((float)$product->minimumcharge > $sum) {
            $lines[] = (object)['type' => 'minimum', 'description' => get_string(
                'quoteline_minimum',
                'local_sellcourses',
                ui::money((float)$product->minimumcharge)
            ), 'quantity' => 1,
                'unitprice' => round((float)$product->minimumcharge - $sum, 2), 'gstfree' => $gstfree];
        }
        $free = (int)get_config('local_sellcourses', 'travelfreekm');
        $rate = (float)get_config('local_sellcourses', 'travelrate');
        $km = max(0, (int)$quote->traveldistance - $free) * 2;
        if ($km > 0 && $rate > 0) {
            $lines[] = (object)['type' => 'travel', 'description' => get_string('quoteline_travel', 'local_sellcourses', $km),
                'quantity' => $km, 'unitprice' => $rate, 'gstfree' => 0];
        }
        return $lines;
    }

    /**
     * Replace a quote's lines with the standard calculation and update its totals.
     *
     * @param \stdClass $quote
     */
    public static function recalculate(\stdClass $quote): void {
        global $DB;
        $product = $DB->get_record('local_sellcourses_product', ['id' => $quote->productid], '*', MUST_EXIST);
        self::save_lines($quote, self::standard_lines($quote, $product));
    }

    /**
     * Save lines and totals.
     *
     * @param \stdClass $quote
     * @param array $lines
     */
    public static function save_lines(\stdClass $quote, array $lines): void {
        global $DB;
        $DB->delete_records('local_sellcourses_quoteline', ['quoteid' => $quote->id]);
        $calc = [];
        foreach (array_values($lines) as $i => $l) {
            $l->linetotal = round((float)$l->quantity * (float)$l->unitprice, 2);
            $DB->insert_record('local_sellcourses_quoteline', (object)['quoteid' => $quote->id, 'type' => $l->type,
                'description' => \core_text::substr($l->description, 0, 255), 'quantity' => $l->quantity,
                'unitprice' => round((float)$l->unitprice, 2), 'linetotal' => $l->linetotal, 'gstfree' => (int)$l->gstfree,
                'sortorder' => $i]);
            $calc[] = $l;
        }
        [$subtotal, $gst, $total] = pricing::totals($calc);
        $DB->update_record('local_sellcourses_quote', (object)['id' => $quote->id, 'subtotal' => $subtotal, 'gst' => $gst,
            'total' => $total, 'timemodified' => time()]);
    }

    /**
     * Lines of a quote.
     *
     * @param int $quoteid
     * @return array
     */
    public static function lines(int $quoteid): array {
        global $DB;
        return array_values($DB->get_records('local_sellcourses_quoteline', ['quoteid' => $quoteid], 'sortorder, id'));
    }

    /**
     * Send a quote to the customer.
     *
     * @param int $quoteid
     */
    public static function send(int $quoteid): void {
        global $DB;
        $quote = $DB->get_record('local_sellcourses_quote', ['id' => $quoteid], '*', MUST_EXIST);
        $days = max(1, (int)get_config('local_sellcourses', 'quotevaliddays'));
        $quote->status = 'sent';
        $quote->timesent = time();
        $quote->validuntil = time() + $days * DAYSECS;
        $quote->timemodified = time();
        $DB->update_record('local_sellcourses_quote', $quote);
        notifier::quote_sent($quote);
    }

    /**
     * Reserve a date for a quote: a private session that holds the trainer and room but sells nothing yet.
     *
     * @param int $quoteid
     * @param int $timestart
     * @param int|null $venueid
     * @return int session id
     */
    public static function reserve(int $quoteid, int $timestart, ?int $venueid = null): int {
        global $DB;
        $quote = $DB->get_record('local_sellcourses_quote', ['id' => $quoteid], '*', MUST_EXIST);
        $product = $DB->get_record('local_sellcourses_product', ['id' => $quote->productid], '*', MUST_EXIST);
        $customer = $DB->get_record('local_sellcourses_customer', ['id' => $quote->customerid]);
        $now = time();
        $record = (object)[
            'name' => format_string($product->name) . ' · ' . ($customer ? format_string($customer->name) : $quote->reference),
            'venueid' => $venueid ?: null,
            'timestart' => $timestart,
            'timeend' => $timestart + ((int)$quote->days - 1) * DAYSECS + (int)(7.5 * HOURSECS),
            'capacity' => (int)$quote->participants,
            'minseats' => 0, 'bookopen' => 0, 'bookclose' => 0, 'cutoffhours' => 0,
            'private' => 1,
            'status' => 'reserved',
            'notes' => $quote->location,
            'quoteid' => $quote->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        if ($quote->sessionid && ($existing = $DB->get_record('local_sellcourses_session', ['id' => $quote->sessionid]))) {
            $record->id = $existing->id;
            $DB->update_record('local_sellcourses_session', $record);
            $sessionid = (int)$existing->id;
        } else {
            $sessionid = $DB->insert_record('local_sellcourses_session', $record);
        }
        if (!$DB->record_exists('local_sellcourses_offer', ['sessionid' => $sessionid, 'productid' => $product->id])) {
            $DB->insert_record('local_sellcourses_offer', (object)['sessionid' => $sessionid, 'productid' => $product->id,
                'price' => null]);
        }
        $DB->update_record('local_sellcourses_quote', (object)['id' => $quote->id, 'sessionid' => $sessionid,
            'proposeddate' => $timestart, 'timemodified' => $now]);
        return $sessionid;
    }

    /**
     * Whether a quote can be accepted now.
     *
     * @param \stdClass $quote
     * @return bool
     */
    public static function can_accept(\stdClass $quote): bool {
        return $quote->status === 'sent' && $quote->validuntil >= time() && $quote->proposeddate > time();
    }

    /**
     * Accept a quote: confirm the private session and create the order and invoice from the quote lines.
     *
     * @param int $quoteid
     * @param \stdClass $user the person accepting
     * @param string $ponumber
     * @param array $terms terms accepted
     * @return \stdClass the order
     */
    public static function accept(int $quoteid, \stdClass $user, string $ponumber = '', array $terms = []): \stdClass {
        global $DB;
        $quote = $DB->get_record('local_sellcourses_quote', ['id' => $quoteid], '*', MUST_EXIST);
        if (!self::can_accept($quote)) {
            throw new \moodle_exception('error_quotenotopen', 'local_sellcourses');
        }
        $sessionid = $quote->sessionid ?: self::reserve($quoteid, (int)$quote->proposeddate);
        $DB->set_field('local_sellcourses_session', 'status', 'scheduled', ['id' => $sessionid]);
        $session = $DB->get_record('local_sellcourses_session', ['id' => $sessionid], '*', MUST_EXIST);
        $product = $DB->get_record('local_sellcourses_product', ['id' => $quote->productid], '*', MUST_EXIST);
        $customer = $DB->get_record('local_sellcourses_customer', ['id' => $quote->customerid], '*', MUST_EXIST);
        $offer = $DB->get_record(
            'local_sellcourses_offer',
            ['sessionid' => $sessionid, 'productid' => $product->id],
            '*',
            MUST_EXIST
        );

        // The first line carries the seats; the others (trainer day rate, travel, minimum) carry no seats.
        $lines = [];
        $qlines = self::lines($quote->id);
        $seatline = null;
        foreach ($qlines as $ql) {
            if ($ql->type === 'perhead' && !$seatline) {
                $seatline = $ql;
            }
        }
        if (!$seatline) {
            $lines[] = (object)['offerid' => $offer->id, 'offer' => $offer, 'product' => $product, 'session' => $session,
                'quantity' => (int)$quote->participants, 'unitprice' => 0.0, 'listprice' => 0.0, 'linetotal' => 0.0,
                'gstfree' => (int)$product->gstfree, 'description' => get_string(
                    'quoteline_seats',
                    'local_sellcourses',
                    (int)$quote->participants
                )];
        }
        foreach ($qlines as $ql) {
            $isseats = $seatline && $ql->id == $seatline->id;
            $lines[] = (object)['offerid' => $offer->id, 'offer' => $offer, 'product' => $product, 'session' => $session,
                'quantity' => $isseats ? (int)$quote->participants : (float)$ql->quantity,
                'unitprice' => (float)$ql->unitprice, 'listprice' => (float)$ql->unitprice, 'linetotal' => (float)$ql->linetotal,
                'gstfree' => (int)$ql->gstfree, 'noseats' => !$isseats, 'description' => $ql->description];
        }
        $cardenabled = ($account = (int)get_config('local_sellcourses', 'paymentaccount'))
            && $DB->get_field('payment_accounts', 'enabled', ['id' => $account]);
        $path = (!empty($customer->creditapproved) || !$cardenabled) ? order_manager::PATH_INVOICE : order_manager::PATH_CARD;
        $order = order_manager::create($lines, $user, $customer, $path, [
            'ponumber' => $ponumber ?: null,
            'terms' => $terms,
            'quoteid' => $quote->id,
            'notes' => get_string('fromquote', 'local_sellcourses', $quote->reference),
        ]);
        $DB->update_record('local_sellcourses_quote', (object)['id' => $quote->id, 'status' => 'accepted',
            'orderid' => $order->id, 'sessionid' => $sessionid, 'timeaccepted' => time(), 'timemodified' => time()]);
        return $order;
    }

    /**
     * Decline a quote and release any reserved date.
     *
     * @param int $quoteid
     * @param string $status declined or expired
     */
    public static function close(int $quoteid, string $status = 'declined'): void {
        global $DB;
        $quote = $DB->get_record('local_sellcourses_quote', ['id' => $quoteid], '*', MUST_EXIST);
        $DB->update_record('local_sellcourses_quote', (object)['id' => $quote->id, 'status' => $status,
            'timemodified' => time()]);
        if ($quote->sessionid) {
            $DB->set_field_select(
                'local_sellcourses_session',
                'status',
                'cancelled',
                "id = :id AND status = 'reserved'",
                ['id' => $quote->sessionid]
            );
        }
    }

    /**
     * Expire sent quotes past their valid-until date.
     *
     * @param int|null $now
     * @return int
     */
    public static function expire(?int $now = null): int {
        global $DB;
        $now = $now ?? time();
        $ids = $DB->get_fieldset_select(
            'local_sellcourses_quote',
            'id',
            "status = 'sent' AND validuntil > 0 AND validuntil < :now",
            ['now' => $now]
        );
        foreach ($ids as $id) {
            self::close((int)$id, 'expired');
        }
        return count($ids);
    }

    /**
     * A unique quote reference, e.g. Q-4K7M2P.
     *
     * @return string
     */
    public static function new_reference(): string {
        global $DB;
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $ref = 'Q-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while ($DB->record_exists('local_sellcourses_quote', ['reference' => $ref]));
        return $ref;
    }
}
