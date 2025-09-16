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
 * Process bulk AI edit requests.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/question/editlib.php');

// Only allow POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// Get parameters.
$cmid = required_param('cmid', PARAM_INT);
$questions = optional_param_array('questions', [], PARAM_INT);
$prompt = required_param('prompt', PARAM_TEXT);
$prefix = optional_param('prefix', get_string('question_prefix_default', 'qbank_bulk_ai_edit'), PARAM_TEXT);

// Validate session and capabilities.
require_sesskey();

// Get module and context from cmid.
[$module, $cm] = get_module_from_cmid($cmid);
require_login($cm->course, false, $cm);
$context = context_module::instance($cmid);

require_capability('qbank/bulk_ai_edit:use', $context);
require_capability('local/ai_manager:use', $context);

// Set response headers for JSON.
header('Content-Type: application/json');

try {
    // Validate input.
    if (empty($questions)) {
        throw new \moodle_exception('no_questions_selected', 'qbank_bulk_ai_edit');
    }

    if (empty(trim($prompt))) {
        throw new \moodle_exception('error_invalid_prompt', 'qbank_bulk_ai_edit');
    }

    // Check AI Manager availability.
    if (!class_exists('\local_ai_manager\manager')) {
        throw new \moodle_exception('error_no_ai_access', 'qbank_bulk_ai_edit');
    }

    // Validate questions exist and are editable.
    $validquestions = [];
    foreach ($questions as $questionid) {
        $question = \qbank_bulk_ai_edit\local\question_manager::get_question_for_ai_processing($questionid);
        if ($question && \qbank_bulk_ai_edit\local\question_manager::is_question_type_supported($question->qtype)) {
            $validquestions[] = $question;
        }
    }

    if (empty($validquestions)) {
        throw new \moodle_exception('error_no_questions', 'qbank_bulk_ai_edit');
    }

    // Create bulk edit job.
    $job = \qbank_bulk_ai_edit\local\bulk_edit_manager::create_job(
        $context->id,
        $validquestions,
        $prompt,
        $prefix
    );

    // Create unique task identifier for progress tracking.
    $uniqadhoctaskid = uniqid();

    // Queue the background task with progress support.
    $task = new \qbank_bulk_ai_edit\task\process_bulk_edit();
    $customdata = ['jobid' => $job->id, 'uniqadhoctaskid' => $uniqadhoctaskid];
    $task->set_custom_data($customdata);
    \core\task\manager::queue_adhoc_task($task);

    // Find the queued task to set up progress.
    $currentadhoctasks = \core\task\manager::get_adhoc_tasks(\qbank_bulk_ai_edit\task\process_bulk_edit::class);
    $adhoctask = null;
    foreach ($currentadhoctasks as $candidatetask) {
        $taskdata = $candidatetask->get_custom_data();
        if (isset($taskdata->uniqadhoctaskid) && $taskdata->uniqadhoctaskid === $uniqadhoctaskid) {
            $adhoctask = $candidatetask;
            break;
        }
    }

    if ($adhoctask) {
        // Initialize progress for the task.
        $adhoctask->initialise_stored_progress();
        
        // Buffer output to prevent HTML before JSON response.
        ob_start();
        $adhoctask->set_initial_progress();
        ob_end_clean();
        
        $redirecturl = new \moodle_url('/question/bank/bulk_ai_edit/progress.php', [
            'taskid' => $adhoctask->get_id(),
            'cmid' => $cmid
        ]);
    } else {
        // Fallback to old status page if task not found.
        $redirecturl = new \moodle_url('/question/bank/bulk_ai_edit/status.php', [
            'jobid' => $job->id,
            'cmid' => $cmid
        ]);
    }
    
    echo json_encode([
        'success' => true,
        'jobid' => $job->id,
        'message' => get_string('success_questions_queued', 'qbank_bulk_ai_edit', count($validquestions)),
        'redirect' => $redirecturl->out(false)
    ]);

} catch (\Exception $e) {
    // Return error response.
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}