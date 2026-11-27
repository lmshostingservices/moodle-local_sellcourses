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
 * Notifications sent by Sell Courses.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Sends booking messages and invite emails.
 */
class notifier {
    /**
     * Send a Moodle message to a user.
     *
     * @param string $name message provider name
     * @param \stdClass $userto
     * @param string $subject
     * @param string $html body
     * @param \moodle_url $url link for the notification
     * @return void
     */
    public static function send(string $name, \stdClass $userto, string $subject, string $html, \moodle_url $url): void {
        try {
            $from = \core_user::get_noreply_user();
        } catch (\Throwable $e) {
            $from = \core_user::get_support_user();
        }
        $message = new \core\message\message();
        $message->component = 'local_sellcourses';
        $message->name = $name;
        $message->userfrom = $from;
        $message->userto = $userto;
        $message->subject = $subject;
        $message->fullmessage = html_to_text($html);
        $message->fullmessageformat = FORMAT_HTML;
        $message->fullmessagehtml = $html;
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = $subject;
        try {
            message_send($message);
        } catch (\Throwable $e) {
            debugging('Sell Courses message failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Booking confirmation to the booker.
     *
     * @param \stdClass $order
     */
    public static function booking_confirmed(\stdClass $order): void {
        global $DB;
        $booker = $DB->get_record('user', ['id' => $order->bookerid]);
        if (!$booker) {
            return;
        }
        $url = new \moodle_url('/local/sellcourses/order.php', ['id' => $order->id]);
        $a = (object)[
            'name' => fullname($booker),
            'reference' => $order->reference,
            'total' => ui::money((float)$order->total, $order->currency),
            'lines' => self::lines_html($order),
            'url' => $url->out(false),
            'site' => format_string(get_site()->fullname),
        ];
        self::send(
            'bookingconfirmed',
            $booker,
            get_string('msg_confirmed_subject', 'local_sellcourses', $a),
            get_string('msg_confirmed_body', 'local_sellcourses', $a),
            $url
        );
    }

    /**
     * Enrolment notice to an attendee.
     *
     * @param \stdClass $seat
     */
    public static function enrolled(\stdClass $seat): void {
        global $DB;
        $user = $DB->get_record('user', ['id' => $seat->userid]);
        $product = $DB->get_record('local_sellcourses_product', ['id' => $seat->productid]);
        $session = $DB->get_record('local_sellcourses_session', ['id' => $seat->sessionid]);
        if (!$user || !$product || !$session) {
            return;
        }
        $venue = $session->venueid ? $DB->get_record('local_sellcourses_venue', ['id' => $session->venueid]) : null;
        $url = new \moodle_url('/my/courses.php');
        $a = (object)[
            'name' => fullname($user),
            'product' => format_string($product->name),
            'dates' => ui::session_dates($session),
            'venue' => $venue ? format_string($venue->name) : '',
            'url' => $url->out(false),
        ];
        self::send(
            'enrolled',
            $user,
            get_string('msg_enrolled_subject', 'local_sellcourses', $a),
            get_string('msg_enrolled_body', 'local_sellcourses', $a),
            $url
        );
    }

    /**
     * Ask a booker to name attendees.
     *
     * @param \stdClass $order
     * @param int $unnamed
     */
    public static function nominate_reminder(\stdClass $order, int $unnamed): void {
        global $DB;
        $booker = $DB->get_record('user', ['id' => $order->bookerid]);
        if (!$booker) {
            return;
        }
        $url = new \moodle_url('/local/sellcourses/order.php', ['id' => $order->id]);
        $a = (object)['name' => fullname($booker), 'reference' => $order->reference, 'count' => $unnamed,
            'url' => $url->out(false)];
        self::send(
            'nominatereminder',
            $booker,
            get_string('msg_nominate_subject', 'local_sellcourses', $a),
            get_string('msg_nominate_body', 'local_sellcourses', $a),
            $url
        );
    }

    /**
     * Email an invite link to someone who may not have an account yet.
     *
     * @param \stdClass $invite
     * @param \stdClass $order
     */
    public static function invite(\stdClass $invite, \stdClass $order): void {
        global $DB;
        $seat = $DB->get_record('local_sellcourses_seat', ['id' => $invite->seatid], '*', MUST_EXIST);
        $product = $DB->get_record('local_sellcourses_product', ['id' => $seat->productid], '*', MUST_EXIST);
        $session = $DB->get_record('local_sellcourses_session', ['id' => $seat->sessionid], '*', MUST_EXIST);
        $booker = $DB->get_record('user', ['id' => $order->bookerid]);
        $url = new \moodle_url('/local/sellcourses/invite.php', ['token' => $invite->token]);
        $a = (object)[
            'name' => trim($invite->firstname) ?: $invite->email,
            'booker' => $booker ? fullname($booker) : '',
            'product' => format_string($product->name),
            'dates' => ui::session_dates($session),
            'url' => $url->out(false),
            'expires' => userdate($invite->expires, get_string('strftimedate', 'langconfig')),
        ];
        $to = \core_user::get_noreply_user();
        $to = clone $to;
        $to->id = -99;
        $to->email = $invite->email;
        $to->firstname = $invite->firstname ?: '';
        $to->lastname = $invite->lastname ?: '';
        $to->mailformat = 1;
        $to->emailstop = 0;
        $to->auth = 'manual';
        $to->deleted = 0;
        $to->suspended = 0;
        $html = get_string('msg_invite_body', 'local_sellcourses', $a);
        email_to_user(
            $to,
            \core_user::get_noreply_user(),
            get_string('msg_invite_subject', 'local_sellcourses', $a),
            html_to_text($html),
            $html
        );
    }

    /**
     * Tell someone on the waitlist that a seat is theirs to book.
     *
     * @param \stdClass $entry waitlist record
     * @param \stdClass $session
     */
    public static function waitlist_offer(\stdClass $entry, \stdClass $session): void {
        global $DB;
        $user = $DB->get_record('user', ['id' => $entry->userid]);
        $product = $DB->get_record('local_sellcourses_product', ['id' => $entry->productid]);
        if (!$user || !$product) {
            return;
        }
        $url = new \moodle_url('/local/sellcourses/waitlist.php', ['token' => $entry->token]);
        $a = (object)[
            'name' => fullname($user),
            'product' => format_string($product->name),
            'dates' => ui::session_dates($session),
            'count' => (int)$entry->quantity,
            'expires' => userdate($entry->offerexpires, get_string('strftimedatetimeshort', 'langconfig')),
            'url' => $url->out(false),
        ];
        self::send(
            'waitlistoffer',
            $user,
            get_string('msg_waitlist_subject', 'local_sellcourses', $a),
            get_string('msg_waitlist_body', 'local_sellcourses', $a),
            $url
        );
    }

    /**
     * Send a quote to the person who asked for it.
     *
     * @param \stdClass $quote
     */
    public static function quote_sent(\stdClass $quote): void {
        global $DB;
        $user = $DB->get_record('user', ['id' => $quote->userid]);
        if (!$user) {
            return;
        }
        $url = new \moodle_url('/local/sellcourses/quote.php', ['token' => $quote->token]);
        $a = (object)[
            'name' => fullname($user),
            'reference' => $quote->reference,
            'total' => ui::money((float)$quote->total),
            'validuntil' => userdate($quote->validuntil, get_string('strftimedate', 'langconfig')),
            'url' => $url->out(false),
        ];
        self::send(
            'quote',
            $user,
            get_string('msg_quote_subject', 'local_sellcourses', $a),
            get_string('msg_quote_body', 'local_sellcourses', $a),
            $url
        );
    }

    /**
     * Tell the training team about a new quote request.
     *
     * @param \stdClass $quote
     */
    public static function quote_requested(\stdClass $quote): void {
        global $DB;
        $product = $DB->get_record('local_sellcourses_product', ['id' => $quote->productid]);
        $customer = $DB->get_record('local_sellcourses_customer', ['id' => $quote->customerid]);
        $url = new \moodle_url('/local/sellcourses/admin/quote_edit.php', ['id' => $quote->id]);
        $a = (object)[
            'reference' => $quote->reference,
            'customer' => $customer ? format_string($customer->name) : '',
            'product' => $product ? format_string($product->name) : '',
            'participants' => (int)$quote->participants,
            'url' => $url->out(false),
        ];
        $staff = get_users_by_capability(\context_system::instance(), 'local/sellcourses:manageorders', 'u.*', 'u.id', 0, 20);
        foreach ($staff as $user) {
            self::send(
                'quoterequest',
                $user,
                get_string('msg_quoterequest_subject', 'local_sellcourses', $a),
                get_string('msg_quoterequest_body', 'local_sellcourses', $a),
                $url
            );
        }
    }

    /**
     * Remind a learner that their enrolment is ending.
     *
     * @param \stdClass $user
     * @param \stdClass $course
     * @param int $timeend
     * @param int $days days left
     */
    public static function expiry_reminder(\stdClass $user, \stdClass $course, int $timeend, int $days): void {
        $url = new \moodle_url('/course/view.php', ['id' => $course->id]);
        $a = (object)[
            'name' => fullname($user),
            'course' => format_string($course->fullname),
            'date' => userdate($timeend, get_string('strftimedate', 'langconfig')),
            'days' => $days,
            'url' => $url->out(false),
            'bookurl' => (new \moodle_url('/local/sellcourses/index.php'))->out(false),
        ];
        self::send(
            'expiryreminder',
            $user,
            get_string('msg_expiry_subject', 'local_sellcourses', $a),
            get_string('msg_expiry_body', 'local_sellcourses', $a),
            $url
        );
    }

    /**
     * Order lines as an HTML list.
     *
     * @param \stdClass $order
     * @return string
     */
    protected static function lines_html(\stdClass $order): string {
        global $DB;
        $items = [];
        foreach ($DB->get_records('local_sellcourses_orderline', ['orderid' => $order->id]) as $line) {
            $items[] = \html_writer::tag('li', s($line->quantity . ' x ' . $line->description));
        }
        return \html_writer::tag('ul', implode('', $items));
    }
}
