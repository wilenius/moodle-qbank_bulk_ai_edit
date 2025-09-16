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
 * JavaScript for bulk AI edit status page.
 *
 * @module     qbank_bulk_ai_edit/status
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery'], function($) {

    /**
     * Initialize the status page with auto-refresh functionality.
     * 
     * @param {int} jobId The job ID to monitor
     */
    var init = function(jobId) {
        var refreshInterval = 5000; // 5 seconds
        var maxRefreshes = 120; // Stop after 10 minutes
        var refreshCount = 0;

        /**
         * Check if the job is still processing.
         */
        var isJobProcessing = function() {
            var alertInfo = $('.alert-info');
            return alertInfo.length > 0;
        };

        /**
         * Refresh the page to get updated status.
         */
        var refreshStatus = function() {
            if (!isJobProcessing() || refreshCount >= maxRefreshes) {
                return; // Job completed or max refreshes reached
            }

            refreshCount++;
            
            // Add a subtle indicator that we're refreshing
            var spinner = $('.spinner-border');
            if (spinner.length > 0) {
                spinner.removeClass('spinner-border-sm').addClass('spinner-border');
            }

            // Reload the page after a short delay
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        };

        // Only start auto-refresh if job is still processing
        if (isJobProcessing()) {
            setTimeout(refreshStatus, refreshInterval);
        }

        // Add visual feedback for long-running jobs
        if (refreshCount > 20) { // After 100 seconds
            var alertDiv = $('.alert-info');
            if (alertDiv.length > 0) {
                var message = alertDiv.find('small');
                message.text('This is taking longer than expected. You can safely close this page and return later.');
            }
        }
    };

    return {
        init: init
    };
});