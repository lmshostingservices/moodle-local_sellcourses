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
 * Privacy provider.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider. Bookings are financial records, so deletion anonymises them rather than removing them.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Metadata.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_sellcourses_order', [
            'bookerid' => 'privacy:metadata:order:bookerid',
            'reference' => 'privacy:metadata:order:reference',
            'total' => 'privacy:metadata:order:total',
            'ponumber' => 'privacy:metadata:order:ponumber',
            'timecreated' => 'privacy:metadata:order:timecreated',
        ], 'privacy:metadata:order');
        $collection->add_database_table('local_sellcourses_seat', [
            'userid' => 'privacy:metadata:seat:userid',
            'sessionid' => 'privacy:metadata:seat:sessionid',
            'status' => 'privacy:metadata:seat:status',
        ], 'privacy:metadata:seat');
        $collection->add_database_table('local_sellcourses_custuser', [
            'userid' => 'privacy:metadata:custuser:userid',
            'role' => 'privacy:metadata:custuser:role',
        ], 'privacy:metadata:custuser');
        $collection->add_database_table('local_sellcourses_termsack', [
            'userid' => 'privacy:metadata:termsack:userid',
            'title' => 'privacy:metadata:termsack:title',
            'version' => 'privacy:metadata:termsack:version',
            'ip' => 'privacy:metadata:termsack:ip',
            'timeaccepted' => 'privacy:metadata:termsack:timeaccepted',
        ], 'privacy:metadata:termsack');
        $collection->add_database_table('local_sellcourses_invite', [
            'email' => 'privacy:metadata:invite:email',
            'firstname' => 'privacy:metadata:invite:firstname',
            'lastname' => 'privacy:metadata:invite:lastname',
        ], 'privacy:metadata:invite');
        $collection->add_database_table('local_sellcourses_waitlist', [
            'userid' => 'privacy:metadata:waitlist:userid',
            'quantity' => 'privacy:metadata:waitlist:quantity',
            'status' => 'privacy:metadata:waitlist:status',
            'timecreated' => 'privacy:metadata:waitlist:timecreated',
        ], 'privacy:metadata:waitlist');
        $collection->add_database_table('local_sellcourses_transfer', [
            'userid' => 'privacy:metadata:transfer:userid',
            'reason' => 'privacy:metadata:transfer:reason',
            'timecreated' => 'privacy:metadata:transfer:timecreated',
        ], 'privacy:metadata:transfer');
        $collection->add_database_table('local_sellcourses_quote', [
            'userid' => 'privacy:metadata:quote:userid',
            'location' => 'privacy:metadata:quote:location',
            'preferreddates' => 'privacy:metadata:quote:preferreddates',
            'notes' => 'privacy:metadata:quote:notes',
            'timecreated' => 'privacy:metadata:quote:timecreated',
        ], 'privacy:metadata:quote');
        $collection->add_external_location_link('xero', [
            'name' => 'privacy:metadata:xero:name',
            'email' => 'privacy:metadata:xero:email',
            'abn' => 'privacy:metadata:xero:abn',
            'invoices' => 'privacy:metadata:xero:invoices',
        ], 'privacy:metadata:xero');
        $collection->add_subsystem_link('core_payment', [], 'privacy:metadata:payment');
        return $collection;
    }

    /**
     * Whether the user has any data.
     *
     * @param int $userid
     * @return bool
     */
    protected static function has_data(int $userid): bool {
        global $DB;
        return $DB->record_exists('local_sellcourses_order', ['bookerid' => $userid])
            || $DB->record_exists('local_sellcourses_seat', ['userid' => $userid])
            || $DB->record_exists('local_sellcourses_custuser', ['userid' => $userid])
            || $DB->record_exists('local_sellcourses_termsack', ['userid' => $userid])
            || $DB->record_exists('local_sellcourses_waitlist', ['userid' => $userid])
            || $DB->record_exists('local_sellcourses_transfer', ['userid' => $userid])
            || $DB->record_exists('local_sellcourses_quote', ['userid' => $userid]);
    }

    /**
     * Contexts with user data: all data lives in the system context.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $list = new contextlist();
        if (self::has_data($userid)) {
            $list->add_system_context();
        }
        return $list;
    }

    /**
     * Users in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        $userlist->add_from_sql('bookerid', 'SELECT bookerid FROM {local_sellcourses_order}', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_sellcourses_seat} WHERE userid IS NOT NULL', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_sellcourses_custuser}', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_sellcourses_termsack}', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_sellcourses_waitlist}', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_sellcourses_transfer} WHERE userid > 0', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {local_sellcourses_quote} WHERE userid > 0', []);
    }

    /**
     * Export user data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_system) {
                continue;
            }
            $sub = [get_string('pluginname', 'local_sellcourses')];
            $orders = $DB->get_records(
                'local_sellcourses_order',
                ['bookerid' => $userid],
                'id',
                'id, reference, status, total, currency, ponumber, timecreated'
            );
            writer::with_context($context)->export_data(
                array_merge($sub, [get_string('privacy:orders', 'local_sellcourses')]),
                (object)['orders' => array_values($orders)]
            );
            $seats = $DB->get_records_sql("SELECT s.id, p.name AS product, ss.name AS session, ss.timestart, s.status
                                             FROM {local_sellcourses_seat} s
                                             JOIN {local_sellcourses_product} p ON p.id = s.productid
                                             JOIN {local_sellcourses_session} ss ON ss.id = s.sessionid
                                            WHERE s.userid = :u", ['u' => $userid]);
            writer::with_context($context)->export_data(
                array_merge($sub, [get_string('privacy:seats', 'local_sellcourses')]),
                (object)['seats' => array_values($seats)]
            );
            $acks = $DB->get_records(
                'local_sellcourses_termsack',
                ['userid' => $userid],
                'id',
                'id, title, version, audience, ip, timeaccepted'
            );
            writer::with_context($context)->export_data(
                array_merge($sub, [get_string('privacy:terms', 'local_sellcourses')]),
                (object)['acceptances' => array_values($acks)]
            );
            $waits = $DB->get_records_sql("SELECT w.id, p.name AS product, ss.timestart, w.quantity, w.status, w.timecreated
                                             FROM {local_sellcourses_waitlist} w
                                             JOIN {local_sellcourses_product} p ON p.id = w.productid
                                             JOIN {local_sellcourses_session} ss ON ss.id = w.sessionid
                                            WHERE w.userid = :u", ['u' => $userid]);
            writer::with_context($context)->export_data(
                array_merge($sub, [get_string('privacy:waitlists', 'local_sellcourses')]),
                (object)['waitlists' => array_values($waits)]
            );
            $moves = $DB->get_records(
                'local_sellcourses_transfer',
                ['userid' => $userid],
                'id',
                'id, seatid, fromsessionid, tosessionid, reason, timecreated'
            );
            writer::with_context($context)->export_data(
                array_merge($sub, [get_string('privacy:transfers', 'local_sellcourses')]),
                (object)['transfers' => array_values($moves)]
            );
            $quotes = $DB->get_records(
                'local_sellcourses_quote',
                ['userid' => $userid],
                'id',
                'id, reference, status, participants, location, preferreddates, notes, total, timecreated'
            );
            writer::with_context($context)->export_data(
                array_merge($sub, [get_string('privacy:quotes', 'local_sellcourses')]),
                (object)['quotes' => array_values($quotes)]
            );
        }
    }

    /**
     * Anonymise one user's data.
     *
     * @param int $userid
     */
    protected static function anonymise(int $userid): void {
        global $DB;
        $DB->set_field('local_sellcourses_order', 'bookerid', 0, ['bookerid' => $userid]);
        $DB->set_field('local_sellcourses_seat', 'userid', null, ['userid' => $userid]);
        $DB->delete_records('local_sellcourses_custuser', ['userid' => $userid]);
        $DB->delete_records('local_sellcourses_termsack', ['userid' => $userid]);
        $DB->delete_records('local_sellcourses_waitlist', ['userid' => $userid]);
        $DB->set_field('local_sellcourses_transfer', 'reason', '', ['userid' => $userid]);
        $DB->set_field('local_sellcourses_transfer', 'userid', 0, ['userid' => $userid]);
        // Quotes belong to the customer account; keep the business record but remove the person.
        $DB->set_field('local_sellcourses_quote', 'notes', '', ['userid' => $userid]);
        $DB->set_field('local_sellcourses_quote', 'userid', 0, ['userid' => $userid]);
    }

    /**
     * Delete all users' data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if (!$context instanceof \context_system) {
            return;
        }
        $DB->set_field('local_sellcourses_order', 'bookerid', 0);
        $DB->set_field_select('local_sellcourses_seat', 'userid', null, 'userid IS NOT NULL');
        $DB->delete_records('local_sellcourses_custuser');
        $DB->delete_records('local_sellcourses_termsack');
        $DB->delete_records('local_sellcourses_invite');
        $DB->delete_records('local_sellcourses_waitlist');
        $DB->execute("UPDATE {local_sellcourses_transfer} SET userid = 0, reason = ''");
        $DB->execute("UPDATE {local_sellcourses_quote} SET userid = 0, notes = ''");
    }

    /**
     * Delete one user's data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_system) {
                self::anonymise((int)$contextlist->get_user()->id);
            }
        }
    }

    /**
     * Delete several users' data.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        foreach ($userlist->get_userids() as $userid) {
            self::anonymise((int)$userid);
        }
    }
}
