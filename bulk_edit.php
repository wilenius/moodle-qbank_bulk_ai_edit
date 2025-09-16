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
 * Main interface for bulk AI editing of questions.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/question/editlib.php');

// Get parameters from bulk action.
$cmid = required_param('cmid', PARAM_INT);
$bulk_ai_edit = optional_param('bulk_ai_edit', false, PARAM_BOOL);

// Get module and context from cmid.
[$module, $cm] = get_module_from_cmid($cmid);
require_login($cm->course, false, $cm);
$context = context_module::instance($cmid);

// Check capabilities.
require_capability('qbank/bulk_ai_edit:use', $context);
require_capability('local/ai_manager:use', $context);

// Check if AI Manager is available.
if (!class_exists('\local_ai_manager\manager')) {
    throw new \moodle_exception('error_no_ai_access', 'qbank_bulk_ai_edit');
}

// Set up page.
$PAGE->set_context($context);
$PAGE->set_url('/question/bank/bulk_ai_edit/bulk_edit.php', ['cmid' => $cmid]);
$PAGE->set_title(get_string('bulk_edit_title', 'qbank_bulk_ai_edit'));
$PAGE->set_heading(get_string('bulk_edit_title', 'qbank_bulk_ai_edit'));

// Get selected question IDs from the form submission.
$selectedquestions = [];
if ($bulk_ai_edit) {
    $rawquestions = $_REQUEST; // This handles both POST and GET
    foreach ($rawquestions as $key => $value) {
        if (preg_match('!^q([0-9]+)$!', $key, $matches)) {
            $questionid = $matches[1];
            $selectedquestions[] = (int)$questionid;
            // Verify user has permission to edit this question.
            question_require_capability_on((int)$questionid, 'edit');
        }
    }
}

// Check if form was submitted.
$prompt = optional_param('prompt', '', PARAM_TEXT);
$prefix = optional_param('prefix', get_string('question_prefix_default', 'qbank_bulk_ai_edit'), PARAM_TEXT);
$formsubmitted = !empty($prompt) && confirm_sesskey();

// Only check for empty selectedquestions if this is not a form submission.
if (!$formsubmitted && empty($selectedquestions)) {
    // Redirect back to question bank if no questions selected.
    $returnurl = new \moodle_url('/question/edit.php', ['cmid' => $cmid]);
    redirect($returnurl, get_string('error_no_questions', 'qbank_bulk_ai_edit'), null, \core\output\notification::NOTIFY_ERROR);
}

if ($formsubmitted) {
    // Process the form submission (like questiongen does).
    try {
        // Get questions from form submission.
        $formquestions = optional_param_array('questions', [], PARAM_INT);
        
        // Validate input.
        if (empty(trim($prompt))) {
            throw new \moodle_exception('error_invalid_prompt', 'qbank_bulk_ai_edit');
        }
        
        if (empty($formquestions)) {
            throw new \moodle_exception('error_no_questions', 'qbank_bulk_ai_edit');
        }

        // Check AI Manager availability.
        if (!class_exists('\\local_ai_manager\\manager')) {
            throw new \moodle_exception('error_no_ai_access', 'qbank_bulk_ai_edit');
        }

        // Validate questions exist and are editable.
        $validquestions = [];
        foreach ($formquestions as $questionid) {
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

        // Render progress page directly (like questiongen does).
        echo $OUTPUT->header();
        echo $OUTPUT->heading(get_string('bulk_edit_title', 'qbank_bulk_ai_edit') . ' - Progress');

        if ($adhoctask) {
            // Initialize progress for the task.
            $adhoctask->initialise_stored_progress();
            
            // Buffer output to prevent HTML before template render.
            ob_start();
            $adhoctask->set_initial_progress();
            ob_end_clean();
            
            $progressidnumber = \core\output\stored_progress_bar::convert_to_idnumber(
                \qbank_bulk_ai_edit\task\process_bulk_edit::class,
                $adhoctask->get_id()
            );
            $storedprogressbar = \core\output\stored_progress_bar::get_by_idnumber($progressidnumber);
            $progressbar = $storedprogressbar ? $storedprogressbar->get_content() : '';
            $backurl = new \moodle_url('/question/bank/bulk_ai_edit/bulk_edit.php', ['cmid' => $cmid]);
            $questionbankurl = new \moodle_url('/question/edit.php', ['cmid' => $cmid]);
            $templatedata = [
                'progressbar' => $progressbar,
                'cmid' => $cmid,
                'back_url' => $backurl->out(false),
                'questionbank_url' => $questionbankurl->out(false),
            ];
        } else {
            // No progress bar available.
            $backurl = new \moodle_url('/question/bank/bulk_ai_edit/bulk_edit.php', ['cmid' => $cmid]);
            $questionbankurl = new \moodle_url('/question/edit.php', ['cmid' => $cmid]);
            $templatedata = [
                'progressbar' => '',
                'cmid' => $cmid,
                'back_url' => $backurl->out(false),
                'questionbank_url' => $questionbankurl->out(false),
            ];
        }

        echo $OUTPUT->render_from_template('qbank_bulk_ai_edit/progress', $templatedata);
        echo $OUTPUT->footer();
        exit;

    } catch (\Exception $e) {
        // Handle errors by redirecting back with error message.
        $returnurl = new \moodle_url('/question/edit.php', ['cmid' => $cmid]);
        redirect($returnurl, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

// Get the selected questions (only needed for form display, not form processing).
$questions = \qbank_bulk_ai_edit\local\question_manager::get_questions_by_ids($selectedquestions);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('bulk_edit_title', 'qbank_bulk_ai_edit'));

// Render the bulk edit form.
$returnurl = new \moodle_url('/question/edit.php', ['cmid' => $cmid]);
$templatedata = [
    'cmid' => $cmid,
    'questions' => array_values($questions),
    'question_count' => count($questions),
    'sesskey' => sesskey(),
    'default_prefix' => get_string('question_prefix_default', 'qbank_bulk_ai_edit'),
    'returnurl' => $returnurl->out(false),
];

echo $OUTPUT->render_from_template('qbank_bulk_ai_edit/bulk_edit_form', $templatedata);
echo $OUTPUT->footer();