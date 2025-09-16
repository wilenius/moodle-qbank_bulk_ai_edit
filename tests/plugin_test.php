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
 * Tests for the bulk AI edit plugin.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qbank_bulk_ai_edit;

/**
 * Test basic plugin functionality.
 * 
 * @coversDefaultClass \qbank_bulk_ai_edit\plugin_feature
 */
final class plugin_test extends \advanced_testcase {

    /**
     * Test plugin feature class exists and can be instantiated.
     */
    public function test_plugin_feature_exists(): void {
        $this->assertTrue(class_exists('\qbank_bulk_ai_edit\plugin_feature'));
        
        // Create a dummy question bank for testing.
        $questionbank = $this->createMock('\core_question\local\bank\question_bank_base');
        
        $pluginfeature = new plugin_feature($questionbank);
        $this->assertInstanceOf(plugin_feature::class, $pluginfeature);
    }

    /**
     * Test navigation class exists.
     */
    public function test_navigation_exists(): void {
        $this->assertTrue(class_exists('\qbank_bulk_ai_edit\navigation'));
    }

    /**
     * Test question manager class exists.
     */
    public function test_question_manager_exists(): void {
        $this->assertTrue(class_exists('\qbank_bulk_ai_edit\local\question_manager'));
    }

    /**
     * Test supported question types.
     */
    public function test_supported_question_types(): void {
        $this->assertTrue(\qbank_bulk_ai_edit\local\question_manager::is_question_type_supported('multichoice'));
        $this->assertFalse(\qbank_bulk_ai_edit\local\question_manager::is_question_type_supported('essay'));
        $this->assertFalse(\qbank_bulk_ai_edit\local\question_manager::is_question_type_supported('truefalse'));
    }

    /**
     * Test bulk edit manager class exists.
     */
    public function test_bulk_edit_manager_exists(): void {
        $this->assertTrue(class_exists('\qbank_bulk_ai_edit\local\bulk_edit_manager'));
    }

    /**
     * Test task class exists.
     */
    public function test_task_exists(): void {
        $this->assertTrue(class_exists('\qbank_bulk_ai_edit\task\process_bulk_edit'));
    }
}