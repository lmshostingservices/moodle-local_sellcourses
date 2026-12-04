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
 * CSV import of customers, products and sessions.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * CSV import of customers, products and sessions (for moving off another booking system).
 *
 * The first row holds column names. Existing records are matched and updated: customers by name,
 * products by code, sessions by name and start time.
 */
class importer {
    /** Columns per import type; the first ones are required. */
    const COLUMNS = [
        'customers' => ['name', 'type', 'abn', 'billingemail', 'phone', 'paymentterms', 'creditapproved', 'porequired',
            'invoicetiming', 'pricegroup'],
        'products' => ['code', 'name', 'price', 'delivery', 'duration', 'courses', 'gstfree', 'visible', 'brand'],
        'sessions' => ['name', 'products', 'start', 'end', 'venue', 'capacity', 'minseats'],
    ];
    /** Required columns per type. */
    const REQUIRED = ['customers' => ['name'], 'products' => ['code', 'name', 'price'],
        'sessions' => ['name', 'products', 'start', 'capacity']];

    /**
     * Parse CSV text into rows keyed by column name.
     *
     * @param string $content
     * @return array [columns, rows]
     */
    public static function parse(string $content): array {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\n|\r/', trim($content));
        $columns = array_map(fn($c) => \core_text::strtolower(trim($c)), str_getcsv(array_shift($lines), ',', '"', '\\'));
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $values = str_getcsv($line, ',', '"', '\\');
            $row = [];
            foreach ($columns as $i => $c) {
                $row[$c] = trim($values[$i] ?? '');
            }
            $rows[] = $row;
        }
        return [$columns, $rows];
    }

    /**
     * Import (or dry-run) a file.
     *
     * @param string $type customers, products or sessions
     * @param string $content CSV text
     * @param bool $apply false to only check
     * @return array list of results: row number, action (create, update, error), name, message
     */
    public static function run(string $type, string $content, bool $apply): array {
        global $DB;
        [$columns, $rows] = self::parse($content);
        $missing = array_diff(self::REQUIRED[$type], $columns);
        if ($missing) {
            return [['row' => 1, 'action' => 'error', 'name' => '', 'message' => get_string(
                'import_missingcols',
                'local_sellcourses',
                implode(', ', $missing)
            )]];
        }
        $results = [];
        $transaction = $apply ? $DB->start_delegated_transaction() : null;
        $method = 'import_' . $type;
        foreach ($rows as $i => $row) {
            try {
                $results[] = ['row' => $i + 2] + self::$method($row, $apply);
            } catch (\Throwable $e) {
                $results[] = ['row' => $i + 2, 'action' => 'error', 'name' => reset($row), 'message' => $e->getMessage()];
            }
        }
        if ($transaction) {
            $transaction->allow_commit();
        }
        return $results;
    }

    /**
     * Yes/no value.
     *
     * @param string $v
     * @return int
     */
    protected static function bool(string $v): int {
        return in_array(\core_text::strtolower($v), ['1', 'y', 'yes', 'true']) ? 1 : 0;
    }

    /**
     * Import a customer row.
     *
     * @param array $r
     * @param bool $apply
     * @return array
     */
    protected static function import_customers(array $r, bool $apply): array {
        global $DB;
        if ($r['name'] === '') {
            throw new \moodle_exception('import_required', 'local_sellcourses', '', 'name');
        }
        $timing = $r['invoicetiming'] ?? '';
        if ($timing !== '' && !in_array($timing, ['perbooking', 'monthly', 'aftercourse'])) {
            throw new \moodle_exception('import_badvalue', 'local_sellcourses', '', 'invoicetiming');
        }
        $groupid = 0;
        if (($r['pricegroup'] ?? '') !== '') {
            $groupid = (int)$DB->get_field('local_sellcourses_pricegroup', 'id', ['name' => $r['pricegroup']]);
            if (!$groupid) {
                throw new \moodle_exception('import_badvalue', 'local_sellcourses', '', 'pricegroup');
            }
        }
        $record = ['type' => ($r['type'] ?? '') === 'person' ? 'person' : 'company', 'name' => $r['name'],
            'abn' => ($r['abn'] ?? '') ?: null, 'billingemail' => ($r['billingemail'] ?? '') ?: null,
            'phone' => ($r['phone'] ?? '') ?: null, 'creditapproved' => self::bool($r['creditapproved'] ?? ''),
            'porequired' => self::bool($r['porequired'] ?? ''), 'invoicetiming' => $timing ?: 'perbooking',
            'pricegroupid' => $groupid, 'timemodified' => time()];
        if (($r['paymentterms'] ?? '') !== '') {
            $record['paymentterms'] = (int)$r['paymentterms'];
        }
        $existing = $DB->get_record('local_sellcourses_customer', ['name' => $r['name']], 'id', IGNORE_MULTIPLE);
        if ($apply) {
            if ($existing) {
                $DB->update_record('local_sellcourses_customer', (object)(['id' => $existing->id] + $record));
            } else {
                order_manager::create_customer((object)$record);
            }
        }
        return ['action' => $existing ? 'update' : 'create', 'name' => $r['name'], 'message' => ''];
    }

    /**
     * Import a product row.
     *
     * @param array $r
     * @param bool $apply
     * @return array
     */
    protected static function import_products(array $r, bool $apply): array {
        global $DB;
        if ($r['code'] === '' || $r['name'] === '' || !is_numeric($r['price'])) {
            throw new \moodle_exception('import_required', 'local_sellcourses', '', 'code, name, price');
        }
        $courseids = [];
        foreach (array_filter(array_map('trim', explode('|', $r['courses'] ?? ''))) as $short) {
            $id = $DB->get_field('course', 'id', ['shortname' => $short]);
            if (!$id) {
                throw new \moodle_exception('import_nocourse', 'local_sellcourses', '', s($short));
            }
            $courseids[] = $id;
        }
        $brandid = 0;
        if (($r['brand'] ?? '') !== '') {
            $brand = brands::by_shortname($r['brand']);
            if (!$brand) {
                throw new \moodle_exception('import_badvalue', 'local_sellcourses', '', 'brand');
            }
            $brandid = (int)$brand->id;
        }
        $delivery = in_array($r['delivery'] ?? '', ['facetoface', 'blended', 'online']) ? $r['delivery'] : 'facetoface';
        $record = ['code' => $r['code'], 'name' => $r['name'], 'price' => round((float)$r['price'], 2), 'delivery' => $delivery,
            'duration' => ($r['duration'] ?? '') ?: null, 'courseids' => implode(',', $courseids),
            'gstfree' => self::bool($r['gstfree'] ?? ''), 'visible' => ($r['visible'] ?? '') === '' ? 1 : self::bool($r['visible']),
            'brandid' => $brandid, 'timemodified' => time()];
        $existing = $DB->get_record('local_sellcourses_product', ['code' => $r['code']], 'id', IGNORE_MULTIPLE);
        if ($apply) {
            if ($existing) {
                $DB->update_record('local_sellcourses_product', (object)(['id' => $existing->id] + $record));
            } else {
                $DB->insert_record('local_sellcourses_product', (object)($record + ['summaryformat' => FORMAT_HTML,
                    'sortorder' => 0, 'timecreated' => time()]));
            }
        }
        return ['action' => $existing ? 'update' : 'create', 'name' => $r['code'] . ' ' . $r['name'], 'message' => ''];
    }

    /**
     * Import a session row.
     *
     * @param array $r
     * @param bool $apply
     * @return array
     */
    protected static function import_sessions(array $r, bool $apply): array {
        global $DB;
        $start = strtotime($r['start']);
        $end = ($r['end'] ?? '') !== '' ? strtotime($r['end']) : $start;
        if (!$start || !$end || $end < $start) {
            throw new \moodle_exception('import_badvalue', 'local_sellcourses', '', 'start, end');
        }
        $products = [];
        foreach (array_filter(array_map('trim', explode('|', $r['products']))) as $code) {
            $pid = $DB->get_field('local_sellcourses_product', 'id', ['code' => $code], IGNORE_MULTIPLE);
            if (!$pid) {
                throw new \moodle_exception('import_noproduct', 'local_sellcourses', '', s($code));
            }
            $products[] = (int)$pid;
        }
        $venueid = null;
        if (($r['venue'] ?? '') !== '') {
            $venueid = $DB->get_field('local_sellcourses_venue', 'id', ['name' => $r['venue']], IGNORE_MULTIPLE) ?: null;
            if (!$venueid && $apply) {
                $venueid = $DB->insert_record('local_sellcourses_venue', (object)['name' => $r['venue'],
                    'capacity' => (int)$r['capacity'], 'timecreated' => time(), 'timemodified' => time()]);
            }
        }
        $record = ['name' => $r['name'], 'venueid' => $venueid, 'timestart' => $start, 'timeend' => $end,
            'capacity' => max(1, (int)$r['capacity']), 'minseats' => (int)($r['minseats'] ?? 0), 'timemodified' => time()];
        $existing = $DB->get_record(
            'local_sellcourses_session',
            ['name' => $r['name'], 'timestart' => $start],
            'id',
            IGNORE_MULTIPLE
        );
        if ($apply) {
            if ($existing) {
                $id = (int)$existing->id;
                $DB->update_record('local_sellcourses_session', (object)(['id' => $id] + $record));
            } else {
                $id = $DB->insert_record('local_sellcourses_session', (object)($record + ['status' => 'scheduled',
                    'private' => 0, 'bookopen' => 0, 'bookclose' => 0, 'cutoffhours' => 0, 'timecreated' => time()]));
            }
            foreach ($products as $pid) {
                if (!$DB->record_exists('local_sellcourses_offer', ['sessionid' => $id, 'productid' => $pid])) {
                    $DB->insert_record('local_sellcourses_offer', (object)['sessionid' => $id, 'productid' => $pid,
                        'price' => null]);
                }
            }
        }
        return ['action' => $existing ? 'update' : 'create', 'name' => $r['name'] . ' · ' . userdate(
            $start,
            get_string('strftimedatetimeshort', 'langconfig')
        ), 'message' => ''];
    }

    /**
     * A sample CSV for a type.
     *
     * @param string $type
     * @return string
     */
    public static function sample(string $type): string {
        $samples = [
            'customers' => "name,type,abn,billingemail,paymentterms,creditapproved,porequired,invoicetiming,pricegroup\n" .
                "Coastline Aged Care,company,51 824 753 556,accounts@coastline.example,30,yes,yes,monthly,\n",
            'products' => "code,name,price,delivery,duration,courses,gstfree,visible,brand\n" .
                "HLTAID011,Provide First Aid,165,blended,1 day,HLTAID011,no,yes,\n",
            'sessions' => "name,products,start,end,venue,capacity,minseats\n" .
                "First aid Perth CBD,HLTAID009|HLTAID011,2027-02-03 08:30,2027-02-03 16:30,Perth CBD Training Centre,20,6\n",
        ];
        return $samples[$type];
    }
}
