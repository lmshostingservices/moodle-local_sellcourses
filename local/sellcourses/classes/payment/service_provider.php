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
 * Payment subsystem callbacks: a whole order is one payable item.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\payment;

use local_sellcourses\local\order_manager;

/**
 * Payment subsystem callbacks.
 */
class service_provider implements \core_payment\local\callback\service_provider {
    /**
     * The amount, currency and account for an order.
     *
     * @param string $paymentarea
     * @param int $itemid order id
     * @return \core_payment\local\entities\payable
     */
    public static function get_payable(string $paymentarea, int $itemid): \core_payment\local\entities\payable {
        global $DB;
        $order = $DB->get_record('local_sellcourses_order', ['id' => $itemid], '*', MUST_EXIST);
        $account = (int)get_config('local_sellcourses', 'paymentaccount');
        return new \core_payment\local\entities\payable((float)$order->total, $order->currency, $account);
    }

    /**
     * Where to go after paying.
     *
     * @param string $paymentarea
     * @param int $itemid order id
     * @return \moodle_url
     */
    public static function get_success_url(string $paymentarea, int $itemid): \moodle_url {
        return new \moodle_url('/local/sellcourses/order.php', ['id' => $itemid, 'paid' => 1]);
    }

    /**
     * Deliver the order once the gateway confirms payment.
     *
     * @param string $paymentarea
     * @param int $itemid order id
     * @param int $paymentid
     * @param int $userid
     * @return bool
     */
    public static function deliver_order(string $paymentarea, int $itemid, int $paymentid, int $userid): bool {
        order_manager::mark_paid($itemid, $paymentid);
        return true;
    }
}
