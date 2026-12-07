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
 * Pricing group form.
 *
 * @package    local_sellcourses
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_sellcourses\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Pricing group form: a discount for everything plus optional fixed prices per product.
 */
class pricegroup_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'name', get_string('pricegroupname', 'local_sellcourses'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addElement('text', 'discountpct', get_string('discountpct', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('discountpct', PARAM_FLOAT);
        $mform->addHelpButton('discountpct', 'discountpct', 'local_sellcourses');
        $mform->addElement('textarea', 'description', get_string('description', 'local_sellcourses'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('description', PARAM_TEXT);
        $mform->addElement('header', 'h_prices', get_string('fixedprices', 'local_sellcourses'));
        $mform->setExpanded('h_prices');
        $mform->addElement('static', 'fixedpriceshelp', '', get_string('fixedprices_help', 'local_sellcourses'));
        foreach ($this->_customdata['products'] as $p) {
            $label = format_string($p->name) . ($p->code ? ' (' . s($p->code) . ')' : '');
            $mform->addElement('text', 'price_' . $p->id, $label, ['size' => 8,
                'placeholder' => format_float((float)$p->price, 2, false)]);
            $mform->setType('price_' . $p->id, PARAM_TEXT); // Price, checked in validation().
            $mform->applyFilter('price_' . $p->id, 'trim');
        }
        $this->add_action_buttons(true, get_string('savepricegroup', 'local_sellcourses'));
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if ($data['discountpct'] < 0 || $data['discountpct'] > 100) {
            $errors['discountpct'] = get_string('error_percent', 'local_sellcourses');
        }
        foreach ($this->_customdata['products'] as $p) {
            $v = $data['price_' . $p->id] ?? '';
            if ($v !== '' && (!is_numeric($v) || $v < 0)) {
                $errors['price_' . $p->id] = get_string('error_negative', 'local_sellcourses');
            }
        }
        return $errors;
    }
}
