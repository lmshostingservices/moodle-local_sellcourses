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
 * Data generator for Sell Courses tests.
 *
 * @package    local_sellcourses
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class local_sellcourses_generator extends component_generator_base {
    /**
     * Create a venue.
     *
     * @param array $data
     * @return stdClass
     */
    public function create_venue(array $data): stdClass {
        global $DB;
        $record = (object)array_merge(['name' => 'Venue', 'address' => '', 'capacity' => 0,
            'timecreated' => time(), 'timemodified' => time()], $data);
        $record->id = $DB->insert_record('local_sellcourses_venue', $record);
        return $record;
    }

    /**
     * Create a product. Pass 'course' as a course shortname to link it to that course.
     *
     * @param array $data
     * @return stdClass
     */
    public function create_product(array $data): stdClass {
        global $DB;
        if (isset($data['course'])) {
            $data['courseids'] = (string)$DB->get_field('course', 'id', ['shortname' => $data['course']], MUST_EXIST);
            unset($data['course']);
        }
        $record = (object)array_merge(['name' => 'Product', 'summary' => '', 'summaryformat' => FORMAT_HTML,
            'courseids' => '', 'price' => 0, 'delivery' => 'facetoface', 'visible' => 1,
            'timecreated' => time(), 'timemodified' => time()], $data);
        $record->id = $DB->insert_record('local_sellcourses_product', $record);
        return $record;
    }

    /**
     * Create a session. 'products' is a comma-separated list of product names it offers,
     * 'venue' a venue name and 'daysahead' how many days from now it starts.
     *
     * @param array $data
     * @return stdClass
     */
    public function create_session(array $data): stdClass {
        global $DB;
        $products = array_filter(array_map('trim', explode(',', $data['products'] ?? '')));
        $start = time() + (int)($data['daysahead'] ?? 10) * DAYSECS;
        if (isset($data['venue'])) {
            $data['venueid'] = $DB->get_field('local_sellcourses_venue', 'id', ['name' => $data['venue']], MUST_EXIST);
        }
        unset($data['products'], $data['daysahead'], $data['venue']);
        $record = (object)array_merge(['name' => 'Session', 'timestart' => $start, 'timeend' => $start + 8 * HOURSECS,
            'capacity' => 10, 'cutoffhours' => 0, 'status' => 'scheduled', 'private' => 0,
            'timecreated' => time(), 'timemodified' => time()], $data);
        $record->id = $DB->insert_record('local_sellcourses_session', $record);
        foreach ($products as $name) {
            $pid = $DB->get_field('local_sellcourses_product', 'id', ['name' => $name], MUST_EXIST);
            $DB->insert_record('local_sellcourses_offer', (object)['sessionid' => $record->id, 'productid' => $pid]);
        }
        return $record;
    }

    /**
     * Create a customer account. 'users' is a comma-separated list of usernames linked as company admins.
     *
     * @param array $data
     * @return stdClass
     */
    public function create_customer(array $data): stdClass {
        global $DB;
        $users = array_filter(array_map('trim', explode(',', $data['users'] ?? '')));
        unset($data['users']);
        $id = \local_sellcourses\local\order_manager::create_customer((object)array_merge(['type' => 'company'], $data));
        foreach ($users as $username) {
            $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
            \local_sellcourses\local\order_manager::link_user($id, $userid, 'admin');
        }
        return $DB->get_record('local_sellcourses_customer', ['id' => $id], '*', MUST_EXIST);
    }
}
