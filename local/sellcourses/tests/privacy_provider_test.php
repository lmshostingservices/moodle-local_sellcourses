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
 * Privacy provider tests.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses;

use core_privacy\local\request\approved_contextlist;
use core_privacy\tests\provider_testcase;
use local_sellcourses\privacy\provider;

#[\PHPUnit\Framework\Attributes\CoversClass(\local_sellcourses\privacy\provider::class)]
/**
 * Privacy provider tests.
 *
 * @covers \local_sellcourses\privacy\provider
 */
final class privacy_provider_test extends provider_testcase {
    /**
     * A booker has data in the system context, and deletion anonymises it.
     */
    public function test_contexts_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $cid = local\order_manager::create_customer((object)['name' => 'Test']);
        local\order_manager::link_user($cid, $user->id, 'admin');
        $DB->insert_record('local_sellcourses_order', (object)['reference' => 'SC-TEST01', 'customerid' => $cid,
            'bookerid' => $user->id, 'status' => 'paid', 'timecreated' => time(), 'timemodified' => time()]);

        $contexts = provider::get_contexts_for_userid($user->id);
        $this->assertCount(1, $contexts);
        $this->assertEquals(\context_system::instance()->id, $contexts->current()->id);

        provider::delete_data_for_user(new approved_contextlist(
            $user,
            'local_sellcourses',
            [\context_system::instance()->id]
        ));
        $this->assertFalse($DB->record_exists('local_sellcourses_order', ['bookerid' => $user->id]));
        $this->assertFalse($DB->record_exists('local_sellcourses_custuser', ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists('local_sellcourses_order', ['reference' => 'SC-TEST01']));
    }

    /**
     * Waitlists, seat moves and quotes are found, exported and removed.
     */
    public function test_phase_two_data(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $now = time();
        $DB->insert_record('local_sellcourses_waitlist', (object)['sessionid' => 1, 'productid' => 1, 'userid' => $user->id,
            'quantity' => 2, 'status' => 'waiting', 'timecreated' => $now, 'timemodified' => $now]);
        $DB->insert_record('local_sellcourses_transfer', (object)['seatid' => 1, 'fromsessionid' => 1, 'tosessionid' => 2,
            'userid' => $user->id, 'reason' => 'Rostered on', 'timecreated' => $now]);
        $DB->insert_record('local_sellcourses_quote', (object)['reference' => 'Q-TEST01', 'customerid' => 1,
            'userid' => $user->id, 'productid' => 1, 'status' => 'requested', 'participants' => 8, 'location' => 'Bunbury',
            'notes' => 'Call Sam first', 'timecreated' => $now, 'timemodified' => $now]);

        $this->assertCount(1, provider::get_contexts_for_userid($user->id));
        $userlist = new \core_privacy\local\request\userlist(\context_system::instance(), 'local_sellcourses');
        provider::get_users_in_context($userlist);
        $this->assertContainsEquals((int)$user->id, array_map('intval', $userlist->get_userids()));

        $list = new approved_contextlist($user, 'local_sellcourses', [\context_system::instance()->id]);
        provider::export_user_data($list);
        $writer = \core_privacy\local\request\writer::with_context(\context_system::instance());
        $path = [get_string('pluginname', 'local_sellcourses'), get_string('privacy:quotes', 'local_sellcourses')];
        $quotes = $writer->get_data($path);
        $this->assertEquals('Q-TEST01', $quotes->quotes[0]->reference);

        provider::delete_data_for_user($list);
        $this->assertFalse($DB->record_exists('local_sellcourses_waitlist', ['userid' => $user->id]));
        $this->assertFalse($DB->record_exists('local_sellcourses_transfer', ['userid' => $user->id]));
        $quote = $DB->get_record('local_sellcourses_quote', ['reference' => 'Q-TEST01']);
        $this->assertEquals(0, $quote->userid);
        $this->assertSame('', (string)$quote->notes);
    }
}
