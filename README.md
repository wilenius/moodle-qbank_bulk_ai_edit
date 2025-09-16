# Question Bank Bulk AI Edit Plugin

A Moodle question bank plugin that provides bulk AI-powered editing functionality for questions using the local_ai_manager plugin.

## Features

- **Bulk Selection**: Select multiple questions from the question bank for simultaneous editing
- **AI-Powered Modifications**: Use natural language prompts to describe how questions should be modified
- **Question Prefixes**: Automatically add prefixes to modified questions to distinguish them from originals
- **Background Processing**: Large bulk operations run in the background with progress tracking
- **Multichoice Support**: Initial support for multichoice questions with extensible architecture for other question types

## Requirements

- Moodle 4.2 or later
- [local_ai_manager](https://github.com/mebis-lp/moodle-local_ai_manager) plugin
- Appropriate AI service configuration (ChatGPT, Gemini, Ollama, etc.)

## Installation

1. Download or clone this plugin to `/path/to/moodle/question/bank/bulk_ai_edit/`
2. Visit Site Administration > Notifications to complete the installation
3. Ensure the local_ai_manager plugin is installed and configured with AI services

## Usage

1. Navigate to any question bank in your Moodle site
2. Click on the "Bulk AI Edit" tab
3. Select the questions you want to modify using the checkboxes
4. Enter a modification prompt (e.g., "Add detailed feedback to all answer options")
5. Optionally customize the prefix for modified questions
6. Click "Preview changes" to start the AI processing
7. Monitor progress on the status page
8. View the newly created modified questions in the question bank

## Example Modification Prompts

- "Add detailed feedback to all answer options explaining why each is correct or incorrect"
- "Make the language more formal and academic"
- "Translate all question text to Spanish"
- "Add hints to help students understand the concepts"
- "Increase the difficulty level by adding more complex scenarios"

## Architecture

The plugin follows Moodle's question bank plugin architecture and integrates with:

- **Question Bank Interface**: Adds a navigation tab to the question bank
- **AI Manager Integration**: Uses the questiongeneration purpose for AI processing
- **Background Tasks**: Implements adhoc tasks for processing large batches
- **Database Tracking**: Stores job progress and results in custom tables

## File Structure

```
qbank_bulk_ai_edit/
├── version.php                      # Plugin metadata
├── classes/
│   ├── plugin_feature.php           # Main plugin integration
│   ├── navigation.php               # Question bank navigation
│   ├── local/
│   │   ├── question_manager.php     # Question handling logic
│   │   ├── bulk_edit_manager.php    # Bulk operation management
│   │   └── question_importer.php    # GIFT format importing
│   └── task/
│       └── process_bulk_edit.php    # Background processing task
├── db/
│   ├── access.php                   # Capabilities
│   └── install.xml                  # Database schema
├── lang/en/
│   └── qbank_bulk_ai_edit.php      # Language strings
├── templates/
│   ├── bulk_edit_form.mustache     # Main interface
│   └── job_status.mustache         # Status page
├── amd/src/
│   ├── bulk_edit.js               # Frontend functionality
│   └── status.js                  # Status page auto-refresh
├── bulk_edit.php                  # Main interface page
├── process_bulk_edit.php          # Form processing
├── status.php                     # Job status page
└── tests/
    └── plugin_test.php            # Unit tests
```

## Development

### Adding Support for New Question Types

1. Add the question type to `SUPPORTED_QUESTION_TYPES` in `question_manager.php`
2. Implement GIFT format conversion methods for the question type
3. Add appropriate handling in `question_importer.php`
4. Update language strings and documentation

### Testing

Run PHPUnit tests:
```bash
php vendor/bin/phpunit question/bank/bulk_ai_edit/tests/
```

## License

This plugin is licensed under the GNU General Public License v3.0.
