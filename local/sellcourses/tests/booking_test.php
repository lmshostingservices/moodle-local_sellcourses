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
 * Tests for shared capacity and the order lifecycle.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses;

use local_sellcourses\local\capacity;
use local_sellcourses\local\cart;
use local_sellcourses\local\order_manager;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\capacity::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\local\order_manager::class)]
/**
 * Tests for shared capacity and the order lifecycle.
 *
 * @covers \local_sellcourses\local\capacity
 * @covers \local_sellcourses\local\order_manager
 */
final class booking_test extends \advanced_testcase {
    /** @var \stdClass */
    protected $course;
    /** @var \stdClass */
    protected $session;
    /** @var array product name => offer */
    protected $offers = [];

    /**
     * Shared set-up: one session of 20 sold as CPR, First Aid and Education and Care First Aid.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        set_config('holdminutes', 15, 'local_sellcourses');
        set_config('gstinclusive', 1, 'local_sellcourses');
        set_config('gstrate', 10, 'local_sellcourses');
        set_config('paymentterms', 14, 'local_sellcourses');
        set_config('invoiceprefix', 'INV-', 'local_sellcourses');
        $this->course = $this->getDataGenerator()->create_course();
        $this->session = (object)['name' => 'Combined first aid', 'timestart' => time() + 10 * DAYSECS,
            'timeend' => time() + 10 * DAYSECS + 8 * HOURSECS, 'capacity' => 20, 'cutoffhours' => 24, 'status' => 'scheduled',
            'private' => 0, 'minseats' => 0, 'bookopen' => 0, 'bookclose' => 0];
        $this->session->id = $DB->insert_record('local_sellcourses_session', $this->session);
        foreach (['CPR' => 95, 'First Aid' => 165, 'ECEC First Aid' => 185] as $name => $price) {
            $pid = $DB->insert_record('local_sellcourses_product', (object)['name' => $name, 'price' => $price,
                'courseids' => (string)$this->course->id, 'delivery' => 'facetoface', 'visible' => 1]);
            $oid = $DB->insert_record('local_sellcourses_offer', (object)['sessionid' => $this->session->id,
                'productid' => $pid, 'price' => null]);
            $this->offers[$name] = $DB->get_record('local_sellcourses_offer', ['id' => $oid]);
        }
    }

    /**
     * Book seats through the cart and return the order.
     *
     * @param array $seats product name => qty
     * @param string $path
     * @param array $options
     * @return \stdClass
     */
    protected function book(array $seats, string $path, array $options = []): \stdClass {
        $booker = $this->getDataGenerator()->create_user();
        $this->setUser($booker);
        cart::clear();
        foreach ($seats as $name => $qty) {
            cart::add((int)$this->offers[$name]->id, $qty);
        }
        $customer = $options['customer'] ?? order_manager::person_customer($booker);
        return order_manager::create(cart::lines(), $booker, $customer, $path, $options);
    }

    /**
     * Capacity is one pool across every product in the session.
     */
    public function test_shared_capacity(): void {
        $this->book(['CPR' => 6], order_manager::PATH_CARD);
        $this->book(['First Aid' => 8], order_manager::PATH_CARD);
        $this->book(['ECEC First Aid' => 4], order_manager::PATH_CARD);
        $this->assertSame(18, capacity::taken((int)$this->session->id));
        $this->assertSame(2, capacity::available($this->session));
        $this->assertSame('fewleft', capacity::state($this->session));

        $this->expectException(\moodle_exception::class);
        $this->book(['CPR' => 3], order_manager::PATH_CARD);
    }

    /**
     * Expired holds release their seats.
     */
    public function test_expired_holds_release_seats(): void {
        $order = $this->book(['CPR' => 5], order_manager::PATH_CARD);
        $this->assertSame('held', $order->status);
        $this->assertSame(15, capacity::available($this->session));
        $this->assertSame(1, order_manager::expire_holds(time() + 16 * MINSECS));
        $this->assertSame(20, capacity::available($this->session));
    }

    /**
     * A card payment confirms the order, enrols the named attendee and marks the invoice paid.
     */
    public function test_card_payment_enrols_named_attendee(): void {
        global $DB;
        $order = $this->book(['First Aid' => 2], order_manager::PATH_CARD, ['attendees' => [0 => [
            ['firstname' => 'Ava', 'lastname' => 'Chen', 'email' => 'ava.chen@example.com'],
        ]]]);
        $this->assertEquals(330.00, (float)$order->total);
        $this->assertEquals(30.00, (float)$order->gst);

        \local_sellcourses\payment\service_provider::deliver_order('order', (int)$order->id, 99, (int)$order->bookerid);
        $order = $DB->get_record('local_sellcourses_order', ['id' => $order->id]);
        $this->assertSame('paid', $order->status);

        $ava = $DB->get_record('user', ['email' => 'ava.chen@example.com'], '*', MUST_EXIST);
        $this->assertTrue(is_enrolled(\context_course::instance($this->course->id), $ava));
        $this->assertSame(1, order_manager::unnamed_count((int)$order->id));
        $invoice = $DB->get_record('local_sellcourses_invoice', ['orderid' => $order->id], '*', MUST_EXIST);
        $this->assertSame('paid', $invoice->status);
        $this->assertStringStartsWith('INV-', $invoice->number);
    }

    /**
     * Approved companies book on invoice with a due date from their terms.
     */
    public function test_invoice_path_uses_customer_terms(): void {
        global $DB;
        $cid = order_manager::create_customer((object)['type' => 'company', 'name' => 'Kestrel Ridge Mining',
            'creditapproved' => 1, 'paymentterms' => 30]);
        $customer = $DB->get_record('local_sellcourses_customer', ['id' => $cid]);
        $order = $this->book(['CPR' => 10], order_manager::PATH_INVOICE, ['customer' => $customer, 'ponumber' => 'PO-4471']);
        $this->assertSame('confirmed', $order->status);
        $invoice = $DB->get_record('local_sellcourses_invoice', ['orderid' => $order->id], '*', MUST_EXIST);
        $this->assertSame('issued', $invoice->status);
        $this->assertEqualsWithDelta(time() + 30 * DAYSECS, (int)$invoice->timedue, 60);
        $this->assertSame(10, order_manager::unnamed_count((int)$order->id));
    }

    /**
     * Naming an attendee later enrols them; cancelling unenrols them and frees the seats.
     */
    public function test_nominate_then_cancel(): void {
        global $DB;
        $order = $this->book(['CPR' => 1], order_manager::PATH_EXTERNAL, ['paymentref' => 'PayID 1234']);
        $this->assertSame('paid', $order->status);
        $seat = $DB->get_record('local_sellcourses_seat', ['orderid' => $order->id], '*', MUST_EXIST);
        order_manager::nominate((int)$seat->id, 'Liam', 'Ng', 'liam.ng@example.com', false);
        $liam = $DB->get_record('user', ['email' => 'liam.ng@example.com'], '*', MUST_EXIST);
        $context = \context_course::instance($this->course->id);
        $this->assertTrue(is_enrolled($context, $liam));

        order_manager::cancel((int)$order->id, 'Refund R-88');
        $this->assertFalse(is_enrolled($context, $liam));
        $this->assertSame(20, capacity::available($this->session));
        $this->assertSame('refunded', $DB->get_field('local_sellcourses_invoice', 'status', ['orderid' => $order->id]));
    }

    /**
     * Sessions past their cut-off cannot be booked.
     */
    public function test_cutoff_closes_bookings(): void {
        global $DB;
        $DB->set_field('local_sellcourses_session', 'timestart', time() + 2 * HOURSECS, ['id' => $this->session->id]);
        $session = $DB->get_record('local_sellcourses_session', ['id' => $this->session->id]);
        $this->assertSame('closed', capacity::state($session));
        $this->expectException(\moodle_exception::class);
        $this->book(['CPR' => 1], order_manager::PATH_CARD);
    }

    /**
     * Terms acceptance is stored with the accepted version.
     */
    public function test_terms_acceptance_recorded(): void {
        global $DB;
        $tid = $DB->insert_record('local_sellcourses_terms', (object)['audience' => 'student', 'title' => 'Student handbook',
            'content' => 'x', 'version' => 3, 'required' => 1, 'active' => 1]);
        $terms = local\terms_manager::active('student');
        $order = $this->book(['CPR' => 1], order_manager::PATH_CARD, ['terms' => $terms]);
        $ack = $DB->get_record('local_sellcourses_termsack', ['orderid' => $order->id], '*', MUST_EXIST);
        $this->assertEquals($tid, $ack->termsid);
        $this->assertEquals(3, $ack->version);
        $this->assertEquals($order->bookerid, $ack->userid);
    }
}
