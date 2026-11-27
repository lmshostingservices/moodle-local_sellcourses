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
 * Order lifecycle: hold, confirm, pay, cancel, expire, nominate.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Order lifecycle.
 *
 * Order statuses: held (awaiting card payment), confirmed (booked, unpaid on invoice),
 * paid, cancelled, expired. Seat statuses: held, booked, attended, cancelled, expired.
 */
class order_manager {
    /** Payment paths. */
    const PATH_CARD = 'card';
    /** Pay by invoice (approved customers). */
    const PATH_INVOICE = 'invoice';
    /** Nothing to pay. */
    const PATH_FREE = 'free';
    /** Admin booking paid outside Moodle (bank, PayID, Square). */
    const PATH_EXTERNAL = 'external';

    /**
     * Find or create the person customer record for a user.
     *
     * @param \stdClass $user
     * @return \stdClass customer
     */
    public static function person_customer(\stdClass $user): \stdClass {
        global $DB;
        $sql = "SELECT c.* FROM {local_sellcourses_customer} c
                  JOIN {local_sellcourses_custuser} cu ON cu.customerid = c.id
                 WHERE cu.userid = :userid AND c.type = 'person'";
        $existing = $DB->get_records_sql($sql, ['userid' => $user->id], 0, 1);
        if ($existing) {
            return reset($existing);
        }
        $id = self::create_customer((object)['type' => 'person', 'name' => fullname($user), 'billingemail' => $user->email]);
        self::link_user($id, $user->id, 'admin');
        return $DB->get_record('local_sellcourses_customer', ['id' => $id], '*', MUST_EXIST);
    }

    /**
     * Whether a purchase order number fits a customer's format.
     *
     * In the format, # is any digit, A is any letter, ? is any character, and anything else must match exactly
     * (letters ignore case). For example PO-###### matches PO-004512.
     *
     * @param string $format
     * @param string $ponumber
     * @return bool
     */
    public static function po_matches(string $format, string $ponumber): bool {
        $regex = '';
        foreach (preg_split('//u', trim($format), -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            if ($ch === '#') {
                $regex .= '[0-9]';
            } else if ($ch === 'A') {
                $regex .= '[A-Za-z]';
            } else if ($ch === '?') {
                $regex .= '.';
            } else {
                $regex .= preg_quote($ch, '/');
            }
        }
        return (bool)preg_match('/^' . $regex . '$/iu', trim($ponumber));
    }

    /**
     * Companies a user administers.
     *
     * @param int $userid
     * @return array
     */
    public static function user_companies(int $userid): array {
        global $DB;
        $sql = "SELECT c.* FROM {local_sellcourses_customer} c
                  JOIN {local_sellcourses_custuser} cu ON cu.customerid = c.id
                 WHERE cu.userid = :userid AND c.type = 'company' AND cu.role IN ('admin', 'accounts')
              ORDER BY c.name";
        return $DB->get_records_sql($sql, ['userid' => $userid]);
    }

    /**
     * Create a customer.
     *
     * @param \stdClass $data
     * @return int id
     */
    public static function create_customer(\stdClass $data): int {
        global $DB;
        $now = time();
        $record = (object)array_merge([
            'type' => 'person', 'name' => '', 'abn' => null, 'billingemail' => null, 'phone' => null,
            'paymentterms' => (int)get_config('local_sellcourses', 'paymentterms') ?: 14,
            'creditapproved' => 0, 'porequired' => 0, 'clientportalid' => null, 'xeroid' => null,
            'timecreated' => $now, 'timemodified' => $now,
        ], (array)$data);
        return $DB->insert_record('local_sellcourses_customer', $record);
    }

    /**
     * Link a user to a customer.
     *
     * @param int $customerid
     * @param int $userid
     * @param string $role admin, accounts or employee
     */
    public static function link_user(int $customerid, int $userid, string $role): void {
        global $DB;
        if (!$DB->record_exists('local_sellcourses_custuser', ['customerid' => $customerid, 'userid' => $userid])) {
            $DB->insert_record('local_sellcourses_custuser', (object)['customerid' => $customerid, 'userid' => $userid,
                'role' => $role, 'timecreated' => time()]);
        }
    }

    /**
     * Whether a user may view and manage an order.
     *
     * @param \stdClass $order
     * @param int $userid
     * @return bool
     */
    public static function can_manage(\stdClass $order, int $userid): bool {
        global $DB;
        if ($order->bookerid == $userid || has_capability('local/sellcourses:manageorders', \context_system::instance())) {
            return true;
        }
        return $DB->record_exists_select(
            'local_sellcourses_custuser',
            "customerid = :c AND userid = :u AND role IN ('admin', 'accounts')",
            ['c' => $order->customerid, 'u' => $userid]
        );
    }

    /**
     * Create an order from cart lines, holding the seats.
     *
     * @param array $lines cart lines from cart::lines()
     * @param \stdClass $booker
     * @param \stdClass $customer
     * @param string $path payment path
     * @param array $options ponumber, attendees (line index => list of [firstname, lastname, email]), terms, notes,
     *                       complimentary (bool), quoteid, paymentref
     * @return \stdClass the order after any automatic confirmation
     */
    public static function create(
        array $lines,
        \stdClass $booker,
        \stdClass $customer,
        string $path,
        array $options = []
    ): \stdClass {
        global $DB;
        if (!$lines) {
            throw new \moodle_exception('error_emptycart', 'local_sellcourses');
        }
        $requests = [];
        foreach ($lines as $line) {
            if (empty($line->noseats)) {
                $requests[$line->session->id] = ($requests[$line->session->id] ?? 0) + $line->quantity;
            }
        }
        if (!empty($options['complimentary'])) {
            foreach ($lines as $line) {
                $line->unitprice = 0.0;
                $line->linetotal = 0.0;
            }
        }
        $promoid = 0;
        $discount = 0.0;
        foreach ($lines as $line) {
            if (!empty($line->promoid)) {
                $promoid = (int)$line->promoid;
                $discount += (float)($line->discount ?? 0);
            }
        }
        $brandid = (int)(reset($lines)->product->brandid ?? 0);
        [$subtotal, $gst, $total] = pricing::totals($lines);
        if ($total <= 0) {
            $path = self::PATH_FREE;
        }

        $orderid = capacity::with_seats($requests, function () use (
            $lines,
            $booker,
            $customer,
            $path,
            $options,
            $subtotal,
            $gst,
            $total,
            $promoid,
            $discount,
            $brandid
) {
            global $DB;
            $now = time();
            $hold = $now + max(1, (int)get_config('local_sellcourses', 'holdminutes')) * MINSECS;
            $transaction = $DB->start_delegated_transaction();
            $orderid = $DB->insert_record('local_sellcourses_order', (object)[
                'reference' => self::new_reference(),
                'customerid' => $customer->id,
                'bookerid' => $booker->id,
                'status' => 'held',
                'paymentpath' => $path,
                'subtotal' => $subtotal,
                'gst' => $gst,
                'total' => $total,
                'currency' => pricing::currency(),
                'ponumber' => $options['ponumber'] ?? null,
                'holdexpiry' => $hold,
                'notes' => $options['notes'] ?? null,
                'promoid' => $promoid,
                'discount' => round($discount, 2),
                'quoteid' => (int)($options['quoteid'] ?? 0),
                'brandid' => $brandid,
                'invoiceid' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            foreach (array_values($lines) as $index => $line) {
                $lineid = $DB->insert_record('local_sellcourses_orderline', (object)[
                    'orderid' => $orderid,
                    'offerid' => $line->offerid,
                    'sessionid' => $line->session->id,
                    'productid' => $line->product->id,
                    'quantity' => (int)round((float)$line->quantity),
                    'unitprice' => $line->unitprice,
                    'listprice' => $line->listprice ?? $line->unitprice,
                    'linetotal' => $line->linetotal,
                    'gstfree' => $line->gstfree,
                    'description' => \core_text::substr($line->description ?? (format_string($line->product->name) . ' | ' .
                        ui::session_dates($line->session)), 0, 255),
                ]);
                if (!empty($line->noseats)) {
                    continue;
                }
                $attendees = array_values($options['attendees'][$index] ?? []);
                for ($i = 0; $i < $line->quantity; $i++) {
                    $seatid = $DB->insert_record('local_sellcourses_seat', (object)[
                        'orderid' => $orderid,
                        'orderlineid' => $lineid,
                        'sessionid' => $line->session->id,
                        'productid' => $line->product->id,
                        'userid' => null,
                        'status' => 'held',
                        'holdexpiry' => $hold,
                        'timecreated' => $now,
                        'timemodified' => $now,
                    ]);
                    $a = $attendees[$i] ?? null;
                    if ($a && !empty($a['email'])) {
                        // Named at checkout: stored until the order is confirmed.
                        $DB->insert_record('local_sellcourses_invite', (object)[
                            'seatid' => $seatid,
                            'email' => \core_text::strtolower(trim($a['email'])),
                            'firstname' => trim($a['firstname'] ?? ''),
                            'lastname' => trim($a['lastname'] ?? ''),
                            'token' => random_string(40),
                            'status' => 'named',
                            'expires' => 0,
                            'timecreated' => $now,
                        ]);
                    }
                }
            }
            $transaction->allow_commit();
            return $orderid;
        });

        if (!empty($options['terms'])) {
            terms_manager::record($options['terms'], $booker->id, $customer->id, $orderid);
        }
        if ($promoid) {
            promo::record_use($promoid);
        }
        waitlist::mark_booked((int)$booker->id, array_keys($requests));
        $order = $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
        if ($path === self::PATH_FREE || $path === self::PATH_INVOICE) {
            self::confirm($orderid);
            // Read the account again: its invoice timing may have changed since the caller loaded it.
            $account = $DB->get_record('local_sellcourses_customer', ['id' => $customer->id]) ?: $customer;
            if ($path === self::PATH_INVOICE && invoicing::invoice_now($order, $account)) {
                self::create_invoice($orderid);
            }
        } else if ($path === self::PATH_EXTERNAL) {
            self::confirm($orderid);
            self::create_invoice($orderid);
            self::mark_paid($orderid, null, $options['paymentref'] ?? '');
        }
        return $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
    }

    /**
     * Confirm an order: book the seats and enrol named attendees.
     *
     * @param int $orderid
     */
    public static function confirm(int $orderid): void {
        global $DB;
        $order = $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
        if (in_array($order->status, ['confirmed', 'paid', 'cancelled'])) {
            return;
        }
        $now = time();
        $transaction = $DB->start_delegated_transaction();
        $DB->execute("UPDATE {local_sellcourses_seat} SET status = 'booked', holdexpiry = 0, timemodified = :now
                       WHERE orderid = :orderid AND status IN ('held', 'expired')", ['now' => $now, 'orderid' => $orderid]);
        $DB->update_record('local_sellcourses_order', (object)['id' => $orderid, 'status' => 'confirmed', 'holdexpiry' => 0,
            'timeconfirmed' => $now, 'timemodified' => $now]);
        $transaction->allow_commit();

        // Attendees named at checkout get accounts and enrolments now.
        $sql = "SELECT i.* FROM {local_sellcourses_invite} i
                  JOIN {local_sellcourses_seat} s ON s.id = i.seatid
                 WHERE s.orderid = :orderid AND i.status = 'named'";
        foreach ($DB->get_records_sql($sql, ['orderid' => $orderid]) as $invite) {
            [$user] = users::find_or_create($invite->email, $invite->firstname, $invite->lastname);
            self::assign_seat((int)$invite->seatid, (int)$user->id);
            $DB->set_field('local_sellcourses_invite', 'status', 'accepted', ['id' => $invite->id]);
        }
        $order = $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
        \local_sellcourses\event\order_confirmed::create([
            'objectid' => $orderid,
            'context' => \context_system::instance(),
            'relateduserid' => $order->bookerid,
            'other' => ['reference' => $order->reference],
        ])->trigger();
        notifier::booking_confirmed($order);
    }

    /**
     * Assign an attendee to a booked seat and enrol them.
     *
     * @param int $seatid
     * @param int $userid
     */
    public static function assign_seat(int $seatid, int $userid): void {
        global $DB;
        $seat = $DB->get_record('local_sellcourses_seat', ['id' => $seatid], '*', MUST_EXIST);
        if ($seat->userid && $seat->userid != $userid && $seat->status === 'booked') {
            enroller::unenrol_seat($seat);
        }
        $seat->userid = $userid;
        $seat->timemodified = time();
        $DB->update_record('local_sellcourses_seat', $seat);
        if ($seat->status === 'booked') {
            enroller::enrol_seat($seat);
            notifier::enrolled($seat);
        }
    }

    /**
     * Mark an order paid (card payment delivered or payment recorded by an admin).
     *
     * @param int $orderid
     * @param int|null $paymentid core payments id
     * @param string $reference external payment reference
     */
    public static function mark_paid(int $orderid, ?int $paymentid = null, string $reference = ''): void {
        global $DB;
        $order = $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
        if ($order->status === 'paid') {
            return;
        }
        if ($order->status !== 'confirmed') {
            // A payment always wins: re-book seats even if the hold had lapsed.
            self::confirm($orderid);
        }
        $now = time();
        $DB->update_record('local_sellcourses_order', (object)['id' => $orderid, 'status' => 'paid', 'timepaid' => $now,
            'paymentid' => $paymentid, 'timemodified' => $now]);
        $order = $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
        $invoice = invoicing::for_order($order);
        if (!$invoice) {
            self::create_invoice($orderid);
            $invoice = invoicing::for_order($DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST));
        }
        if (!$invoice->consolidated && $invoice->status !== 'paid') {
            $DB->update_record('local_sellcourses_invoice', (object)['id' => $invoice->id, 'status' => 'paid',
                'timepaid' => $now, 'paymentref' => $reference ?: ($paymentid ? 'Card payment ' . $paymentid : null)]);
        }
        \local_sellcourses\event\order_paid::create([
            'objectid' => $orderid,
            'context' => \context_system::instance(),
            'relateduserid' => $order->bookerid,
            'other' => ['reference' => $order->reference],
        ])->trigger();
    }

    /**
     * Create the invoice for an order now, whatever the customer's invoice timing.
     *
     * @param int $orderid
     * @return int invoice id
     */
    public static function create_invoice(int $orderid): int {
        return invoicing::create_for_order($orderid);
    }

    /**
     * Cancel an order, free its seats and remove enrolments.
     *
     * @param int $orderid
     * @param string $note reason or refund reference
     */
    public static function cancel(int $orderid, string $note = ''): void {
        global $DB;
        $order = $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
        if ($order->status === 'cancelled') {
            return;
        }
        $now = time();
        foreach ($DB->get_records('local_sellcourses_seat', ['orderid' => $orderid]) as $seat) {
            $wasbooked = $seat->status === 'booked';
            $DB->update_record('local_sellcourses_seat', (object)['id' => $seat->id, 'status' => 'cancelled',
                'holdexpiry' => 0, 'timemodified' => $now]);
            if ($wasbooked) {
                $seat->status = 'cancelled';
                enroller::unenrol_seat($seat);
            }
        }
        $notes = trim(($order->notes ? $order->notes . "\n" : '') . $note);
        $DB->update_record('local_sellcourses_order', (object)['id' => $orderid, 'status' => 'cancelled',
            'notes' => $notes ?: null, 'timemodified' => $now]);
        invoicing::on_cancel($order, $note);
        waitlist::offer_freed(array_unique(array_map(
            fn($s) => (int)$s->sessionid,
            $DB->get_records('local_sellcourses_seat', ['orderid' => $orderid], '', 'id, sessionid')
        )));
    }

    /**
     * Release seats on card orders whose hold has expired.
     *
     * @param int|null $now
     * @return int orders expired
     */
    public static function expire_holds(?int $now = null): int {
        global $DB;
        $now = $now ?? time();
        $orders = $DB->get_records_select(
            'local_sellcourses_order',
            "status = 'held' AND holdexpiry > 0 AND holdexpiry < :now",
            ['now' => $now],
            '',
            'id'
        );
        foreach ($orders as $order) {
            $transaction = $DB->start_delegated_transaction();
            $DB->execute("UPDATE {local_sellcourses_seat} SET status = 'expired', timemodified = :now
                           WHERE orderid = :orderid AND status = 'held'", ['now' => $now, 'orderid' => $order->id]);
            $DB->update_record('local_sellcourses_order', (object)['id' => $order->id, 'status' => 'expired',
                'timemodified' => $now]);
            $transaction->allow_commit();
            waitlist::offer_freed(array_unique(array_map(
                fn($s) => (int)$s->sessionid,
                $DB->get_records('local_sellcourses_seat', ['orderid' => $order->id], '', 'id, sessionid')
            )));
        }
        return count($orders);
    }

    /**
     * Name an attendee for an unnamed seat, either directly or by sending them an invite.
     *
     * @param int $seatid
     * @param string $firstname
     * @param string $lastname
     * @param string $email
     * @param bool $invite send a self-registration link instead of creating the account now
     */
    public static function nominate(int $seatid, string $firstname, string $lastname, string $email, bool $invite): void {
        global $DB;
        $seat = $DB->get_record('local_sellcourses_seat', ['id' => $seatid], '*', MUST_EXIST);
        $order = $DB->get_record('local_sellcourses_order', ['id' => $seat->orderid], '*', MUST_EXIST);
        if (!$invite) {
            [$user] = users::find_or_create($email, $firstname, $lastname);
            self::assign_seat($seatid, (int)$user->id);
            return;
        }
        $DB->delete_records_select('local_sellcourses_invite', "seatid = :s AND status = 'pending'", ['s' => $seatid]);
        $days = max(1, (int)get_config('local_sellcourses', 'invitedays'));
        $record = (object)[
            'seatid' => $seatid,
            'email' => \core_text::strtolower(trim($email)),
            'firstname' => trim($firstname),
            'lastname' => trim($lastname),
            'token' => random_string(40),
            'status' => 'pending',
            'expires' => time() + $days * DAYSECS,
            'timecreated' => time(),
        ];
        $record->id = $DB->insert_record('local_sellcourses_invite', $record);
        notifier::invite($record, $order);
    }

    /**
     * Unnamed booked seats of an order.
     *
     * @param int $orderid
     * @return int
     */
    public static function unnamed_count(int $orderid): int {
        global $DB;
        return $DB->count_records_select(
            'local_sellcourses_seat',
            "orderid = :o AND status = 'booked' AND userid IS NULL",
            ['o' => $orderid]
        );
    }

    /**
     * A unique order reference, e.g. SC-7K4Q2M.
     *
     * @return string
     */
    public static function new_reference(): string {
        global $DB;
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $ref = 'SC-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while ($DB->record_exists('local_sellcourses_order', ['reference' => $ref]));
        return $ref;
    }

    /**
     * The next invoice number, e.g. INV-001042.
     *
     * @return string
     */
    public static function next_invoice_number(): string {
        global $DB;
        $prefix = (string)get_config('local_sellcourses', 'invoiceprefix');
        $factory = \core\lock\lock_config::get_lock_factory('local_sellcourses');
        $lock = $factory->get_lock('invoicenumber', 10);
        try {
            $next = max(1, (int)get_config('local_sellcourses', 'nextinvoice'));
            do {
                $number = $prefix . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
                $next++;
            } while ($DB->record_exists('local_sellcourses_invoice', ['number' => $number]));
            set_config('nextinvoice', $next, 'local_sellcourses');
            return $number;
        } finally {
            if ($lock) {
                $lock->release();
            }
        }
    }

    /**
     * Display status: a held card order shows as awaiting payment, an unpaid invoice past due as overdue.
     *
     * @param \stdClass $order
     * @return string
     */
    public static function display_status(\stdClass $order): string {
        return $order->status === 'held' ? 'awaitingpayment' : $order->status;
    }
}
