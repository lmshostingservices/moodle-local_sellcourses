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
 * Task: waitlist offers and quote expiry.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\task;

/**
 * Expires lapsed waitlist offers (passing the seats on) and quotes past their valid-until date.
 */
class waitlist_offers extends \core\task\scheduled_task {
    /**
     * Name.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_waitlist_offers', 'local_sellcourses');
    }

    /**
     * Run.
     */
    public function execute() {
        $offers = \local_sellcourses\local\waitlist::expire_offers();
        $quotes = \local_sellcourses\local\quotes::expire();
        mtrace("Sell Courses: {$offers} waitlist offers expired, {$quotes} quotes expired.");
    }
}
