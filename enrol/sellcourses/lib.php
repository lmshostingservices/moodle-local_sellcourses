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
 * Sell Courses enrolment method.
 *
 * Seats sold by local_sellcourses are enrolled through this method so every paid
 * enrolment can be traced back to its order and removed cleanly when cancelled.
 *
 * @package    enrol_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Enrolment plugin class.
 */
class enrol_sellcourses_plugin extends enrol_plugin {
    /**
     * Instances are created automatically by Sell Courses, but admins may add one by hand.
     *
     * @param int $courseid
     * @return bool
     */
    public function can_add_instance($courseid) {
        global $DB;
        $context = context_course::instance($courseid, MUST_EXIST);
        if (!has_capability('moodle/course:enrolconfig', $context) || !has_capability('enrol/sellcourses:config', $context)) {
            return false;
        }
        return !$DB->record_exists('enrol', ['courseid' => $courseid, 'enrol' => 'sellcourses']);
    }

    /**
     * Use the standard instance editing form.
     *
     * @return bool
     */
    public function use_standard_editing_ui() {
        return true;
    }

    /**
     * Add elements to the instance form.
     *
     * @param stdClass $instance
     * @param MoodleQuickForm $mform
     * @param context $context
     * @return void
     */
    public function edit_instance_form($instance, MoodleQuickForm $mform, $context) {
        $mform->addElement('text', 'name', get_string('custominstancename', 'enrol'));
        $mform->setType('name', PARAM_TEXT);
        $options = [ENROL_INSTANCE_ENABLED => get_string('yes'), ENROL_INSTANCE_DISABLED => get_string('no')];
        $mform->addElement('select', 'status', get_string('status', 'enrol_sellcourses'), $options);
        $roles = get_default_enrol_roles($context, $this->get_config('roleid'));
        $mform->addElement('select', 'roleid', get_string('defaultrole', 'enrol_sellcourses'), $roles);
        $mform->setDefault('roleid', $this->get_config('roleid'));
    }

    /**
     * Validate the instance form.
     *
     * @param array $data
     * @param array $files
     * @param stdClass $instance
     * @param context $context
     * @return array
     */
    public function edit_instance_validation($data, $files, $instance, $context) {
        return [];
    }

    /**
     * Instances may be deleted by managers.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_delete_instance($instance) {
        return has_capability('enrol/sellcourses:config', context_course::instance($instance->courseid));
    }

    /**
     * Instances may be hidden by managers.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function can_hide_show_instance($instance) {
        return has_capability('enrol/sellcourses:config', context_course::instance($instance->courseid));
    }

    /**
     * Managers may unenrol users by hand.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function allow_unenrol(stdClass $instance) {
        return true;
    }

    /**
     * Managers may change enrolment dates.
     *
     * @param stdClass $instance
     * @return bool
     */
    public function allow_manage(stdClass $instance) {
        return true;
    }

    /**
     * Restore an instance.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $course
     * @param int $oldid
     */
    public function restore_instance(restore_enrolments_structure_step $step, stdClass $data, $course, $oldid) {
        global $DB;
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => $this->get_name()]);
        $instanceid = $instance ? $instance->id : $this->add_instance($course, (array)$data);
        $step->set_mapping('enrol', $oldid, $instanceid);
    }

    /**
     * Restore a user enrolment.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $instance
     * @param int $userid
     * @param int $oldinstancestatus
     */
    public function restore_user_enrolment(restore_enrolments_structure_step $step, $data, $instance, $userid, $oldinstancestatus) {
        $this->enrol_user($instance, $userid, null, $data->timestart, $data->timeend, $data->status);
    }

    /**
     * Find or create this method's instance in a course.
     *
     * @param int $courseid
     * @return stdClass the enrol instance record
     */
    public function get_or_create_instance(int $courseid): stdClass {
        global $DB;
        $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'sellcourses'], '*', IGNORE_MULTIPLE);
        if ($instance) {
            return $instance;
        }
        $course = get_course($courseid);
        $id = $this->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED, 'roleid' => $this->get_config('roleid')]);
        return $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
    }
}
