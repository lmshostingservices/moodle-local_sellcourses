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

namespace enrol_sellcourses;

use advanced_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(\enrol_sellcourses_plugin::class)]
/**
 * Tests for the Sell Courses enrolment method.
 *
 * @package    enrol_sellcourses
 * @category   test
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \enrol_sellcourses_plugin
 */
final class lib_test extends advanced_testcase {
    /**
     * The method is enabled on install and creates one instance per course.
     */
    public function test_get_or_create_instance(): void {
        global $DB;
        $this->resetAfterTest();
        $this->assertTrue(enrol_is_enabled('sellcourses'));
        $course = $this->getDataGenerator()->create_course();
        $plugin = enrol_get_plugin('sellcourses');

        $first = $plugin->get_or_create_instance($course->id);
        $second = $plugin->get_or_create_instance($course->id);
        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(ENROL_INSTANCE_ENABLED, $first->status);
        $this->assertEquals(1, $DB->count_records('enrol', ['courseid' => $course->id, 'enrol' => 'sellcourses']));
    }

    /**
     * Only one instance is allowed per course, and only for users who may configure it.
     */
    public function test_can_add_instance(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $plugin = enrol_get_plugin('sellcourses');

        $this->setAdminUser();
        $this->assertTrue($plugin->can_add_instance($course->id));
        $plugin->get_or_create_instance($course->id);
        $this->assertFalse($plugin->can_add_instance($course->id));

        $other = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse($plugin->can_add_instance($other->id));
    }

    /**
     * Users enrolled through the method get the configured role, and staff can unenrol them.
     */
    public function test_enrol_user(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $user = $this->getDataGenerator()->create_user();
        $plugin = enrol_get_plugin('sellcourses');
        $instance = $plugin->get_or_create_instance($course->id);

        $plugin->enrol_user($instance, $user->id, $instance->roleid ?: null);
        $context = \context_course::instance($course->id);
        $this->assertTrue(is_enrolled($context, $user));
        $this->assertTrue($plugin->allow_unenrol($instance));
        $this->assertTrue($plugin->allow_manage($instance));

        $plugin->unenrol_user($instance, $user->id);
        $this->assertFalse(is_enrolled($context, $user));
    }

    /**
     * The privacy provider declares that the plugin stores no personal data.
     */
    public function test_privacy_provider(): void {
        $this->assertInstanceOf(\core_privacy\local\metadata\null_provider::class, new \enrol_sellcourses\privacy\provider());
        $this->assertNotEmpty(get_string(\enrol_sellcourses\privacy\provider::get_reason(), 'enrol_sellcourses'));
    }
}
