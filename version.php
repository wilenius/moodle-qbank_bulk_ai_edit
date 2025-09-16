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
 * Plugin version and other meta-data are defined here.
 *
 * @package    qbank_bulk_ai_edit
 * @copyright  2025 Your Name <your.email@example.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2025091102;        // The current plugin version (Date: YYYYMMDDXX).
$plugin->requires  = 2024042200;        // Requires this Moodle version.
$plugin->component = 'qbank_bulk_ai_edit'; // Full name of the plugin (used for diagnostics).
$plugin->maturity  = MATURITY_ALPHA;    // This version's maturity level.
$plugin->release   = 'v1.0.0-alpha';    // Human-readable version name.

// Plugin dependencies.
$plugin->dependencies = [
    'local_ai_manager' => 2025071600,   // Minimum version of AI Manager required.
];