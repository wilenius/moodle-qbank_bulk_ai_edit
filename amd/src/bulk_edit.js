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
 * JavaScript for bulk AI edit functionality.
 *
 * @module     qbank_bulk_ai_edit/bulk_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define(['jquery'], function($) {

    /**
     * Initialize the bulk edit interface.
     */
    var init = function() {
        var submitBtn = $('#submit-bulk-edit');

        // Form submission handling
        $('#bulk-ai-edit-form').on('submit', function(e) {
            e.preventDefault();

            var prompt = $('#modification-prompt').val().trim();
            if (prompt === '') {
                alert(M.util.get_string('error_invalid_prompt', 'qbank_bulk_ai_edit'));
                $('#modification-prompt').focus();
                return;
            }

            // Disable submit button to prevent double submission
            submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');

            // Show processing modal
            $('#processing-modal').modal('show');

            // Submit the form via AJAX
            var formData = $(this).serialize();
            
            $.ajax({
                url: 'process_bulk_edit.php',
                type: 'POST',
                data: formData,
                dataType: 'json',
                success: function(response) {
                    $('#processing-modal').modal('hide');
                    
                    if (response.success) {
                        // Redirect to status page
                        if (response.redirect) {
                            window.location.href = response.redirect;
                        } else {
                            alert(response.message);
                            location.reload();
                        }
                    } else {
                        alert(response.message || M.util.get_string('error_ai_request_failed', 'qbank_bulk_ai_edit', ''));
                        // Re-enable button on error
                        submitBtn.prop('disabled', false).html('<i class="fa fa-magic"></i> ' + M.util.get_string('process_with_ai', 'qbank_bulk_ai_edit'));
                    }
                },
                error: function(xhr, status, error) {
                    $('#processing-modal').modal('hide');
                    alert(M.util.get_string('error_ai_request_failed', 'qbank_bulk_ai_edit', error));
                    // Re-enable button on error
                    submitBtn.prop('disabled', false).html('<i class="fa fa-magic"></i> ' + M.util.get_string('process_with_ai', 'qbank_bulk_ai_edit'));
                }
            });
        });
    };

    return {
        init: init
    };
});