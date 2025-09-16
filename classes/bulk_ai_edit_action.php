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
 * Bulk action for AI editing of questions.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qbank_bulk_ai_edit;

use core_question\local\bank\bulk_action_base;

/**
 * Bulk action for AI editing of questions.
 */
class bulk_ai_edit_action extends bulk_action_base {

    /**
     * Get the title for this bulk action.
     *
     * @return string The title.
     */
    public function get_bulk_action_title(): string {
        return get_string('bulk_action_title', 'qbank_bulk_ai_edit');
    }

    /**
     * Get the key for this bulk action.
     *
     * @return string The key.
     */
    public function get_key(): string {
        return 'bulk_ai_edit';
    }

    /**
     * Get the URL for this bulk action.
     *
     * @return \moodle_url The URL.
     */
    public function get_bulk_action_url(): \moodle_url {
        return new \moodle_url('/question/bank/bulk_ai_edit/bulk_edit.php');
    }

    /**
     * Get the capabilities required for this bulk action.
     *
     * @return array|null Array of required capabilities.
     */
    public function get_bulk_action_capabilities(): ?array {
        return [
            'moodle/question:editall',
            'local/ai_manager:use',
        ];
    }

    /**
     * Initialize JavaScript for this bulk action.
     *
     * @return void
     */
    public function initialise_javascript(): void {
        global $PAGE;
        // Add any JavaScript initialization if needed
        $PAGE->requires->js_call_amd('qbank_bulk_ai_edit/bulk_edit', 'init');
    }
}