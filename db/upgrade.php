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
 * Upgrade steps for Sell Courses.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_sellcourses_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026112700) {
        // Phases 2 to 4: pricing groups, consolidated invoices, credit notes, Xero, waitlist, transfers,
        // quotes, promo codes and brands.
        $table = new xmldb_table('local_sellcourses_product');
        $field = new xmldb_field('brandid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('prereqcourseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('validitydays', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('privateenabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('privateperhead', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('dayrate', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('minimumcharge', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('minparticipants', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('local_sellcourses_session');
        $field = new xmldb_field('lmdays', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('lmpct', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('quoteid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('local_sellcourses_customer');
        $field = new xmldb_field('pricegroupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('invoicetiming', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'perbooking', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('poformat', XMLDB_TYPE_CHAR, '100', null, null, null, null, null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('local_sellcourses_order');
        $field = new xmldb_field('promoid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('discount', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('quoteid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('brandid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('invoiceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('local_sellcourses_orderline');
        $field = new xmldb_field('listprice', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $table = new xmldb_table('local_sellcourses_invoice');
        $field = new xmldb_field('brandid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('subtotal', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('consolidated', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $field = new xmldb_field('timesynced', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        $table = new xmldb_table('local_sellcourses_pricegroup');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('discountpct', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('name', XMLDB_INDEX_NOTUNIQUE, ['name']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_groupprice');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('pricegroupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('productid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('price', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('pricegroupid', XMLDB_KEY_FOREIGN, ['pricegroupid'], 'local_sellcourses_pricegroup', ['id']);
        $table->add_key('productid', XMLDB_KEY_FOREIGN, ['productid'], 'local_sellcourses_product', ['id']);
        $table->add_index('groupproduct', XMLDB_INDEX_UNIQUE, ['pricegroupid', 'productid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_invoiceline');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('invoiceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('orderid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('description', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('quantity', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', null);
        $table->add_field('unitprice', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('linetotal', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('gst', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('gstfree', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('invoiceid', XMLDB_KEY_FOREIGN, ['invoiceid'], 'local_sellcourses_invoice', ['id']);
        $table->add_index('orderid', XMLDB_INDEX_NOTUNIQUE, ['orderid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_creditnote');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('number', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('invoiceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('customerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('orderid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('total', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('gst', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('reason', XMLDB_TYPE_CHAR, '255', null, null, null, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'issued', null);
        $table->add_field('xeroid', XMLDB_TYPE_CHAR, '64', null, null, null, null, null);
        $table->add_field('timesynced', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('invoiceid', XMLDB_KEY_FOREIGN, ['invoiceid'], 'local_sellcourses_invoice', ['id']);
        $table->add_key('customerid', XMLDB_KEY_FOREIGN, ['customerid'], 'local_sellcourses_customer', ['id']);
        $table->add_index('number', XMLDB_INDEX_UNIQUE, ['number']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_xerolog');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('direction', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'push', null);
        $table->add_field('objecttype', XMLDB_TYPE_CHAR, '30', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('objectid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'ok', null);
        $table->add_field('message', XMLDB_TYPE_TEXT, null, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('timecreated', XMLDB_INDEX_NOTUNIQUE, ['timecreated']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_waitlist');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('sessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('productid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('quantity', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'waiting', null);
        $table->add_field('token', XMLDB_TYPE_CHAR, '64', null, null, null, null, null);
        $table->add_field('offerexpires', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('sessionid', XMLDB_KEY_FOREIGN, ['sessionid'], 'local_sellcourses_session', ['id']);
        $table->add_key('productid', XMLDB_KEY_FOREIGN, ['productid'], 'local_sellcourses_product', ['id']);
        $table->add_index('sessionstatus', XMLDB_INDEX_NOTUNIQUE, ['sessionid', 'status']);
        $table->add_index('token', XMLDB_INDEX_NOTUNIQUE, ['token']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_transfer');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('seatid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('fromsessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('tosessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('reason', XMLDB_TYPE_CHAR, '255', null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('seatid', XMLDB_KEY_FOREIGN, ['seatid'], 'local_sellcourses_seat', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_quote');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('reference', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('customerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('productid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'requested', null);
        $table->add_field('participants', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('location', XMLDB_TYPE_TEXT, null, null, null, null, null, null);
        $table->add_field('preferreddates', XMLDB_TYPE_TEXT, null, null, null, null, null, null);
        $table->add_field('notes', XMLDB_TYPE_TEXT, null, null, null, null, null, null);
        $table->add_field('days', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1', null);
        $table->add_field('traveldistance', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('proposeddate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('subtotal', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('gst', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('total', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('validuntil', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('token', XMLDB_TYPE_CHAR, '64', null, null, null, null, null);
        $table->add_field('sessionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('orderid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timesent', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timeaccepted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('customerid', XMLDB_KEY_FOREIGN, ['customerid'], 'local_sellcourses_customer', ['id']);
        $table->add_key('productid', XMLDB_KEY_FOREIGN, ['productid'], 'local_sellcourses_product', ['id']);
        $table->add_index('reference', XMLDB_INDEX_UNIQUE, ['reference']);
        $table->add_index('token', XMLDB_INDEX_NOTUNIQUE, ['token']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_quoteline');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('quoteid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('type', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'other', null);
        $table->add_field('description', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('quantity', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '1', null);
        $table->add_field('unitprice', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('linetotal', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('gstfree', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('quoteid', XMLDB_KEY_FOREIGN, ['quoteid'], 'local_sellcourses_quote', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_promo');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('code', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('description', XMLDB_TYPE_CHAR, '255', null, null, null, null, null);
        $table->add_field('discounttype', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'percent', null);
        $table->add_field('amount', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('productids', XMLDB_TYPE_CHAR, '255', null, null, null, null, null);
        $table->add_field('validfrom', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('validto', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('maxuses', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('uses', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('minseats', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('active', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1', null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('code', XMLDB_INDEX_UNIQUE, ['code']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_sellcourses_brand');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('shortname', XMLDB_TYPE_CHAR, '50', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null, null);
        $table->add_field('colour', XMLDB_TYPE_CHAR, '20', null, null, null, null, null);
        $table->add_field('logourl', XMLDB_TYPE_CHAR, '255', null, null, null, null, null);
        $table->add_field('abn', XMLDB_TYPE_CHAR, '30', null, null, null, null, null);
        $table->add_field('address', XMLDB_TYPE_TEXT, null, null, null, null, null, null);
        $table->add_field('email', XMLDB_TYPE_CHAR, '255', null, null, null, null, null);
        $table->add_field('website', XMLDB_TYPE_CHAR, '255', null, null, null, null, null);
        $table->add_field('invoicefooter', XMLDB_TYPE_TEXT, null, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('shortname', XMLDB_INDEX_UNIQUE, ['shortname']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Link existing invoices to their orders.
        $DB->execute("UPDATE {local_sellcourses_order} SET invoiceid = (SELECT MAX(i.id) FROM {local_sellcourses_invoice} i
                       WHERE i.orderid = {local_sellcourses_order}.id) WHERE invoiceid = 0 AND EXISTS (
                       SELECT 1 FROM {local_sellcourses_invoice} i2 WHERE i2.orderid = {local_sellcourses_order}.id)");

        upgrade_plugin_savepoint(true, 2026112700, 'local', 'sellcourses');
    }

    return true;
}
