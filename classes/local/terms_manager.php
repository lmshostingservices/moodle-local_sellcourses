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
 * Pre-enrolment documents and terms acceptance.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Versioned documents and acceptance records.
 */
class terms_manager {
    /**
     * Active documents for an audience (company or student), including "all".
     *
     * @param string $audience
     * @return array
     */
    public static function active(string $audience): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal([$audience, 'all'], SQL_PARAMS_NAMED);
        return $DB->get_records_select('local_sellcourses_terms', "active = 1 AND audience $insql", $params, 'id ASC');
    }

    /**
     * Record acceptance of documents.
     *
     * @param array $terms terms records accepted
     * @param int $userid who accepted
     * @param int|null $customerid on behalf of which customer
     * @param int|null $orderid for which order
     */
    public static function record(array $terms, int $userid, ?int $customerid, ?int $orderid): void {
        global $DB;
        $now = time();
        foreach ($terms as $t) {
            $DB->insert_record('local_sellcourses_termsack', (object)[
                'termsid' => $t->id,
                'version' => $t->version,
                'title' => $t->title,
                'audience' => $t->audience,
                'userid' => $userid,
                'customerid' => $customerid,
                'orderid' => $orderid,
                'ip' => getremoteaddr(),
                'timeaccepted' => $now,
            ]);
        }
    }

    /**
     * Template context for a list of documents.
     *
     * @param array $terms
     * @return array
     */
    public static function export(array $terms): array {
        $out = [];
        foreach ($terms as $t) {
            $out[] = [
                'id' => $t->id,
                'title' => format_string($t->title),
                'version' => $t->version,
                'content' => format_text($t->content, $t->contentformat, ['context' => \context_system::instance()]),
                'required' => (bool)$t->required,
            ];
        }
        return $out;
    }
}
