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
 * Adhoc task for processing bulk AI edit jobs.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qbank_bulk_ai_edit\task;

/**
 * Background task to process bulk AI edit jobs.
 */
class process_bulk_edit extends \core\task\adhoc_task {
    use \core\task\stored_progress_task_trait;

    /**
     * Execute the task.
     */
    public function execute() {
        global $DB;

        $data = $this->get_custom_data();
        $jobid = $data->jobid ?? null;

        if (!$jobid) {
            throw new \coding_exception('Job ID is required for bulk edit processing');
        }

        // Get the job.
        $job = $DB->get_record('qbank_bulk_ai_edit_jobs', ['id' => $jobid]);
        if (!$job) {
            throw new \coding_exception('Bulk edit job not found: ' . $jobid);
        }

        // Start progress tracking.
        $this->start_stored_progress();

        // Update job status to processing.
        $job->status = 'processing';
        $job->timemodified = time();
        $DB->update_record('qbank_bulk_ai_edit_jobs', $job);

        mtrace("Starting bulk AI edit job {$jobid} with {$job->total_questions} questions");

        // Set initial progress.
        $this->progress->update(0, $job->total_questions, 
            get_string('bulk_edit_starting', 'qbank_bulk_ai_edit'));

        // Get questions to process.
        $questions = $DB->get_records('qbank_bulk_ai_edit_questions', 
                                     ['jobid' => $jobid, 'status' => 'pending']);

        $processed = 0;
        $successful = 0;

        foreach ($questions as $questionjob) {
            try {
                mtrace("Processing question {$questionjob->originalquestionid}...");
                
                // Update progress with current status.
                $this->progress->update($processed, $job->total_questions,
                    get_string('bulk_edit_status', 'qbank_bulk_ai_edit', [
                        'current' => $processed + 1,
                        'total' => $job->total_questions
                    ]));
                
                $success = \qbank_bulk_ai_edit\local\bulk_edit_manager::process_question(
                    $jobid, 
                    $questionjob->originalquestionid
                );

                if ($success) {
                    $successful++;
                    mtrace("Question {$questionjob->originalquestionid} processed successfully");
                } else {
                    mtrace("Question {$questionjob->originalquestionid} processing failed");
                }

            } catch (\Exception $e) {
                mtrace("Error processing question {$questionjob->originalquestionid}: " . $e->getMessage());
            }

            $processed++;

            // Update progress.
            $this->progress->update($processed, $job->total_questions,
                get_string('bulk_edit_status', 'qbank_bulk_ai_edit', [
                    'current' => $processed,
                    'total' => $job->total_questions
                ]));

            // Update job progress periodically.
            if ($processed % 5 === 0 || $processed === count($questions)) {
                \qbank_bulk_ai_edit\local\bulk_edit_manager::update_job_progress($jobid);
                mtrace("Progress: {$processed}/" . count($questions) . " questions processed");
            }
        }

        // Final progress update.
        \qbank_bulk_ai_edit\local\bulk_edit_manager::update_job_progress($jobid);

        // Complete progress.
        if ($successful > 0) {
            $this->progress->update_full(100,
                get_string('bulk_edit_finished', 'qbank_bulk_ai_edit', [
                    'successful' => $successful,
                    'total' => $processed
                ]));
        } else {
            $this->progress->error(
                get_string('bulk_edit_failed', 'qbank_bulk_ai_edit', $processed));
        }

        mtrace("Bulk AI edit job {$jobid} completed. {$successful}/{$processed} questions processed successfully.");
    }

    /**
     * Set initial progress before task starts.
     *
     * @return void
     */
    public function set_initial_progress(): void {
        $this->progress->update_full(0, get_string('waitingforadhoctaskstart', 'qbank_bulk_ai_edit'));
    }

    /**
     * Get a descriptive name for this task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_process_bulk_edit', 'qbank_bulk_ai_edit');
    }
}