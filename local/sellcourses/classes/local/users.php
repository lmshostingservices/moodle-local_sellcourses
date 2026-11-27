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
 * User account helpers.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\local;

/**
 * Finds or creates the accounts of bookers and attendees.
 */
class users {
    /**
     * Find a user by email, or create a manual account and email them a password.
     *
     * @param string $email
     * @param string $firstname
     * @param string $lastname
     * @param bool $sendpassword send the new account email when created
     * @return array [stdClass user, bool created]
     */
    public static function find_or_create(string $email, string $firstname, string $lastname, bool $sendpassword = true): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');
        $email = trim(\core_text::strtolower($email));
        if (!validate_email($email)) {
            throw new \moodle_exception('invalidemail');
        }
        $select = 'LOWER(email) = :email AND deleted = 0 AND mnethostid = :host';
        $existing = $DB->get_records_select(
            'user',
            $select,
            ['email' => $email, 'host' => $CFG->mnet_localhost_id],
            'confirmed DESC, id ASC',
            '*',
            0,
            1
        );
        if ($existing) {
            return [reset($existing), false];
        }
        $username = clean_param($email, PARAM_USERNAME);
        $base = $username;
        $i = 1;
        while ($DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id])) {
            $username = $base . $i++;
        }
        $user = (object)[
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'username' => $username,
            'email' => $email,
            'firstname' => trim($firstname),
            'lastname' => trim($lastname),
        ];
        if (method_exists(\core\user::class, 'create_user')) {
            // Moodle 5.3 and later.
            $user->id = \core\user::create_user($user, false, true);
        } else {
            $user->id = user_create_user($user, false, true);
        }
        $user = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
        if ($sendpassword) {
            setnew_password_and_mail($user);
        }
        return [$user, true];
    }
}
