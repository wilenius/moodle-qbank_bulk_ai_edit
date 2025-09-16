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
 * Progress page for bulk AI edit jobs.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/question/editlib.php');

$taskid = required_param('taskid', PARAM_INT);
$cmid = required_param('cmid', PARAM_INT);

// Get module and context from cmid.
[$module, $cm] = get_module_from_cmid($cmid);
require_login($cm->course, false, $cm);
$context = context_module::instance($cmid);

require_capability('qbank/bulk_ai_edit:use', $context);

// Set up page.
$PAGE->set_context($context);
$PAGE->set_url('/question/bank/bulk_ai_edit/progress.php', ['taskid' => $taskid, 'cmid' => $cmid]);
$PAGE->set_title(get_string('bulk_edit_title', 'qbank_bulk_ai_edit') . ' - Progress');
$PAGE->set_heading(get_string('bulk_edit_title', 'qbank_bulk_ai_edit'));

// Get the progress bar for this task.
$progressidnumber = \core\output\stored_progress_bar::convert_to_idnumber(
    \qbank_bulk_ai_edit\task\process_bulk_edit::class,
    $taskid
);

$progressbar = \core\output\stored_progress_bar::get_by_idnumber($progressidnumber);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('bulk_edit_title', 'qbank_bulk_ai_edit') . ' - Progress');

// Render the progress page.
$templatedata = [
    'progressbar' => $progressbar ? $progressbar->get_content() : '',
    'cmid' => $cmid,
    'back_url' => new \moodle_url('/question/bank/bulk_ai_edit/bulk_edit.php', ['cmid' => $cmid])->out(false),
    'questionbank_url' => new \moodle_url('/question/edit.php', ['cmid' => $cmid])->out(false),
];

echo $OUTPUT->render_from_template('qbank_bulk_ai_edit/progress', $templatedata);
echo $OUTPUT->footer();