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
 * Admin settings and pages for Sell Courses.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig || has_capability('local/sellcourses:viewreports', context_system::instance())) {
    $ADMIN->add('localplugins', new admin_category('local_sellcourses_cat', get_string('pluginname', 'local_sellcourses')));

    $settings = new admin_settingpage('local_sellcourses', get_string('settings', 'local_sellcourses'));
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_heading(
            'local_sellcourses/h_payments',
            get_string('settings_payments', 'local_sellcourses'),
            ''
        ));
        $accounts = [0 => get_string('none')];
        if (!during_initial_install()) {
            foreach (\core_payment\helper::get_payment_accounts_menu(context_system::instance()) as $id => $name) {
                $accounts[$id] = $name;
            }
        }
        $settings->add(new admin_setting_configselect(
            'local_sellcourses/paymentaccount',
            get_string('paymentaccount', 'local_sellcourses'),
            get_string('paymentaccount_desc', 'local_sellcourses'),
            0,
            $accounts
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/currency',
            get_string('currency', 'local_sellcourses'),
            get_string('currency_desc', 'local_sellcourses'),
            'AUD',
            PARAM_ALPHA,
            4
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_sellcourses/gstinclusive',
            get_string('gstinclusive', 'local_sellcourses'),
            get_string('gstinclusive_desc', 'local_sellcourses'),
            1
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/gstrate',
            get_string('gstrate', 'local_sellcourses'),
            get_string('gstrate_desc', 'local_sellcourses'),
            '10',
            PARAM_FLOAT,
            4
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/holdminutes',
            get_string('holdminutes', 'local_sellcourses'),
            get_string('holdminutes_desc', 'local_sellcourses'),
            15,
            PARAM_INT,
            4
        ));

        $settings->add(new admin_setting_heading(
            'local_sellcourses/h_invoices',
            get_string('settings_invoices', 'local_sellcourses'),
            ''
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/paymentterms',
            get_string('paymentterms', 'local_sellcourses'),
            get_string('paymentterms_desc', 'local_sellcourses'),
            14,
            PARAM_INT,
            4
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/invoiceprefix',
            get_string('invoiceprefix', 'local_sellcourses'),
            '',
            'INV-',
            PARAM_ALPHANUMEXT,
            10
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/businessname',
            get_string('businessname', 'local_sellcourses'),
            '',
            '',
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/businessabn',
            get_string('businessabn', 'local_sellcourses'),
            '',
            '',
            PARAM_TEXT,
            20
        ));
        $settings->add(new admin_setting_configtextarea(
            'local_sellcourses/businessaddress',
            get_string('businessaddress', 'local_sellcourses'),
            '',
            ''
        ));
        $settings->add(new admin_setting_configtextarea(
            'local_sellcourses/paymentinstructions',
            get_string('paymentinstructions', 'local_sellcourses'),
            get_string('paymentinstructions_desc', 'local_sellcourses'),
            ''
        ));

        $settings->add(new admin_setting_heading(
            'local_sellcourses/h_booking',
            get_string('settings_booking', 'local_sellcourses'),
            ''
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/cataloguetitle',
            get_string('cataloguetitle', 'local_sellcourses'),
            '',
            get_string('booktraining', 'local_sellcourses'),
            PARAM_TEXT
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_sellcourses/guestcatalogue',
            get_string('guestcatalogue', 'local_sellcourses'),
            get_string('guestcatalogue_desc', 'local_sellcourses'),
            1
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_sellcourses/guestcheckout',
            get_string('guestcheckout', 'local_sellcourses'),
            get_string('guestcheckout_desc', 'local_sellcourses'),
            1
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/nominatedays',
            get_string('nominatedays', 'local_sellcourses'),
            get_string('nominatedays_desc', 'local_sellcourses'),
            7,
            PARAM_INT,
            4
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/invitedays',
            get_string('invitedays', 'local_sellcourses'),
            get_string('invitedays_desc', 'local_sellcourses'),
            14,
            PARAM_INT,
            4
        ));
        $settings->add(new admin_setting_heading(
            'local_sellcourses/h_waitlist',
            get_string('settings_waitlist', 'local_sellcourses'),
            get_string('settings_waitlist_desc', 'local_sellcourses')
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/waitlistofferhours',
            get_string('waitlistofferhours', 'local_sellcourses'),
            get_string('waitlistofferhours_desc', 'local_sellcourses'),
            24,
            PARAM_INT,
            4
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/reminderdays',
            get_string('reminderdays', 'local_sellcourses'),
            get_string('reminderdays_desc', 'local_sellcourses'),
            '30,14,7',
            PARAM_SEQUENCE,
            12
        ));
        $settings->add(new admin_setting_heading(
            'local_sellcourses/h_private',
            get_string('settings_private', 'local_sellcourses'),
            get_string('settings_private_desc', 'local_sellcourses')
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/travelrate',
            get_string('travelrate', 'local_sellcourses'),
            get_string('travelrate_desc', 'local_sellcourses'),
            '1.20',
            PARAM_FLOAT,
            6
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/travelfreekm',
            get_string('travelfreekm', 'local_sellcourses'),
            get_string('travelfreekm_desc', 'local_sellcourses'),
            50,
            PARAM_INT,
            6
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/quotevaliddays',
            get_string('quotevaliddays', 'local_sellcourses'),
            get_string('quotevaliddays_desc', 'local_sellcourses'),
            30,
            PARAM_INT,
            4
        ));
        $settings->add(new admin_setting_heading(
            'local_sellcourses/h_xero',
            get_string('settings_xero', 'local_sellcourses'),
            get_string('settings_xero_desc', 'local_sellcourses')
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_sellcourses/xeroenabled',
            get_string('xeroenabled', 'local_sellcourses'),
            get_string('xeroenabled_desc', 'local_sellcourses'),
            0
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/xeroclientid',
            get_string('xeroclientid', 'local_sellcourses'),
            get_string('xeroclientid_desc', 'local_sellcourses'),
            '',
            PARAM_ALPHANUMEXT,
            40
        ));
        $settings->add(new admin_setting_configpasswordunmask(
            'local_sellcourses/xeroclientsecret',
            get_string('xeroclientsecret', 'local_sellcourses'),
            '',
            ''
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/xerosalesaccount',
            get_string('xerosalesaccount', 'local_sellcourses'),
            get_string('xerosalesaccount_desc', 'local_sellcourses'),
            '200',
            PARAM_ALPHANUMEXT,
            8
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/xerobankaccount',
            get_string('xerobankaccount', 'local_sellcourses'),
            get_string('xerobankaccount_desc', 'local_sellcourses'),
            '',
            PARAM_ALPHANUMEXT,
            8
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/xerotaxtype',
            get_string('xerotaxtype', 'local_sellcourses'),
            get_string('xerotaxtype_desc', 'local_sellcourses'),
            'OUTPUT',
            PARAM_ALPHANUMEXT,
            12
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/xeroscopes',
            get_string('xeroscopes', 'local_sellcourses'),
            get_string('xeroscopes_desc', 'local_sellcourses'),
            \local_sellcourses\local\xero::SCOPES,
            PARAM_TEXT,
            60
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/xeroapiurl',
            get_string('xeroapiurl', 'local_sellcourses'),
            get_string('xeroapiurl_desc', 'local_sellcourses'),
            'https://api.xero.com',
            PARAM_URL,
            40
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/xeroidentityurl',
            get_string('xeroidentityurl', 'local_sellcourses'),
            get_string('xeroidentityurl_desc', 'local_sellcourses'),
            'https://identity.xero.com',
            PARAM_URL,
            40
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/xeroauthurl',
            get_string('xeroauthurl', 'local_sellcourses'),
            get_string('xeroauthurl_desc', 'local_sellcourses'),
            'https://login.xero.com',
            PARAM_URL,
            40
        ));
        $settings->add(new admin_setting_heading(
            'local_sellcourses/h_widget',
            get_string('settings_widget', 'local_sellcourses'),
            get_string('settings_widget_desc', 'local_sellcourses')
        ));
        $settings->add(new admin_setting_configcheckbox(
            'local_sellcourses/feedenabled',
            get_string('feedenabled', 'local_sellcourses'),
            get_string('feedenabled_desc', 'local_sellcourses'),
            1
        ));
        $settings->add(new admin_setting_configtext(
            'local_sellcourses/feedorigins',
            get_string('feedorigins', 'local_sellcourses'),
            get_string('feedorigins_desc', 'local_sellcourses'),
            '*',
            PARAM_TEXT,
            60
        ));
    }
    $ADMIN->add('local_sellcourses_cat', $settings);
    $settings = null;

    $ADMIN->add('local_sellcourses_cat', new admin_externalpage(
        'local_sellcourses_manage',
        get_string('managebookings', 'local_sellcourses'),
        new moodle_url('/local/sellcourses/admin/index.php'),
        'local/sellcourses:viewreports'
    ));
}
