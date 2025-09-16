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
 * Helper class for importing AI-generated questions.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qbank_bulk_ai_edit\local;

/**
 * Handles importing of AI-generated questions.
 */
class question_importer {

    /**
     * Get or create a temporary category for importing questions.
     *
     * @param int $originalcategoryid The original question's category ID.
     * @return \stdClass The category object.
     */
    public static function get_or_create_import_category(int $originalcategoryid): \stdClass {
        global $DB;

        // Get the original category.
        $originalcategory = $DB->get_record('question_categories', ['id' => $originalcategoryid], '*', MUST_EXIST);
        
        // Return the same category - we'll import into the same location.
        return $originalcategory;
    }

    /**
     * Import a question from GIFT format content.
     *
     * @param string $giftcontent The GIFT format content.
     * @param \stdClass $originalquestion The original question for reference.
     * @param string $prefix The prefix for the new question name.
     * @return \stdClass The imported question object.
     * @throws \moodle_exception If import fails.
     */
    public static function import_question_from_gift(string $giftcontent, \stdClass $originalquestion, string $prefix): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/question/format.php');
        require_once($CFG->dirroot . '/question/format/gift/format.php');

        // Create GIFT importer instance.
        $importer = new \qformat_gift();

        // Set up category context.
        $category = self::get_or_create_import_category($originalquestion->categoryid);
        $context = \context::instance_by_id($category->contextid);

        $importer->setCategory($category);
        $importer->setContexts([$context]);
        $importer->setCourse((object)['id' => 1]); // Set a default course.

        // Parse the GIFT content.
        $lines = preg_split('/[\n\r]/', $giftcontent);
        $questiondata = $importer->readquestion($lines);

        if (!$questiondata) {
            throw new \moodle_exception('No valid questions found in AI response');
        }

        if (!$questiondata || isset($questiondata->error)) {
            throw new \moodle_exception('Invalid question format in AI response: ' . ($questiondata->error ?? 'Unknown error'));
        }

        // Modify question data.
        $questiondata->name = $prefix . $originalquestion->name;
        $questiondata->category = $originalquestion->categoryid;

        // Create the question.
        $question = self::create_question($questiondata, $context);

        return $question;
    }

    /**
     * Create a question from question data.
     *
     * @param \stdClass $questiondata The question data from import.
     * @param \context $context The context.
     * @return \stdClass The created question.
     */
    private static function create_question(\stdClass $questiondata, \context $context): \stdClass {
        global $DB, $USER;

        // Prepare question record.
        $question = new \stdClass();
        $question->category = $questiondata->category;
        $question->contextid = $context->id;
        $question->parent = 0;
        $question->name = $questiondata->name;
        $question->questiontext = $questiondata->questiontext ?? '';
        $question->questiontextformat = $questiondata->questiontextformat ?? FORMAT_HTML;
        $question->generalfeedback = $questiondata->generalfeedback ?? '';
        $question->generalfeedbackformat = $questiondata->generalfeedbackformat ?? FORMAT_HTML;
        $question->qtype = $questiondata->qtype;
        $question->length = 1;
        $question->stamp = make_unique_id_code();
        $question->version = make_unique_id_code();
        $question->hidden = 0;
        $question->timecreated = time();
        $question->timemodified = time();
        $question->createdby = $USER->id;
        $question->modifiedby = $USER->id;

        // Insert the question.
        $question->id = $DB->insert_record('question', $question);
        
        // Create a bank entry for the question (Moodle 5.x shared question banks).
        $questionbankentry = new \stdClass();
        $questionbankentry->questioncategoryid = $question->category;
        
        // Handle idnumber to avoid duplicate constraint violations
        $idnumber = $questiondata->idnumber ?? null;
        if (isset($idnumber) && (string)$idnumber === '') {
            $idnumber = null; // Convert empty string to null
        }
        
        // For AI-generated questions, generate unique idnumber if none provided
        if ($idnumber === null) {
            // Generate unique idnumber for AI-modified questions
            $idnumber = 'ai_bulk_edit_' . $question->id . '_' . time();
            
            // Ensure it's unique in the category
            $counter = 1;
            $originalidnumber = $idnumber;
            while ($DB->record_exists('question_bank_entries', 
                    ['idnumber' => $idnumber, 'questioncategoryid' => $question->category])) {
                $idnumber = $originalidnumber . '_' . $counter;
                $counter++;
            }
        } else {
            // Check for duplicate idnumber in the same category
            if ($DB->record_exists('question_bank_entries', 
                    ['idnumber' => $idnumber, 'questioncategoryid' => $question->category])) {
                $idnumber = 'ai_bulk_edit_' . $question->id . '_' . time(); // Fallback to generated
            }
        }
        
        $questionbankentry->idnumber = $idnumber;
        $questionbankentry->ownerid = $question->createdby;
        $questionbankentry->id = $DB->insert_record('question_bank_entries', $questionbankentry);
        
        // Create a version for the question.
        $questionversion = new \stdClass();
        $questionversion->questionbankentryid = $questionbankentry->id;
        $questionversion->questionid = $question->id;
        $questionversion->version = 1;
        $questionversion->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        $questionversion->id = $DB->insert_record('question_versions', $questionversion);

        // Handle question type specific data.
        if ($question->qtype === 'multichoice' && isset($questiondata->answer)) {
            self::save_multichoice_options($question, $questiondata);
        }

        return $question;
    }

    /**
     * Save multichoice question specific options and answers.
     *
     * @param \stdClass $question The question record.
     * @param \stdClass $questiondata The question data from import.
     */
    private static function save_multichoice_options(\stdClass $question, \stdClass $questiondata): void {
        global $DB;

        // Save options.
        $options = new \stdClass();
        $options->questionid = $question->id;
        $options->layout = $questiondata->layout ?? 0;
        $options->single = $questiondata->single ?? 1;
        $options->shuffleanswers = $questiondata->shuffleanswers ?? 1;
        // Handle combined feedback (can be arrays from GIFT parser)
        $correctfeedback = $questiondata->correctfeedback ?? '';
        if (is_array($correctfeedback)) {
            $options->correctfeedback = $correctfeedback['text'] ?? '';
            $options->correctfeedbackformat = $correctfeedback['format'] ?? FORMAT_HTML;
        } else {
            $options->correctfeedback = $correctfeedback;
            $options->correctfeedbackformat = FORMAT_HTML;
        }
        
        $partiallycorrectfeedback = $questiondata->partiallycorrectfeedback ?? '';
        if (is_array($partiallycorrectfeedback)) {
            $options->partiallycorrectfeedback = $partiallycorrectfeedback['text'] ?? '';
            $options->partiallycorrectfeedbackformat = $partiallycorrectfeedback['format'] ?? FORMAT_HTML;
        } else {
            $options->partiallycorrectfeedback = $partiallycorrectfeedback;
            $options->partiallycorrectfeedbackformat = FORMAT_HTML;
        }
        
        $incorrectfeedback = $questiondata->incorrectfeedback ?? '';
        if (is_array($incorrectfeedback)) {
            $options->incorrectfeedback = $incorrectfeedback['text'] ?? '';
            $options->incorrectfeedbackformat = $incorrectfeedback['format'] ?? FORMAT_HTML;
        } else {
            $options->incorrectfeedback = $incorrectfeedback;
            $options->incorrectfeedbackformat = FORMAT_HTML;
        }
        $options->answernumbering = $questiondata->answernumbering ?? 'abc';
        
        $DB->insert_record('qtype_multichoice_options', $options);

        // Save answers.
        if (isset($questiondata->answer) && is_array($questiondata->answer)) {
            foreach ($questiondata->answer as $key => $answerdata) {
                $answer = new \stdClass();
                $answer->question = $question->id;
                
                // Handle both array format (from GIFT parser) and string format
                if (is_array($answerdata)) {
                    $answer->answer = $answerdata['text'] ?? '';
                    $answer->answerformat = $answerdata['format'] ?? FORMAT_HTML;
                } else {
                    $answer->answer = $answerdata;
                    $answer->answerformat = FORMAT_HTML;
                }
                
                $answer->fraction = $questiondata->fraction[$key] ?? 0;
                
                // Handle feedback format
                $feedbackdata = $questiondata->feedback[$key] ?? '';
                if (is_array($feedbackdata)) {
                    $answer->feedback = $feedbackdata['text'] ?? '';
                    $answer->feedbackformat = $feedbackdata['format'] ?? FORMAT_HTML;
                } else {
                    $answer->feedback = $feedbackdata;
                    $answer->feedbackformat = FORMAT_HTML;
                }

                $DB->insert_record('question_answers', $answer);
            }
        }
    }
}