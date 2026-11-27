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
 * Promo code form.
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
 * Promo code form.
 */
class promo_form extends \moodleform {
    /**
     * Definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('text', 'code', get_string('promocode', 'local_sellcourses'), ['size' => 20,
            'style' => 'text-transform: uppercase']);
        $mform->setType('code', PARAM_ALPHANUMEXT);
        $mform->addRule('code', null, 'required', null, 'client');
        $mform->addElement('text', 'description', get_string('description', 'local_sellcourses'), ['size' => 60]);
        $mform->setType('description', PARAM_TEXT);
        $types = ['percent' => get_string('discount_percent', 'local_sellcourses'),
            'fixed' => get_string('discount_fixed', 'local_sellcourses')];
        $mform->addElement('select', 'discounttype', get_string('discounttype', 'local_sellcourses'), $types);
        $mform->addElement('text', 'amount', get_string('discountamount', 'local_sellcourses'), ['size' => 8]);
        $mform->setType('amount', PARAM_FLOAT);
        $mform->addRule('amount', null, 'required', null, 'client');
        $products = [];
        foreach ($this->_customdata['products'] as $p) {
            $products[$p->id] = format_string($p->name);
        }
        $mform->addElement(
            'autocomplete',
            'productids',
            get_string('promoproducts', 'local_sellcourses'),
            $products,
            ['multiple' => true, 'noselectionstring' => get_string('allproducts', 'local_sellcourses')]
        );
        $mform->addElement('date_time_selector', 'validfrom', get_string('validfrom', 'local_sellcourses'), ['optional' => true]);
        $mform->addElement('date_time_selector', 'validto', get_string('validto', 'local_sellcourses'), ['optional' => true]);
        $mform->addElement('text', 'maxuses', get_string('maxuses', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('maxuses', PARAM_INT);
        $mform->addHelpButton('maxuses', 'maxuses', 'local_sellcourses');
        $mform->addElement('text', 'minseats', get_string('promominseats', 'local_sellcourses'), ['size' => 6]);
        $mform->setType('minseats', PARAM_INT);
        $mform->addElement('advcheckbox', 'active', get_string('promoactive', 'local_sellcourses'));
        $mform->setDefault('active', 1);
        $this->add_action_buttons(true, get_string('savepromo', 'local_sellcourses'));
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);
        $code = \core_text::strtoupper(trim($data['code']));
        if (
            $DB->record_exists_select('local_sellcourses_promo', 'code = :c AND id <> :id', ['c' => $code,
                'id' => (int)$data['id']])
        ) {
            $errors['code'] = get_string('error_promoexists', 'local_sellcourses');
        }
        if ($data['amount'] <= 0 || ($data['discounttype'] === 'percent' && $data['amount'] > 100)) {
            $errors['amount'] = get_string('error_percent', 'local_sellcourses');
        }
        if (!empty($data['validfrom']) && !empty($data['validto']) && $data['validto'] <= $data['validfrom']) {
            $errors['validto'] = get_string('error_dates', 'local_sellcourses');
        }
        return $errors;
    }
}
