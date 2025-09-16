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

/**
 * Question bank plugin feature for bulk AI editing.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qbank_bulk_ai_edit;

use core_question\local\bank\plugin_features_base;
use core_question\local\bank\view;

/**
 * Question bank plugin feature class.
 */
class plugin_feature extends plugin_features_base {

    /**
     * Get bulk actions for the question bank.
     *
     * @param view $qbank The question bank view.
     * @return array Array of bulk actions.
     */
    public function get_bulk_actions(view $qbank): array {
        global $PAGE, $USER;

        // Check if AI Manager is available.
        if (!$this->is_ai_manager_available()) {
            return [];
        }

        // Check capabilities.
        if (!has_capability('moodle/question:editall', $PAGE->context) || 
            !has_capability('local/ai_manager:use', $PAGE->context)) {
            return [];
        }

        // Check AI configuration for question generation purpose.
        try {
            $aiconfig = \local_ai_manager\ai_manager_utils::get_ai_config($USER, $PAGE->context->id, null, ['questiongeneration']);
            if (empty($aiconfig)) {
                return [];
            }
        } catch (\Exception $e) {
            return [];
        }

        return [
            new bulk_ai_edit_action($qbank),
        ];
    }

    /**
     * Check if AI Manager plugin is available.
     *
     * @return bool True if available, false otherwise.
     */
    private function is_ai_manager_available(): bool {
        return class_exists('\local_ai_manager\manager') && 
               class_exists('\local_ai_manager\ai_manager_utils');
    }
}