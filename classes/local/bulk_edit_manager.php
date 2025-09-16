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
 * Manager for bulk AI edit operations.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qbank_bulk_ai_edit\local;

/**
 * Manages bulk edit jobs and AI processing.
 */
class bulk_edit_manager {

    /**
     * Create a new bulk edit job.
     *
     * @param int $contextid The context ID.
     * @param array $questions Array of question objects.
     * @param string $prompt The modification prompt.
     * @param string $prefix The prefix for modified questions.
     * @return \stdClass The created job record.
     */
    public static function create_job(int $contextid, array $questions, string $prompt, string $prefix): \stdClass {
        global $DB, $USER;

        $time = time();

        // Create the job record.
        $job = new \stdClass();
        $job->userid = $USER->id;
        $job->contextid = $contextid;
        $job->prompt = $prompt;
        $job->prefix = $prefix;
        $job->status = 'pending';
        $job->total_questions = count($questions);
        $job->processed_questions = 0;
        $job->successful_questions = 0;
        $job->timecreated = $time;
        $job->timemodified = $time;

        $job->id = $DB->insert_record('qbank_bulk_ai_edit_jobs', $job);

        // Create question records for the job.
        foreach ($questions as $question) {
            $questionjob = new \stdClass();
            $questionjob->jobid = $job->id;
            $questionjob->originalquestionid = $question->id;
            $questionjob->status = 'pending';
            $questionjob->timecreated = $time;
            $questionjob->timemodified = $time;

            $DB->insert_record('qbank_bulk_ai_edit_questions', $questionjob);
        }

        return $job;
    }

    /**
     * Process a question with AI modification.
     *
     * @param int $jobid The job ID.
     * @param int $questionid The original question ID.
     * @return bool True if successful, false otherwise.
     */
    public static function process_question(int $jobid, int $questionid): bool {
        global $DB;

        try {
            // Get job and question details.
            $job = $DB->get_record('qbank_bulk_ai_edit_jobs', ['id' => $jobid], '*', MUST_EXIST);
            $question = question_manager::get_question_for_ai_processing($questionid);
            
            if (!$question) {
                throw new \moodle_exception('Question not found or not supported');
            }

            // Update question status to processing.
            $DB->set_field('qbank_bulk_ai_edit_questions', 'status', 'processing', 
                          ['jobid' => $jobid, 'originalquestionid' => $questionid]);

            // Convert question to GIFT format for AI processing.
            $giftformat = question_manager::question_to_gift($question);
            
            // Create AI prompt.
            $aiprompt = self::create_ai_prompt($job->prompt, $giftformat, $question);

            // Send request to AI Manager.
            $manager = new \local_ai_manager\manager('questiongeneration');
            $response = $manager->perform_request(
                $aiprompt,
                'qbank_bulk_ai_edit',
                $job->contextid,
                ['itemid' => $question->id]
            );

            if ($response->get_code() !== 200) {
                throw new \moodle_exception('AI request failed: ' . $response->get_errormessage());
            }

            // Process the AI response to create a new question.
            $newquestion = question_importer::import_question_from_gift($response->get_content(), $question, $job->prefix);

            if ($newquestion && isset($newquestion->id)) {
                // Update the question job record.
                $DB->set_field('qbank_bulk_ai_edit_questions', 'status', 'completed', 
                              ['jobid' => $jobid, 'originalquestionid' => $questionid]);
                $DB->set_field('qbank_bulk_ai_edit_questions', 'newquestionid', $newquestion->id, 
                              ['jobid' => $jobid, 'originalquestionid' => $questionid]);

                return true;
            } else {
                throw new \moodle_exception('Failed to create new question from AI response');
            }

        } catch (\Exception $e) {
            // Log the specific error for debugging
            mtrace("Error processing question {$questionid}: " . $e->getMessage());
            
            // Update question status to failed.
            $DB->set_field('qbank_bulk_ai_edit_questions', 'status', 'failed', 
                          ['jobid' => $jobid, 'originalquestionid' => $questionid]);
            $DB->set_field('qbank_bulk_ai_edit_questions', 'error_message', $e->getMessage(), 
                          ['jobid' => $jobid, 'originalquestionid' => $questionid]);
            
            return false;
        }
    }

    /**
     * Create AI prompt for question modification.
     *
     * @param string $userprompt The user's modification prompt.
     * @param string $giftformat The question in GIFT format.
     * @param \stdClass $question The original question object.
     * @return string The complete AI prompt.
     */
    private static function create_ai_prompt(string $userprompt, string $giftformat, \stdClass $question): string {
        $prompt = "You are a Moodle question editor. I will provide you with a question in GIFT format and instructions for modifying it.\n\n";
        $prompt .= "Instructions: {$userprompt}\n\n";
        $prompt .= "Original question in GIFT format:\n{$giftformat}\n\n";
        $prompt .= "Please modify the question according to the instructions and return the modified question in valid GIFT format.\n";
        $prompt .= "Important:\n";
        $prompt .= "- Maintain the question structure and type\n";
        $prompt .= "- Preserve the correct answers and their scoring\n";
        $prompt .= "- Only modify what is specifically requested in the instructions\n";
        $prompt .= "- Return only the GIFT format, no additional text or explanations\n";
        
        return $prompt;
    }


    /**
     * Update job status and progress.
     *
     * @param int $jobid The job ID.
     * @return void
     */
    public static function update_job_progress(int $jobid): void {
        global $DB;

        $job = $DB->get_record('qbank_bulk_ai_edit_jobs', ['id' => $jobid]);
        if (!$job) {
            return;
        }

        // Count processed and successful questions.
        $processed = $DB->count_records_select('qbank_bulk_ai_edit_questions', 
                                              'jobid = ? AND status IN (?, ?, ?)', 
                                              [$jobid, 'completed', 'failed', 'skipped']);
        $successful = $DB->count_records('qbank_bulk_ai_edit_questions', 
                                        ['jobid' => $jobid, 'status' => 'completed']);

        // Update job record.
        $job->processed_questions = $processed;
        $job->successful_questions = $successful;
        $job->timemodified = time();

        // Determine job status.
        if ($processed >= $job->total_questions) {
            $job->status = $successful > 0 ? 'completed' : 'failed';
            $job->timecompleted = time();
        } else if ($processed > 0) {
            $job->status = 'processing';
        }

        $DB->update_record('qbank_bulk_ai_edit_jobs', $job);
    }

    /**
     * Get job status and progress.
     *
     * @param int $jobid The job ID.
     * @return \stdClass|null The job record or null if not found.
     */
    public static function get_job_status(int $jobid): ?\stdClass {
        global $DB;

        return $DB->get_record('qbank_bulk_ai_edit_jobs', ['id' => $jobid]);
    }
}