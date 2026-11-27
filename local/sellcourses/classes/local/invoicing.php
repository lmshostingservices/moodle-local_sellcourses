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
 * Invoices, consolidated invoices and credit notes.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Invoices, consolidated invoices and credit notes.
 *
 * Invoice timing per customer: perbooking (an invoice for each order when it is confirmed), monthly (one consolidated
 * invoice on the 1st for last month's bookings) or aftercourse (one invoice per order once its training has finished).
 */
class invoicing {
    /** Invoice each order when it is confirmed. */
    const TIMING_PERBOOKING = 'perbooking';
    /** One consolidated invoice a month. */
    const TIMING_MONTHLY = 'monthly';
    /** Invoice once the training has finished. */
    const TIMING_AFTERCOURSE = 'aftercourse';

    /**
     * The invoice an order belongs to, if any.
     *
     * @param \stdClass $order
     * @return \stdClass|null
     */
    public static function for_order(\stdClass $order): ?\stdClass {
        global $DB;
        if (!empty($order->invoiceid)) {
            $invoice = $DB->get_record('local_sellcourses_invoice', ['id' => $order->invoiceid]);
            if ($invoice) {
                return $invoice;
            }
        }
        $invoice = $DB->get_record('local_sellcourses_invoice', ['orderid' => $order->id], '*', IGNORE_MULTIPLE);
        return $invoice ?: null;
    }

    /**
     * Whether an order on account should be invoiced now, given the customer's invoice timing.
     *
     * @param \stdClass $order
     * @param \stdClass $customer
     * @return bool
     */
    public static function invoice_now(\stdClass $order, \stdClass $customer): bool {
        if ($order->paymentpath !== order_manager::PATH_INVOICE) {
            return true;
        }
        return empty($customer->invoicetiming) || $customer->invoicetiming === self::TIMING_PERBOOKING;
    }

    /**
     * Create the invoice for one order.
     *
     * @param int $orderid
     * @return int invoice id
     */
    public static function create_for_order(int $orderid): int {
        global $DB;
        $order = $DB->get_record('local_sellcourses_order', ['id' => $orderid], '*', MUST_EXIST);
        if ($existing = self::for_order($order)) {
            return (int)$existing->id;
        }
        $customer = $DB->get_record('local_sellcourses_customer', ['id' => $order->customerid], '*', MUST_EXIST);
        $terms = $order->paymentpath === order_manager::PATH_INVOICE ? (int)$customer->paymentterms : 0;
        return self::issue($customer, [$order], $terms, false);
    }

    /**
     * Issue one invoice covering some orders.
     *
     * @param \stdClass $customer
     * @param array $orders order records
     * @param int $termsdays days until due
     * @param bool $consolidated
     * @return int invoice id
     */
    public static function issue(\stdClass $customer, array $orders, int $termsdays, bool $consolidated): int {
        global $DB;
        $now = time();
        $orders = array_values($orders);
        $subtotal = $gst = $total = 0.0;
        foreach ($orders as $o) {
            $subtotal += (float)$o->subtotal;
            $gst += (float)$o->gst;
            $total += (float)$o->total;
        }
        $transaction = $DB->start_delegated_transaction();
        $invoiceid = $DB->insert_record('local_sellcourses_invoice', (object)[
            'number' => order_manager::next_invoice_number(),
            'orderid' => $consolidated ? 0 : $orders[0]->id,
            'customerid' => $customer->id,
            'brandid' => (int)($orders[0]->brandid ?? 0),
            'status' => 'issued',
            'subtotal' => round($subtotal, 2),
            'total' => round($total, 2),
            'gst' => round($gst, 2),
            'currency' => $orders[0]->currency,
            'consolidated' => $consolidated ? 1 : 0,
            'timeissued' => $now,
            'timedue' => $now + max(0, $termsdays) * DAYSECS,
            'timepaid' => 0,
            'timecreated' => $now,
        ]);
        foreach ($orders as $o) {
            foreach ($DB->get_records('local_sellcourses_orderline', ['orderid' => $o->id], 'id') as $l) {
                $description = $consolidated ? $o->reference . ' · ' . $l->description : $l->description;
                if ($consolidated && $o->ponumber) {
                    $description .= ' · PO ' . $o->ponumber;
                }
                $DB->insert_record('local_sellcourses_invoiceline', (object)[
                    'invoiceid' => $invoiceid,
                    'orderid' => $o->id,
                    'description' => \core_text::substr($description, 0, 255),
                    'quantity' => $l->quantity,
                    'unitprice' => $l->unitprice,
                    'linetotal' => $l->linetotal,
                    'gst' => pricing::gst_for((float)$l->linetotal, !empty($l->gstfree)),
                    'gstfree' => $l->gstfree,
                ]);
            }
            $DB->set_field('local_sellcourses_order', 'invoiceid', $invoiceid, ['id' => $o->id]);
        }
        $transaction->allow_commit();
        return $invoiceid;
    }

    /**
     * Invoice lines, creating them from the order for invoices made before 2.0.
     *
     * @param \stdClass $invoice
     * @return array
     */
    public static function lines(\stdClass $invoice): array {
        global $DB;
        $lines = $DB->get_records('local_sellcourses_invoiceline', ['invoiceid' => $invoice->id], 'id');
        if ($lines || !$invoice->orderid) {
            return $lines;
        }
        $out = [];
        foreach ($DB->get_records('local_sellcourses_orderline', ['orderid' => $invoice->orderid], 'id') as $l) {
            $out[] = (object)['orderid' => $invoice->orderid, 'description' => $l->description, 'quantity' => $l->quantity,
                'unitprice' => $l->unitprice, 'linetotal' => $l->linetotal, 'gstfree' => $l->gstfree,
                'gst' => pricing::gst_for((float)$l->linetotal, !empty($l->gstfree))];
        }
        return $out;
    }

    /**
     * Orders an invoice covers.
     *
     * @param \stdClass $invoice
     * @return array
     */
    public static function orders(\stdClass $invoice): array {
        global $DB;
        $orders = $DB->get_records('local_sellcourses_order', ['invoiceid' => $invoice->id], 'timecreated');
        if (!$orders && $invoice->orderid) {
            $orders = $DB->get_records('local_sellcourses_order', ['id' => $invoice->orderid]);
        }
        return $orders;
    }

    /**
     * Mark an invoice paid, and every order on it.
     *
     * @param int $invoiceid
     * @param string $reference
     * @param int|null $paymentid
     */
    public static function mark_paid(int $invoiceid, string $reference = '', ?int $paymentid = null): void {
        global $DB;
        $invoice = $DB->get_record('local_sellcourses_invoice', ['id' => $invoiceid], '*', MUST_EXIST);
        if ($invoice->status !== 'paid') {
            $DB->update_record('local_sellcourses_invoice', (object)['id' => $invoiceid, 'status' => 'paid',
                'timepaid' => time(), 'paymentref' => \core_text::substr($reference, 0, 255) ?: null]);
        }
        foreach (self::orders($invoice) as $order) {
            if ($order->status === 'confirmed' || $order->status === 'held') {
                order_manager::mark_paid((int)$order->id, $paymentid, $reference);
            }
        }
    }

    /**
     * Deal with the invoice when an order is cancelled.
     *
     * An unpaid single-order invoice that never reached Xero is voided. Anything else gets a credit note.
     *
     * @param \stdClass $order
     * @param string $reason
     * @return int|null credit note id
     */
    public static function on_cancel(\stdClass $order, string $reason = ''): ?int {
        global $DB;
        $invoice = self::for_order($order);
        if (!$invoice || in_array($invoice->status, ['void', 'refunded'])) {
            return null;
        }
        if (!$invoice->consolidated && $invoice->status === 'issued' && empty($invoice->xeroid)) {
            $DB->set_field('local_sellcourses_invoice', 'status', 'void', ['id' => $invoice->id]);
            return null;
        }
        if (!$invoice->consolidated) {
            $DB->set_field(
                'local_sellcourses_invoice',
                'status',
                $invoice->status === 'paid' ? 'refunded' : 'void',
                ['id' => $invoice->id]
            );
        }
        return self::credit_note($invoice, $order, $reason);
    }

    /**
     * Raise a credit note for an order on an invoice.
     *
     * @param \stdClass $invoice
     * @param \stdClass $order
     * @param string $reason
     * @return int
     */
    public static function credit_note(\stdClass $invoice, \stdClass $order, string $reason): int {
        global $DB;
        if ($existing = $DB->get_record('local_sellcourses_creditnote', ['invoiceid' => $invoice->id, 'orderid' => $order->id])) {
            return (int)$existing->id;
        }
        return $DB->insert_record('local_sellcourses_creditnote', (object)[
            'number' => self::next_creditnote_number(),
            'invoiceid' => $invoice->id,
            'customerid' => $invoice->customerid,
            'orderid' => $order->id,
            'total' => $order->total,
            'gst' => $order->gst,
            'reason' => \core_text::substr($reason, 0, 255) ?: null,
            'status' => 'issued',
            'timecreated' => time(),
        ]);
    }

    /**
     * The next credit note number, e.g. CN-000012.
     *
     * @return string
     */
    public static function next_creditnote_number(): string {
        global $DB;
        $n = (int)$DB->count_records('local_sellcourses_creditnote') + 1;
        do {
            $number = 'CN-' . str_pad((string)$n, 6, '0', STR_PAD_LEFT);
            $n++;
        } while ($DB->record_exists('local_sellcourses_creditnote', ['number' => $number]));
        return $number;
    }

    /**
     * Orders on account still waiting to be invoiced.
     *
     * @param int|null $customerid only this customer
     * @return array customerid => list of orders
     */
    public static function uninvoiced(?int $customerid = null): array {
        global $DB;
        $params = [];
        $where = "o.status IN ('confirmed', 'paid') AND o.paymentpath = 'invoice' AND o.invoiceid = 0
                  AND NOT EXISTS (SELECT 1 FROM {local_sellcourses_invoice} i WHERE i.orderid = o.id)";
        if ($customerid) {
            $where .= ' AND o.customerid = :cid';
            $params['cid'] = $customerid;
        }
        $out = [];
        $sql = "SELECT o.* FROM {local_sellcourses_order} o WHERE $where ORDER BY o.timeconfirmed";
        foreach ($DB->get_records_sql($sql, $params) as $o) {
            $out[$o->customerid][] = $o;
        }
        return $out;
    }

    /**
     * Run invoicing: consolidated invoices for monthly customers (last month's orders, or all when forced)
     * and after-course invoices once training has finished.
     *
     * @param int|null $now
     * @param int|null $customerid only this customer
     * @param bool $force bill everything uninvoiced now (the admin "Invoice now" button)
     * @return int invoices issued
     */
    public static function run(?int $now = null, ?int $customerid = null, bool $force = false): int {
        global $DB;
        $now = $now ?? time();
        $monthstart = make_timestamp((int)userdate($now, '%Y'), (int)userdate($now, '%m'), 1);
        $issued = 0;
        foreach (self::uninvoiced($customerid) as $cid => $orders) {
            $customer = $DB->get_record('local_sellcourses_customer', ['id' => $cid]);
            if (!$customer) {
                continue;
            }
            $timing = $customer->invoicetiming ?: self::TIMING_PERBOOKING;
            if ($timing === self::TIMING_MONTHLY) {
                $due = $force ? $orders : array_filter($orders, fn($o) => $o->timeconfirmed < $monthstart);
                if ($due) {
                    self::issue($customer, $due, (int)$customer->paymentterms, count($due) > 1);
                    $issued++;
                }
            } else {
                foreach ($orders as $o) {
                    if ($force || $timing === self::TIMING_PERBOOKING || self::training_finished($o, $now)) {
                        self::issue($customer, [$o], (int)$customer->paymentterms, false);
                        $issued++;
                    }
                }
            }
        }
        return $issued;
    }

    /**
     * Whether all training on an order has finished.
     *
     * @param \stdClass $order
     * @param int $now
     * @return bool
     */
    public static function training_finished(\stdClass $order, int $now): bool {
        global $DB;
        $last = (int)$DB->get_field_sql("SELECT MAX(s.timeend) FROM {local_sellcourses_orderline} l
                                           JOIN {local_sellcourses_session} s ON s.id = l.sessionid
                                          WHERE l.orderid = :o", ['o' => $order->id]);
        return $last > 0 && $last < $now;
    }

    /**
     * Display status: an unpaid invoice past its due date is overdue.
     *
     * @param \stdClass $invoice
     * @return string
     */
    public static function display_status(\stdClass $invoice): string {
        if ($invoice->status === 'issued' && $invoice->timedue && $invoice->timedue < time()) {
            return 'overdue';
        }
        return $invoice->status;
    }
}
