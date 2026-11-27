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
 * Tests for Phases 2 to 4.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses;

use local_sellcourses\local\capacity;
use local_sellcourses\local\cart;
use local_sellcourses\local\catalogue;
use local_sellcourses\local\importer;
use local_sellcourses\local\invoicing;
use local_sellcourses\local\order_manager;
use local_sellcourses\local\pricing;
use local_sellcourses\local\quotes;
use local_sellcourses\local\reports;
use local_sellcourses\local\transfers;
use local_sellcourses\local\waitlist;
use local_sellcourses\local\xero;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\pricing::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\promo::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\invoicing::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\waitlist::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\transfers::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\quotes::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\importer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\reports::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\catalogue::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\xero::class)]
/**
 * Tests for Phases 2 to 4: pricing groups, deals, promo codes, invoice timing, credit notes,
 * waitlists, transfers, quotes, import, reports, the feed and the Xero payloads.
 *
 * @covers \local_sellcourses\local\pricing
 * @covers \local_sellcourses\local\promo
 * @covers \local_sellcourses\local\invoicing
 * @covers \local_sellcourses\local\waitlist
 * @covers \local_sellcourses\local\transfers
 * @covers \local_sellcourses\local\quotes
 * @covers \local_sellcourses\local\importer
 * @covers \local_sellcourses\local\reports
 * @covers \local_sellcourses\local\catalogue
 * @covers \local_sellcourses\local\xero
 */
final class phases_test extends \advanced_testcase {
    /** @var \stdClass */
    protected $course;
    /** @var \stdClass first aid product */
    protected $product;
    /** @var \stdClass */
    protected $session;
    /** @var \stdClass */
    protected $offer;

    /**
     * One first aid product ($165) sold into a session of 10, 10 days out.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        foreach (
            ['holdminutes' => 15, 'gstinclusive' => 1, 'gstrate' => 10, 'paymentterms' => 14, 'invoiceprefix' => 'INV-',
                'waitlistofferhours' => 24, 'travelrate' => 1.2, 'travelfreekm' => 50, 'quotevaliddays' => 30] as $k => $v
        ) {
            set_config($k, $v, 'local_sellcourses');
        }
        $this->course = $this->getDataGenerator()->create_course(['shortname' => 'FA101']);
        $pid = $DB->insert_record('local_sellcourses_product', (object)['name' => 'Provide First Aid', 'code' => 'HLTAID011',
            'price' => 165, 'courseids' => (string)$this->course->id, 'delivery' => 'facetoface', 'visible' => 1,
            'privateenabled' => 1, 'dayrate' => 1200, 'privateperhead' => 60, 'minimumcharge' => 1800, 'minparticipants' => 6]);
        $this->product = $DB->get_record('local_sellcourses_product', ['id' => $pid]);
        $this->session = $this->make_session('Perth CBD', 10, 10);
        $this->offer = $DB->get_record('local_sellcourses_offer', ['sessionid' => $this->session->id]);
    }

    /**
     * A session offering the product.
     *
     * @param string $name
     * @param int $capacity
     * @param int $days days from now
     * @param array $extra
     * @return \stdClass
     */
    protected function make_session(string $name, int $capacity, int $days, array $extra = []): \stdClass {
        global $DB;
        $s = (object)($extra + ['name' => $name, 'timestart' => time() + $days * DAYSECS,
            'timeend' => time() + $days * DAYSECS + 8 * HOURSECS, 'capacity' => $capacity, 'cutoffhours' => 24,
            'status' => 'scheduled', 'private' => 0, 'minseats' => 0, 'bookopen' => 0, 'bookclose' => 0]);
        $s->id = $DB->insert_record('local_sellcourses_session', $s);
        $DB->insert_record('local_sellcourses_offer', (object)['sessionid' => $s->id, 'productid' => $this->product->id,
            'price' => null]);
        return $DB->get_record('local_sellcourses_session', ['id' => $s->id]);
    }

    /**
     * A company customer.
     *
     * @param array $fields
     * @return \stdClass
     */
    protected function company(array $fields = []): \stdClass {
        global $DB;
        $id = order_manager::create_customer((object)($fields + ['type' => 'company', 'name' => 'Bayside Freight',
            'creditapproved' => 1, 'paymentterms' => 30]));
        return $DB->get_record('local_sellcourses_customer', ['id' => $id]);
    }

    /**
     * Book seats in a session through the cart.
     *
     * @param \stdClass $session
     * @param int $qty
     * @param \stdClass|null $customer
     * @param string $path
     * @return \stdClass order
     */
    protected function book(\stdClass $session, int $qty, ?\stdClass $customer = null, string $path = 'card'): \stdClass {
        global $DB;
        $booker = $this->getDataGenerator()->create_user();
        $this->setUser($booker);
        cart::clear();
        $offer = $DB->get_record('local_sellcourses_offer', ['sessionid' => $session->id, 'productid' => $this->product->id]);
        cart::add((int)$offer->id, $qty);
        $customer = $customer ?? order_manager::person_customer($booker);
        return order_manager::create(cart::lines($customer), $booker, $customer, $path);
    }

    /**
     * Group prices and last-minute deals: the customer gets the better one, never both.
     */
    public function test_group_price_and_lastminute_do_not_stack(): void {
        global $DB;
        $gid = $DB->insert_record('local_sellcourses_pricegroup', (object)['name' => 'Partners', 'discountpct' => 10,
            'timecreated' => time(), 'timemodified' => time()]);
        $customer = $this->company(['pricegroupid' => $gid]);
        $this->assertEquals(148.50, pricing::price_for($this->offer, $this->product, $customer)->price);

        $DB->insert_record('local_sellcourses_groupprice', (object)['pricegroupid' => $gid, 'productid' => $this->product->id,
            'price' => 140]);
        $this->assertEquals(140.00, pricing::price_for($this->offer, $this->product, $customer)->price);

        // A 20% last-minute deal inside 14 days beats the group price.
        $DB->update_record('local_sellcourses_session', (object)['id' => $this->session->id, 'lmdays' => 14, 'lmpct' => 20]);
        $session = $DB->get_record('local_sellcourses_session', ['id' => $this->session->id]);
        $price = pricing::price_for($this->offer, $this->product, $customer, $session);
        $this->assertEquals(132.00, $price->price);
        $this->assertSame('lastminute', $price->reason);
        $this->assertEquals(165.00, $price->listprice);

        // Outside the window the deal is off.
        $DB->set_field('local_sellcourses_session', 'lmdays', 5, ['id' => $this->session->id]);
        $session = $DB->get_record('local_sellcourses_session', ['id' => $this->session->id]);
        $this->assertSame('group', pricing::price_for($this->offer, $this->product, $customer, $session)->reason);
    }

    /**
     * Promo codes: rules, the discount on the order, and the use count.
     */
    public function test_promo_code(): void {
        global $DB;
        $pid = $DB->insert_record('local_sellcourses_promo', (object)['code' => 'TEAM10', 'discounttype' => 'percent',
            'amount' => 10, 'minseats' => 3, 'maxuses' => 1, 'uses' => 0, 'active' => 1, 'validfrom' => 0, 'validto' => 0,
            'timecreated' => time(), 'timemodified' => time()]);
        $this->setUser($this->getDataGenerator()->create_user());
        cart::clear();
        cart::add((int)$this->offer->id, 2);
        $promo = local\promo::find('team10');
        $this->assertNotNull($promo);
        $this->assertSame('promo_minseats', local\promo::problem($promo, cart::lines(null, false)));

        cart::add((int)$this->offer->id, 1);
        cart::set_promo_code('TEAM10');
        $lines = cart::lines();
        $this->assertEquals(49.50, $lines[0]->discount);
        $this->assertEquals(445.50, $lines[0]->linetotal);

        global $USER;
        $order = order_manager::create($lines, $USER, order_manager::person_customer($USER), 'card');
        $this->assertEquals($pid, $order->promoid);
        $this->assertEquals(49.50, (float)$order->discount);
        $this->assertSame('promo_usedup', local\promo::problem(
            $DB->get_record('local_sellcourses_promo', ['id' => $pid]),
            $lines
        ));
    }

    /**
     * Monthly accounts get one invoice for the month; paying it pays every booking on it.
     */
    public function test_monthly_consolidated_invoice(): void {
        global $DB;
        $customer = $this->company(['invoicetiming' => 'monthly']);
        $a = $this->book($this->session, 2, $customer, 'invoice');
        $b = $this->book($this->session, 3, $customer, 'invoice');
        $this->assertSame('confirmed', $a->status);
        $this->assertNull(invoicing::for_order($a));
        $this->assertCount(1, invoicing::uninvoiced());

        // Not due until the month is over.
        $this->assertSame(0, invoicing::run());
        $this->assertSame(1, invoicing::run(strtotime('+1 month', time())));
        $a = $DB->get_record('local_sellcourses_order', ['id' => $a->id]);
        $invoice = invoicing::for_order($a);
        $this->assertEquals(1, $invoice->consolidated);
        $this->assertEquals(825.00, (float)$invoice->total);
        $this->assertCount(2, invoicing::orders($invoice));
        $this->assertCount(2, invoicing::lines($invoice));
        $this->assertEquals(30 * DAYSECS, $invoice->timedue - $invoice->timeissued);

        invoicing::mark_paid((int)$invoice->id, 'EFT 123');
        $this->assertSame('paid', $DB->get_field('local_sellcourses_order', 'status', ['id' => $b->id]));
    }

    /**
     * After-training accounts are invoiced once the training ends.
     */
    public function test_invoice_after_training(): void {
        $customer = $this->company(['invoicetiming' => 'aftercourse']);
        $order = $this->book($this->session, 1, $customer, 'invoice');
        $this->assertSame(0, invoicing::run());
        $this->assertSame(1, invoicing::run(time() + 11 * DAYSECS));
        $this->assertNotFalse(invoicing::for_order($order));
    }

    /**
     * Cancelling: an unpaid invoice not yet in Xero is voided; a paid one gets a credit note.
     */
    public function test_cancel_voids_or_credits(): void {
        global $DB;
        $customer = $this->company();
        $unpaid = $this->book($this->session, 1, $customer, 'invoice');
        order_manager::cancel((int)$unpaid->id, 'Changed plans');
        $this->assertSame('void', invoicing::for_order($unpaid)->status);
        $this->assertSame(0, $DB->count_records('local_sellcourses_creditnote'));

        $paid = $this->book($this->session, 2, $customer, 'invoice');
        invoicing::mark_paid((int)invoicing::for_order($paid)->id, 'EFT');
        order_manager::cancel((int)$paid->id, 'Venue closed');
        $note = $DB->get_record('local_sellcourses_creditnote', ['orderid' => $paid->id], '*', MUST_EXIST);
        $this->assertSame('CN-000001', $note->number);
        $this->assertEquals(330.00, (float)$note->total);
        $this->assertSame('refunded', invoicing::for_order($paid)->status);
    }

    /**
     * Waitlist: a freed seat is offered to the next person, held for them, then passed on when it lapses.
     */
    public function test_waitlist_offers_freed_seats(): void {
        global $DB;
        $customer = $this->company();
        $this->book($this->session, 9, $customer, 'invoice');
        $last = $this->book($this->session, 1, $customer, 'invoice');
        $this->assertSame('full', capacity::state($this->session));
        $first = $this->getDataGenerator()->create_user();
        $second = $this->getDataGenerator()->create_user();
        waitlist::join((int)$this->session->id, (int)$this->product->id, (int)$first->id, 1);
        waitlist::join((int)$this->session->id, (int)$this->product->id, (int)$second->id, 1);

        $sink = $this->redirectMessages();
        order_manager::cancel((int)$last->id);
        $this->assertSame('offered', $DB->get_field('local_sellcourses_waitlist', 'status', ['userid' => $first->id]));
        $this->assertSame('waiting', $DB->get_field('local_sellcourses_waitlist', 'status', ['userid' => $second->id]));
        $this->assertSame(1, $sink->count());

        // The offered seat is held for the first person only.
        $this->assertSame(0, capacity::available($this->session, (int)$second->id));
        $this->assertSame(1, capacity::available($this->session, (int)$first->id));

        // When the offer lapses it passes to the next person.
        $this->assertSame(1, waitlist::expire_offers(time() + 25 * HOURSECS));
        $this->assertSame('expired', $DB->get_field('local_sellcourses_waitlist', 'status', ['userid' => $first->id]));
        $this->assertSame('offered', $DB->get_field('local_sellcourses_waitlist', 'status', ['userid' => $second->id]));
    }

    /**
     * Moving a seat to another date frees the old seat.
     */
    public function test_transfer(): void {
        global $DB;
        $later = $this->make_session('Perth CBD later', 10, 20);
        $order = $this->book($this->session, 2, $this->company(), 'invoice');
        $seat = $DB->get_records('local_sellcourses_seat', ['orderid' => $order->id], 'id', '*', 0, 1);
        $seat = reset($seat);
        $this->assertArrayHasKey($later->id, transfers::targets($seat));
        transfers::move((int)$seat->id, (int)$later->id, 2, 'Rostered on');
        $this->assertSame(1, capacity::taken((int)$this->session->id));
        $this->assertSame(1, capacity::taken((int)$later->id));
        $this->assertSame(1, $DB->count_records('local_sellcourses_transfer'));
    }

    /**
     * Quote: rates, minimum charge and travel; accepting books the date with no re-entry.
     */
    public function test_quote_to_booking(): void {
        global $DB;
        $customer = $this->company();
        $user = $this->getDataGenerator()->create_user();
        order_manager::link_user((int)$customer->id, (int)$user->id, 'admin');
        $quote = quotes::request((object)['productid' => $this->product->id, 'userid' => $user->id,
            'customerid' => $customer->id, 'participants' => 8, 'location' => 'Fremantle', 'traveldistance' => 80]);
        $types = array_map(fn($l) => $l->type, quotes::lines((int)$quote->id));
        // Day rate 1,200 + 8 x 60 = 1,680 is under the 1,800 minimum, so a top-up line is added; travel is (80 - 50) x 2 x 1.20.
        $this->assertSame(['dayrate', 'perhead', 'minimum', 'travel'], $types);
        $this->assertEquals(1800 + 72, (float)$quote->total);

        $DB->set_field('local_sellcourses_quote', 'participants', 6, ['id' => $quote->id]);
        $DB->set_field('local_sellcourses_quote', 'traveldistance', 0, ['id' => $quote->id]);
        quotes::recalculate($DB->get_record('local_sellcourses_quote', ['id' => $quote->id]));
        $quote = $DB->get_record('local_sellcourses_quote', ['id' => $quote->id]);
        $this->assertEquals(1800.00, (float)$quote->total);
        $this->assertContains('minimum', array_map(fn($l) => $l->type, quotes::lines((int)$quote->id)));

        $sessionid = quotes::reserve((int)$quote->id, time() + 30 * DAYSECS);
        $this->assertSame('reserved', $DB->get_field('local_sellcourses_session', 'status', ['id' => $sessionid]));
        $sink = $this->redirectMessages();
        quotes::send((int)$quote->id);
        $this->assertSame(1, $sink->count());

        $this->setUser($user);
        $order = quotes::accept((int)$quote->id, $user, 'PO-1');
        $this->assertEquals(1800.00, (float)$order->total);
        $this->assertSame(6, $DB->count_records('local_sellcourses_seat', ['orderid' => $order->id]));
        $this->assertSame('scheduled', $DB->get_field('local_sellcourses_session', 'status', ['id' => $sessionid]));
        $this->assertSame('accepted', $DB->get_field('local_sellcourses_quote', 'status', ['id' => $quote->id]));
        $this->assertEquals($quote->id, $order->quoteid);
    }

    /**
     * Quotes past their date expire and release the reserved date.
     */
    public function test_quote_expiry(): void {
        global $DB;
        $customer = $this->company();
        $quote = quotes::request((object)['productid' => $this->product->id, 'userid' => 2, 'customerid' => $customer->id,
            'participants' => 10]);
        $sessionid = quotes::reserve((int)$quote->id, time() + 40 * DAYSECS);
        quotes::send((int)$quote->id);
        $this->assertSame(1, quotes::expire(time() + 31 * DAYSECS));
        $this->assertSame('cancelled', $DB->get_field('local_sellcourses_session', 'status', ['id' => $sessionid]));
    }

    /**
     * CSV import: a dry run changes nothing; applying creates and then updates.
     */
    public function test_import(): void {
        global $DB;
        $csv = "code,name,price,courses\nHLTAID009,Provide CPR,95,FA101\nHLTAID011,Provide First Aid,170,FA101\n";
        $results = importer::run('products', $csv, false);
        $this->assertSame(['create', 'update'], array_column($results, 'action'));
        $this->assertFalse($DB->record_exists('local_sellcourses_product', ['code' => 'HLTAID009']));
        importer::run('products', $csv, true);
        $this->assertEquals(170, (float)$DB->get_field('local_sellcourses_product', 'price', ['code' => 'HLTAID011']));

        $sessions = "name,products,start,end,venue,capacity\nCPR Joondalup,HLTAID009|HLTAID011,2027-03-02 09:00," .
            "2027-03-02 12:00,Joondalup Training Room,16\nBad row,NOPE,2027-03-02 09:00,,,10\n";
        $results = importer::run('sessions', $sessions, true);
        $this->assertSame(['create', 'error'], array_column($results, 'action'));
        $id = $DB->get_field('local_sellcourses_session', 'id', ['name' => 'CPR Joondalup']);
        $this->assertSame(2, $DB->count_records('local_sellcourses_offer', ['sessionid' => $id]));

        $results = importer::run('customers', "name,invoicetiming\nCoastline Aged Care,monthly\n", true);
        $this->assertSame('monthly', $DB->get_field(
            'local_sellcourses_customer',
            'invoicetiming',
            ['name' => 'Coastline Aged Care']
        ));
        $this->assertSame('error', importer::run('customers', "abn\n123\n", false)[0]['action']);
    }

    /**
     * Reports, the public feed and the PO format check.
     */
    public function test_reports_feed_and_po(): void {
        $this->book($this->session, 4, $this->company(), 'invoice');
        $from = time() - DAYSECS;
        $to = time() + DAYSECS;
        $grouped = reports::grouped($from, $to, 'productid');
        $this->assertEquals(660.00, $grouped[$this->product->id]['revenue']);
        $this->assertSame(4, $grouped[$this->product->id]['seats']);

        $feed = catalogue::feed();
        $this->assertSame('HLTAID011', $feed['products'][0]['code']);
        $this->assertSame(6, $feed['products'][0]['dates'][0]['seatsleft']);
        $this->assertSame([], catalogue::feed(-1)['products']);

        $this->assertTrue(order_manager::po_matches('PO-######', 'po-004512'));
        $this->assertFalse(order_manager::po_matches('PO-######', 'PO-4512'));
        $this->assertTrue(order_manager::po_matches('AA?#', 'WA-7'));
    }

    /**
     * The Xero invoice payload carries the right accounts, tax types and references.
     */
    public function test_xero_invoice_payload(): void {
        set_config('xerosalesaccount', '210', 'local_sellcourses');
        $customer = $this->company();
        $order = $this->book($this->session, 2, $customer, 'invoice');
        $invoice = invoicing::for_order($order);
        $payload = xero::invoice_payload($invoice, 'contact-1');
        $this->assertSame('ACCREC', $payload['Type']);
        $this->assertSame('Inclusive', $payload['LineAmountTypes']);
        $this->assertSame($invoice->number, $payload['InvoiceNumber']);
        $this->assertSame($order->reference, $payload['Reference']);
        $this->assertSame('210', $payload['LineItems'][0]['AccountCode']);
        $this->assertSame('OUTPUT', $payload['LineItems'][0]['TaxType']);
        $this->assertEquals(165.0, $payload['LineItems'][0]['UnitAmount']);
        $this->assertFalse(xero::connected());
    }
}
