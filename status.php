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
 * Status page for bulk AI edit jobs.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/question/editlib.php');

$jobid = required_param('jobid', PARAM_INT);
$cmid = required_param('cmid', PARAM_INT);

// Get module and context from cmid.
[$module, $cm] = get_module_from_cmid($cmid);
require_login($cm->course, false, $cm);
$context = context_module::instance($cmid);

require_capability('qbank/bulk_ai_edit:use', $context);

// Get job status.
$job = \qbank_bulk_ai_edit\local\bulk_edit_manager::get_job_status($jobid);
if (!$job) {
    throw new \moodle_exception('Job not found');
}

// Verify user owns the job.
if ($job->userid != $USER->id) {
    throw new \moodle_exception('accessdenied', 'admin');
}

// Set up page.
$PAGE->set_context($context);
$PAGE->set_url('/question/bank/bulk_ai_edit/status.php', ['jobid' => $jobid, 'cmid' => $cmid]);
$PAGE->set_title(get_string('bulk_edit_title', 'qbank_bulk_ai_edit') . ' - Status');
$PAGE->set_heading(get_string('bulk_edit_title', 'qbank_bulk_ai_edit'));
$PAGE->requires->js_call_amd('qbank_bulk_ai_edit/status', 'init', [$jobid]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('bulk_edit_title', 'qbank_bulk_ai_edit') . ' - Status');

// Calculate progress percentage.
$progress = $job->total_questions > 0 ? round(($job->processed_questions / $job->total_questions) * 100) : 0;

// Render status.
$templatedata = [
    'job' => $job,
    'progress' => $progress,
    'cmid' => $cmid,
    'is_completed' => in_array($job->status, ['completed', 'failed']),
    'is_successful' => $job->status === 'completed' && $job->successful_questions > 0,
    'back_url' => new \moodle_url('/question/bank/bulk_ai_edit/bulk_edit.php', ['cmid' => $cmid])->out(false),
    'questionbank_url' => new \moodle_url('/question/edit.php', ['cmid' => $cmid])->out(false),
];

echo $OUTPUT->render_from_template('qbank_bulk_ai_edit/job_status', $templatedata);
echo $OUTPUT->footer();