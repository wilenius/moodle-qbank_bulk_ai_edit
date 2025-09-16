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
 * Language strings for bulk AI edit question bank plugin.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Bulk AI Edit';
$string['bulk_action_title'] = 'Bulk AI Edit';
$string['privacy:metadata'] = 'The Bulk AI Edit plugin does not store any personal data.';

// Main interface strings.
$string['bulk_edit_title'] = 'Bulk AI Edit Questions';
$string['selected_questions_summary'] = 'Selected Questions';
$string['process_with_ai'] = 'Process with AI';
$string['ai_processing_note'] = 'Questions will be processed in the background. You will be redirected to a status page to monitor progress.';
$string['modification_prompt'] = 'Modification prompt';
$string['modification_prompt_help'] = 'Enter instructions for how you want the AI to modify the selected questions. For example: "Add feedback to all answer options" or "Make the language more formal".';
$string['question_prefix'] = 'Prefix for modified questions';
$string['question_prefix_help'] = 'This text will be added to the beginning of the question name to distinguish modified questions from originals. Default: "AI-Modified: "';
$string['question_prefix_default'] = 'AI-Modified: ';

// Question selection strings.
$string['no_questions_selected'] = 'No questions selected. Please select at least one question to modify.';
$string['questions_selected'] = '{$a} questions selected';
$string['select_all'] = 'Select all';
$string['deselect_all'] = 'Deselect all';

// Processing strings.
$string['processing'] = 'Processing questions...';
$string['preview_changes'] = 'Preview changes';
$string['apply_changes'] = 'Apply changes';
$string['cancel'] = 'Cancel';

// Error messages.
$string['error_no_ai_access'] = 'AI Manager is not available or you do not have permission to use it.';
$string['error_no_questions'] = 'No questions found to modify.';
$string['error_invalid_prompt'] = 'Please provide a modification prompt.';
$string['error_ai_request_failed'] = 'AI request failed: {$a}';

// Success messages.
$string['success_questions_modified'] = 'Successfully modified {$a} questions.';

// Capabilities.
$string['bulk_ai_edit:use'] = 'Use bulk AI edit functionality';

// Question type support.
$string['supported_question_types'] = 'Supported question types';
$string['multichoice_support'] = 'Multiple choice questions';
$string['more_types_coming'] = 'More question types will be supported in future versions.';

// Form validation.
$string['required'] = 'This field is required';

// Task strings.
$string['task_process_bulk_edit'] = 'Process bulk AI edit job';

// Additional success messages.
$string['success_questions_queued'] = '{$a} questions have been queued for AI processing.';

// Job status strings.
$string['job_status_pending'] = 'Pending';
$string['job_status_processing'] = 'Processing';
$string['job_status_completed'] = 'Completed';
$string['job_status_failed'] = 'Failed';

// Progress strings for stored progress.
$string['waitingforadhoctaskstart'] = 'Waiting for background task to start...';
$string['bulk_edit_starting'] = 'Starting bulk AI edit process...';
$string['bulk_edit_status'] = 'Processing question {$a->current} of {$a->total}...';
$string['bulk_edit_finished'] = 'Completed! {$a->successful} of {$a->total} questions successfully processed.';
$string['bulk_edit_failed'] = 'Failed to process {$a} questions. Check error messages above.';

// Progress page strings.
$string['progress_unavailable'] = 'Progress information unavailable';
$string['progress_unavailable_desc'] = 'The progress information for this job could not be retrieved. The job may have already completed or there was an error.';
$string['go_to_question_bank'] = 'Go to Question Bank';
$string['back_to_bulk_edit'] = 'Back to Bulk Edit';