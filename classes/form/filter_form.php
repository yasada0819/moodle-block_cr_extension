<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace block_cr_extension\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Filter form of the view page.
 *
 * The fields are the ones set up in the report's Filters tab, built by Configurable Reports.
 * Sent with GET; view.php then redirects to a URL holding only the values, so that a filtered
 * view can be bookmarked and the tabs can carry the values on.
 *
 * @package    block_cr_extension
 * @copyright  2026 yasada0819
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class filter_form extends \moodleform {

    /** @var string[] Fields of the period filter. */
    protected const PERIOD = ['filter_starttime', 'filter_endtime'];

    /**
     * Form fields.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        // Nothing is lost by leaving the page with a filter half set.
        $mform->disable_form_change_checker();
        foreach (['id', 'courseid', 'chartid'] as $field) {
            $mform->addElement('hidden', $field, $this->_customdata[$field]);
            $mform->setType($field, PARAM_INT);
        }

        $this->_customdata['report']->add_filter_elements($mform);

        // The date selectors always hold a date, so searching for a text would also cut the data down to
        // their default (yesterday to tomorrow). The period counts only when it is asked for.
        if ($mform->elementExists(self::PERIOD[0])) {
            $mform->insertElementBefore(
                $mform->createElement('checkbox', 'useperiod', get_string('filterbyperiod', 'block_cr_extension')),
                self::PERIOD[0]);
            foreach (self::PERIOD as $field) {
                $mform->disabledIf($field, 'useperiod');
            }
        }

        // The value of %%FILTER_VAR%% only ever comes from the URL.
        $filtervar = optional_param('filter_var', '', PARAM_RAW);
        if ($filtervar !== '') {
            $mform->addElement('hidden', 'filter_var', $filtervar);
            $mform->setType('filter_var', PARAM_RAW);
        }

        $buttons = [$mform->createElement('submit', 'applyfilters', get_string('applyfilters', 'block_cr_extension'))];
        $params = $this->get_filter_params();
        if ($params) {
            $buttons[] = $mform->createElement('cancel', 'cancel', get_string('clearfilters', 'block_cr_extension'));
        }
        $mform->addGroup($buttons, 'buttons', '', ' ', false);

        $this->set_data($params + ['useperiod' => isset($params[self::PERIOD[0]]) ? 1 : 0]);
    }

    /**
     * The filter values of the request, as Configurable Reports will read them.
     *
     * @return array Name => value, or an array of values for a date. Empty when nothing is filtered.
     */
    public function get_filter_params(): array {
        $params = [];
        foreach ($this->_form->_elements as $element) {
            $name = (string) $element->getName();
            if (strpos($name, 'filter_') !== 0) {
                continue;
            }
            $multiple = $element instanceof \MoodleQuickForm_group ||
                ($element instanceof \MoodleQuickForm_select && $element->getMultiple());
            $value = $multiple ? optional_param_array($name, [], PARAM_RAW) : optional_param($name, '', PARAM_RAW);
            if ($value !== '' && $value !== []) {
                $params[$name] = $value;
            }
        }
        return $params;
    }

    /**
     * The filter values just sent with the form.
     *
     * @return array As get_filter_params(), without the period unless it was asked for.
     */
    public function get_submitted_filters(): array {
        $params = $this->get_filter_params();
        if (!optional_param('useperiod', 0, PARAM_BOOL)) {
            $params = array_diff_key($params, array_flip(self::PERIOD));
        }
        return $params;
    }
}
