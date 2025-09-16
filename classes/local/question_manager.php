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
 * Question manager for bulk AI edit operations.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qbank_bulk_ai_edit\local;

/**
 * Manages question operations for bulk AI editing.
 */
class question_manager {

    /**
     * Supported question types for bulk AI editing.
     */
    const SUPPORTED_QUESTION_TYPES = ['multichoice'];

    /**
     * Get questions available for bulk editing in a context.
     *
     * @param \context $context The context to search in.
     * @param int $categoryid Optional specific category ID.
     * @return array Array of question objects.
     */
    public static function get_questions_for_context(\context $context, int $categoryid = 0): array {
        global $DB;

        // Create named parameters for question types.
        $qtypeparams = [];
        $qtypesql = [];
        foreach (self::SUPPORTED_QUESTION_TYPES as $index => $qtype) {
            $paramname = 'qtype' . $index;
            $qtypeparams[$paramname] = $qtype;
            $qtypesql[] = ':' . $paramname;
        }

        $sql = "SELECT q.id, q.name, q.qtype, q.questiontext, qc.name as categoryname, qc.id as categoryid
                FROM {question} q
                JOIN {question_versions} qv ON qv.questionid = q.id
                JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                WHERE qc.contextid = :contextid
                AND q.parent = 0
                AND qv.status <> 'hidden'
                AND qv.version = (SELECT MAX(v.version) 
                                 FROM {question_versions} v 
                                 WHERE v.questionbankentryid = qbe.id)
                AND q.qtype IN (" . implode(',', $qtypesql) . ")";

        $params = ['contextid' => $context->id];
        $params = array_merge($params, $qtypeparams);

        if ($categoryid > 0) {
            $sql .= " AND qc.id = :categoryid";
            $params['categoryid'] = $categoryid;
        }

        $sql .= " ORDER BY qc.name, q.name";

        $questions = $DB->get_records_sql($sql, $params);

        // Process questions for display.
        $processedquestions = [];
        foreach ($questions as $question) {
            $processedquestions[$question->id] = [
                'id' => $question->id,
                'name' => $question->name,
                'qtype' => $question->qtype,
                'categoryname' => $question->categoryname,
                'categoryid' => $question->categoryid,
                'questiontext' => self::format_question_text($question->questiontext),
            ];
        }

        return $processedquestions;
    }

    /**
     * Get questions by their IDs.
     *
     * @param array $questionids Array of question IDs.
     * @return array Array of question objects.
     */
    public static function get_questions_by_ids(array $questionids): array {
        global $DB;

        if (empty($questionids)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($questionids, SQL_PARAMS_NAMED);

        // Create named parameters for question types to match the parameter style.
        $qtypeparams = [];
        $qtypesql = [];
        foreach (self::SUPPORTED_QUESTION_TYPES as $index => $qtype) {
            $paramname = 'qtype' . $index;
            $qtypeparams[$paramname] = $qtype;
            $qtypesql[] = ':' . $paramname;
        }

        $sql = "SELECT q.id, q.name, q.qtype, q.questiontext, qc.name as categoryname, qc.id as categoryid
                FROM {question} q
                JOIN {question_versions} qv ON qv.questionid = q.id
                JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                WHERE q.id $insql
                AND q.parent = 0
                AND qv.status <> 'hidden'
                AND qv.version = (SELECT MAX(v.version) 
                                 FROM {question_versions} v 
                                 WHERE v.questionbankentryid = qbe.id)
                AND q.qtype IN (" . implode(',', $qtypesql) . ")
                ORDER BY q.name";

        $params = array_merge($params, $qtypeparams);
        $questions = $DB->get_records_sql($sql, $params);

        // Process questions for display.
        $processedquestions = [];
        foreach ($questions as $question) {
            $processedquestions[$question->id] = [
                'id' => $question->id,
                'name' => $question->name,
                'qtype' => $question->qtype,
                'categoryname' => $question->categoryname,
                'categoryid' => $question->categoryid,
                'questiontext' => self::format_question_text($question->questiontext),
            ];
        }

        return $processedquestions;
    }

    /**
     * Get a question by ID with full details for AI processing.
     *
     * @param int $questionid The question ID.
     * @return \stdClass|null The question object or null if not found.
     */
    public static function get_question_for_ai_processing(int $questionid): ?\stdClass {
        global $DB;

        // Get question with category information using the Moodle 5.0 database structure.
        $sql = "SELECT q.*, qc.id as categoryid, qc.contextid, qv.version
                FROM {question} q
                JOIN {question_versions} qv ON qv.questionid = q.id
                JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                WHERE q.id = :questionid
                AND qv.status <> 'hidden'
                AND qv.version = (SELECT MAX(v.version) 
                                 FROM {question_versions} v 
                                 WHERE v.questionbankentryid = qbe.id)";

        $question = $DB->get_record_sql($sql, ['questionid' => $questionid], IGNORE_MISSING);
        if (!$question || !in_array($question->qtype, self::SUPPORTED_QUESTION_TYPES)) {
            return null;
        }

        // Load question type specific data.
        switch ($question->qtype) {
            case 'multichoice':
                return self::load_multichoice_question($question);
            default:
                return null;
        }
    }

    /**
     * Load multichoice question with options and answers.
     *
     * @param \stdClass $question Base question object.
     * @return \stdClass Complete multichoice question.
     */
    private static function load_multichoice_question(\stdClass $question): \stdClass {
        global $DB;

        // Load options.
        $options = $DB->get_record('qtype_multichoice_options', ['questionid' => $question->id]);
        if ($options) {
            $question->options = $options;
        }

        // Load answers.
        $answers = $DB->get_records('question_answers', ['question' => $question->id], 'id');
        if ($answers) {
            $question->answers = $answers;
        }

        return $question;
    }

    /**
     * Convert question to GIFT format for AI processing.
     *
     * @param \stdClass $question The question object.
     * @return string GIFT format representation.
     */
    public static function question_to_gift(\stdClass $question): string {
        switch ($question->qtype) {
            case 'multichoice':
                return self::multichoice_to_gift($question);
            default:
                return '';
        }
    }

    /**
     * Convert multichoice question to GIFT format.
     *
     * @param \stdClass $question The multichoice question.
     * @return string GIFT format string.
     */
    private static function multichoice_to_gift(\stdClass $question): string {
        $gift = "// Question: {$question->name}\n";
        $gift .= "::{$question->name}::{$question->questiontext}{\n";

        if (!empty($question->answers)) {
            foreach ($question->answers as $answer) {
                $fraction = $answer->fraction;
                if ($fraction > 0) {
                    $gift .= "    =" . strip_tags($answer->answer) . "\n";
                } else {
                    $gift .= "    ~" . strip_tags($answer->answer) . "\n";
                }
                if (!empty($answer->feedback)) {
                    $gift .= "    # " . strip_tags($answer->feedback) . "\n";
                }
            }
        }

        $gift .= "}\n\n";
        return $gift;
    }

    /**
     * Check if a question type is supported for bulk editing.
     *
     * @param string $qtype The question type.
     * @return bool True if supported, false otherwise.
     */
    public static function is_question_type_supported(string $qtype): bool {
        return in_array($qtype, self::SUPPORTED_QUESTION_TYPES);
    }

    /**
     * Format question text for display (strip HTML tags and truncate).
     *
     * @param string $questiontext The question text.
     * @param int $maxlength Maximum length to display.
     * @return string Formatted question text.
     */
    private static function format_question_text(string $questiontext, int $maxlength = 100): string {
        $text = strip_tags($questiontext);
        if (strlen($text) > $maxlength) {
            $text = substr($text, 0, $maxlength) . '...';
        }
        return $text;
    }
}