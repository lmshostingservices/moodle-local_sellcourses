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
 * Two-way Xero sync.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * Two-way Xero sync over the Xero Accounting API (OAuth 2.0).
 *
 * Out to Xero: contacts, invoices (including consolidated invoices), credit notes (allocated to the invoice) and
 * payments taken in Moodle. Back from Xero: payments recorded in Xero mark the Moodle invoice and its orders paid.
 */
class xero {
    /** OAuth scopes: Xero's granular scopes, required for apps created from 2 March 2026. */
    const SCOPES = 'openid profile email offline_access accounting.invoices accounting.payments accounting.contacts';

    /**
     * Plugin config value.
     *
     * @param string $name
     * @return string
     */
    protected static function cfg(string $name): string {
        return (string)get_config('local_sellcourses', $name);
    }

    /**
     * Whether sync is switched on and connected to an organisation.
     *
     * @return bool
     */
    public static function connected(): bool {
        return self::cfg('xeroenabled') && self::cfg('xerorefreshtoken') !== '' && self::cfg('xerotenantid') !== '';
    }

    /**
     * The OAuth redirect URI (this site's Xero page).
     *
     * @return \moodle_url
     */
    public static function redirect_uri(): \moodle_url {
        return new \moodle_url('/local/sellcourses/admin/xero.php');
    }

    /**
     * The Xero sign-in URL that starts the connection.
     *
     * @param string $state
     * @return \moodle_url
     */
    public static function authorize_url(string $state): \moodle_url {
        $base = rtrim(self::cfg('xeroauthurl') ?: 'https://login.xero.com', '/');
        return new \moodle_url($base . '/identity/connect/authorize', [
            'response_type' => 'code',
            'client_id' => self::cfg('xeroclientid'),
            'redirect_uri' => self::redirect_uri()->out(false),
            'scope' => trim(self::cfg('xeroscopes')) ?: self::SCOPES,
            'state' => $state,
        ]);
    }

    /**
     * Exchange an authorisation code (or refresh token) for tokens and store them.
     *
     * @param array $params grant parameters
     */
    protected static function token_request(array $params): void {
        $base = rtrim(self::cfg('xeroidentityurl') ?: 'https://identity.xero.com', '/');
        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Basic ' . base64_encode(self::cfg('xeroclientid') . ':' . self::cfg('xeroclientsecret')),
            'Content-Type: application/x-www-form-urlencoded',
        ]);
        $response = $curl->post($base . '/connect/token', http_build_query($params, '', '&'));
        $data = json_decode((string)$response, true);
        if (empty($data['access_token'])) {
            throw new \moodle_exception('xero_tokenfailed', 'local_sellcourses', '', s($data['error'] ?? $curl->error));
        }
        set_config('xeroaccesstoken', $data['access_token'], 'local_sellcourses');
        if (!empty($data['refresh_token'])) {
            set_config('xerorefreshtoken', $data['refresh_token'], 'local_sellcourses');
        }
        set_config('xerotokenexpires', time() + (int)($data['expires_in'] ?? 1800) - 60, 'local_sellcourses');
    }

    /**
     * Finish the connection: swap the code for tokens and pick the first organisation.
     *
     * @param string $code
     * @return string organisation name
     */
    public static function connect(string $code): string {
        self::token_request(['grant_type' => 'authorization_code', 'code' => $code,
            'redirect_uri' => self::redirect_uri()->out(false)]);
        $connections = self::api('GET', '/connections', null, false);
        if (empty($connections[0]['tenantId'])) {
            throw new \moodle_exception('xero_notenant', 'local_sellcourses');
        }
        set_config('xerotenantid', $connections[0]['tenantId'], 'local_sellcourses');
        set_config('xerotenantname', $connections[0]['tenantName'] ?? '', 'local_sellcourses');
        if (get_config('local_sellcourses', 'xerosyncfrom') === false) {
            set_config('xerosyncfrom', usergetmidnight(time()), 'local_sellcourses');
        }
        self::log('pull', 'connection', 0, 'ok', $connections[0]['tenantName'] ?? '');
        return (string)($connections[0]['tenantName'] ?? '');
    }

    /**
     * Forget the connection.
     */
    public static function disconnect(): void {
        foreach (['xeroaccesstoken', 'xerorefreshtoken', 'xerotokenexpires', 'xerotenantid', 'xerotenantname'] as $name) {
            unset_config($name, 'local_sellcourses');
        }
    }

    /**
     * Call the Xero API.
     *
     * @param string $method GET, POST or PUT
     * @param string $path e.g. /api.xro/2.0/Invoices
     * @param array|null $body JSON body
     * @param bool $tenant send the tenant header
     * @return array decoded response
     */
    public static function api(string $method, string $path, ?array $body = null, bool $tenant = true): array {
        if ((int)self::cfg('xerotokenexpires') < time() && self::cfg('xerorefreshtoken') !== '') {
            self::token_request(['grant_type' => 'refresh_token', 'refresh_token' => self::cfg('xerorefreshtoken')]);
        }
        $base = rtrim(self::cfg('xeroapiurl') ?: 'https://api.xero.com', '/');
        $headers = ['Authorization: Bearer ' . self::cfg('xeroaccesstoken'), 'Accept: application/json',
            'Content-Type: application/json'];
        if ($tenant) {
            $headers[] = 'xero-tenant-id: ' . self::cfg('xerotenantid');
        }
        $curl = new \curl();
        $curl->setHeader($headers);
        $json = $body === null ? '' : json_encode($body);
        if ($method === 'GET') {
            $response = $curl->get($base . $path);
        } else if ($method === 'PUT') {
            $response = $curl->put($base . $path, $json);
        } else {
            $response = $curl->post($base . $path, $json);
        }
        $info = $curl->get_info();
        $code = (int)($info['http_code'] ?? 0);
        $data = json_decode((string)$response, true);
        if ($code >= 300 || !is_array($data)) {
            $message = is_array($data) ? ($data['Message'] ?? $data['Detail'] ?? json_encode($data)) : ($curl->error ?: $response);
            throw new \moodle_exception('xero_apierror', 'local_sellcourses', '', s($code . ' ' . $message));
        }
        return $data;
    }

    /**
     * The Xero date format.
     *
     * @param int $time
     * @return string
     */
    protected static function date(int $time): string {
        return userdate($time, '%Y-%m-%d', 99, false);
    }

    /**
     * Make sure a customer exists in Xero as a contact.
     *
     * @param \stdClass $customer
     * @return string ContactID
     */
    public static function push_contact(\stdClass $customer): string {
        global $DB;
        if (!empty($customer->xeroid)) {
            return $customer->xeroid;
        }
        $contact = ['Name' => $customer->name, 'IsCustomer' => true];
        if ($customer->billingemail) {
            $contact['EmailAddress'] = $customer->billingemail;
        }
        if ($customer->abn) {
            $contact['TaxNumber'] = preg_replace('/\s+/', '', $customer->abn);
        }
        $data = self::api('POST', '/api.xro/2.0/Contacts', ['Contacts' => [$contact]]);
        $id = (string)($data['Contacts'][0]['ContactID'] ?? '');
        if ($id === '') {
            throw new \moodle_exception('xero_apierror', 'local_sellcourses', '', 'No ContactID');
        }
        $DB->set_field('local_sellcourses_customer', 'xeroid', $id, ['id' => $customer->id]);
        $customer->xeroid = $id;
        self::log('push', 'contact', (int)$customer->id, 'ok', $customer->name);
        return $id;
    }

    /**
     * Line items for Xero.
     *
     * @param array $lines with description, quantity, unitprice, gstfree
     * @return array
     */
    public static function line_items(array $lines): array {
        $items = [];
        foreach ($lines as $l) {
            $items[] = [
                'Description' => $l->description,
                'Quantity' => (float)$l->quantity,
                'UnitAmount' => (float)$l->unitprice,
                'AccountCode' => self::cfg('xerosalesaccount') ?: '200',
                'TaxType' => !empty($l->gstfree) ? 'EXEMPTOUTPUT' : (self::cfg('xerotaxtype') ?: 'OUTPUT'),
            ];
        }
        return $items;
    }

    /**
     * The Xero invoice payload for an invoice.
     *
     * @param \stdClass $invoice
     * @param string $contactid
     * @return array
     */
    public static function invoice_payload(\stdClass $invoice, string $contactid): array {
        $orders = invoicing::orders($invoice);
        $refs = array_map(fn($o) => $o->reference . ($o->ponumber ? ' PO ' . $o->ponumber : ''), $orders);
        return [
            'Type' => 'ACCREC',
            'Contact' => ['ContactID' => $contactid],
            'Date' => self::date((int)$invoice->timeissued),
            'DueDate' => self::date((int)max($invoice->timedue, $invoice->timeissued)),
            'InvoiceNumber' => $invoice->number,
            'Reference' => \core_text::substr(implode(', ', $refs), 0, 255),
            'CurrencyCode' => $invoice->currency,
            'LineAmountTypes' => get_config('local_sellcourses', 'gstinclusive') ? 'Inclusive' : 'Exclusive',
            'Status' => 'AUTHORISED',
            'LineItems' => self::line_items(invoicing::lines($invoice)),
        ];
    }

    /**
     * Send one invoice to Xero.
     *
     * @param \stdClass $invoice
     * @return string InvoiceID
     */
    public static function push_invoice(\stdClass $invoice): string {
        global $DB;
        $customer = $DB->get_record('local_sellcourses_customer', ['id' => $invoice->customerid], '*', MUST_EXIST);
        // Already in Xero (for example a sync cut off before we saved the ID): link it rather than send it twice.
        $found = self::api('GET', '/api.xro/2.0/Invoices?InvoiceNumbers=' . rawurlencode($invoice->number));
        $id = '';
        foreach ($found['Invoices'] ?? [] as $existing) {
            if (($existing['InvoiceNumber'] ?? '') === $invoice->number && ($existing['Status'] ?? '') !== 'DELETED') {
                $id = (string)$existing['InvoiceID'];
            }
        }
        if ($id === '') {
            try {
                $data = self::api('POST', '/api.xro/2.0/Invoices', ['Invoices' => [self::invoice_payload(
                    $invoice,
                    self::push_contact($customer)
                )]]);
            } catch (\moodle_exception $e) {
                if (empty($customer->xeroid) || !preg_match('/contact.*(not|could not be) found/i', $e->getMessage())) {
                    throw $e;
                }
                // The contact was deleted or merged in Xero: create it again and retry once.
                $DB->set_field('local_sellcourses_customer', 'xeroid', null, ['id' => $customer->id]);
                $customer->xeroid = null;
                $data = self::api('POST', '/api.xro/2.0/Invoices', ['Invoices' => [self::invoice_payload(
                    $invoice,
                    self::push_contact($customer)
                )]]);
            }
            $id = (string)($data['Invoices'][0]['InvoiceID'] ?? '');
        }
        if ($id === '') {
            throw new \moodle_exception('xero_apierror', 'local_sellcourses', '', 'No InvoiceID');
        }
        $DB->update_record('local_sellcourses_invoice', (object)['id' => $invoice->id, 'xeroid' => $id,
            'timesynced' => time()]);
        $invoice->xeroid = $id;
        self::log('push', 'invoice', (int)$invoice->id, 'ok', $invoice->number);
        return $id;
    }

    /**
     * Record a payment taken in Moodle (card) against the Xero invoice.
     *
     * @param \stdClass $invoice
     */
    public static function push_payment(\stdClass $invoice): void {
        global $DB;
        $bank = self::cfg('xerobankaccount');
        if ($bank === '') {
            return;
        }
        self::api('PUT', '/api.xro/2.0/Payments', ['Payments' => [[
            'Invoice' => ['InvoiceID' => $invoice->xeroid],
            'Account' => ['Code' => $bank],
            'Date' => self::date((int)($invoice->timepaid ?: time())),
            'Amount' => (float)$invoice->total,
            'Reference' => \core_text::substr((string)$invoice->paymentref, 0, 255),
        ]]]);
        $DB->set_field('local_sellcourses_invoice', 'timesynced', time(), ['id' => $invoice->id]);
        self::log('push', 'payment', (int)$invoice->id, 'ok', $invoice->number);
    }

    /**
     * Send a credit note and allocate it to its invoice while that is still unpaid.
     *
     * A note for a paid invoice stays unallocated in Xero, ready for the refund to be recorded against it.
     *
     * @param \stdClass $note credit note
     * @return string CreditNoteID
     */
    public static function push_creditnote(\stdClass $note): string {
        global $DB;
        $invoice = $DB->get_record('local_sellcourses_invoice', ['id' => $note->invoiceid], '*', MUST_EXIST);
        $customer = $DB->get_record('local_sellcourses_customer', ['id' => $note->customerid], '*', MUST_EXIST);
        $contactid = self::push_contact($customer);
        $lines = array_filter(invoicing::lines($invoice), fn($l) => (int)$l->orderid === (int)$note->orderid);
        $data = self::api('POST', '/api.xro/2.0/CreditNotes', ['CreditNotes' => [[
            'Type' => 'ACCRECCREDIT',
            'Contact' => ['ContactID' => $contactid],
            'Date' => self::date((int)$note->timecreated),
            'CreditNoteNumber' => $note->number,
            'Reference' => \core_text::substr($invoice->number . ($note->reason ? ' · ' . $note->reason : ''), 0, 255),
            'LineAmountTypes' => get_config('local_sellcourses', 'gstinclusive') ? 'Inclusive' : 'Exclusive',
            'Status' => 'AUTHORISED',
            'LineItems' => self::line_items($lines),
        ]]]);
        $id = (string)($data['CreditNotes'][0]['CreditNoteID'] ?? '');
        $DB->update_record('local_sellcourses_creditnote', (object)['id' => $note->id, 'xeroid' => $id ?: null,
            'timesynced' => time()]);
        if ($id && $invoice->xeroid && empty($invoice->timepaid)) {
            self::api('PUT', '/api.xro/2.0/CreditNotes/' . $id . '/Allocations', ['Allocations' => [[
                'Amount' => (float)$note->total,
                'Invoice' => ['InvoiceID' => $invoice->xeroid],
                'Date' => self::date(time()),
            ]]]);
        }
        self::log('push', 'creditnote', (int)$note->id, 'ok', $note->number);
        return $id;
    }

    /**
     * Bring back payments recorded in Xero for unpaid invoices.
     *
     * @return int invoices marked paid
     */
    public static function pull_payments(): int {
        global $DB;
        $open = $DB->get_records_select(
            'local_sellcourses_invoice',
            "status = 'issued' AND xeroid IS NOT NULL AND xeroid <> ''",
            null,
            'id',
            'id, xeroid, number'
        );
        $paid = 0;
        foreach (array_chunk($open, 50, true) as $chunk) {
            $byxero = [];
            foreach ($chunk as $inv) {
                $byxero[$inv->xeroid] = $inv;
            }
            $data = self::api('GET', '/api.xro/2.0/Invoices?IDs=' . implode(',', array_keys($byxero)));
            foreach ($data['Invoices'] ?? [] as $x) {
                $local = $byxero[$x['InvoiceID'] ?? ''] ?? null;
                if (!$local || ($x['Status'] ?? '') !== 'PAID') {
                    continue;
                }
                $ref = get_string('xero_paidref', 'local_sellcourses', $x['Payments'][0]['Reference'] ?? '');
                invoicing::mark_paid((int)$local->id, trim($ref));
                $DB->set_field('local_sellcourses_invoice', 'timesynced', time() + 1, ['id' => $local->id]);
                self::log('pull', 'payment', (int)$local->id, 'ok', $local->number);
                $paid++;
            }
        }
        return $paid;
    }

    /**
     * Run a full sync. Errors are logged per item and don't stop the rest.
     *
     * @return array counts: invoices, creditnotes, payments, paid, errors
     */
    public static function sync(): array {
        global $DB;
        $counts = ['invoices' => 0, 'creditnotes' => 0, 'payments' => 0, 'paid' => 0, 'errors' => 0];
        if (!self::connected()) {
            return $counts;
        }
        $since = (int)self::cfg('xerosyncfrom');
        $invoices = $DB->get_records_select(
            'local_sellcourses_invoice',
            "(xeroid IS NULL OR xeroid = '') AND status IN ('issued', 'paid', 'refunded') AND timecreated >= :since",
            ['since' => $since],
            'id'
        );
        foreach ($invoices as $invoice) {
            try {
                self::push_invoice($invoice);
                $counts['invoices']++;
                if (!empty($invoice->timepaid)) {
                    // Paid before it reached Xero (for example by card, or paid then refunded): record the payment.
                    self::push_payment($invoice);
                    $counts['payments']++;
                }
            } catch (\Throwable $e) {
                self::log('push', 'invoice', (int)$invoice->id, 'error', $e->getMessage());
                $counts['errors']++;
            }
        }
        $paidhere = $DB->get_records_select(
            'local_sellcourses_invoice',
            "status = 'paid' AND xeroid IS NOT NULL AND xeroid <> '' AND timepaid > timesynced"
        );
        foreach ($paidhere as $invoice) {
            try {
                self::push_payment($invoice);
                $counts['payments']++;
            } catch (\Throwable $e) {
                self::log('push', 'payment', (int)$invoice->id, 'error', $e->getMessage());
                $counts['errors']++;
            }
        }
        $notes = $DB->get_records_sql("SELECT c.* FROM {local_sellcourses_creditnote} c
                                         JOIN {local_sellcourses_invoice} i ON i.id = c.invoiceid
                                        WHERE (c.xeroid IS NULL OR c.xeroid = '') AND i.xeroid IS NOT NULL AND i.xeroid <> ''");
        foreach ($notes as $note) {
            try {
                self::push_creditnote($note);
                $counts['creditnotes']++;
            } catch (\Throwable $e) {
                self::log('push', 'creditnote', (int)$note->id, 'error', $e->getMessage());
                $counts['errors']++;
            }
        }
        try {
            $counts['paid'] = self::pull_payments();
        } catch (\Throwable $e) {
            self::log('pull', 'payment', 0, 'error', $e->getMessage());
            $counts['errors']++;
        }
        set_config('xerolastsync', time(), 'local_sellcourses');
        return $counts;
    }

    /**
     * Write to the sync log.
     *
     * @param string $direction push or pull
     * @param string $type
     * @param int $objectid
     * @param string $status ok or error
     * @param string $message
     */
    public static function log(string $direction, string $type, int $objectid, string $status, string $message = ''): void {
        global $DB;
        $DB->insert_record('local_sellcourses_xerolog', (object)['direction' => $direction, 'objecttype' => $type,
            'objectid' => $objectid, 'status' => $status, 'message' => \core_text::substr($message, 0, 1000),
            'timecreated' => time()]);
    }
}
