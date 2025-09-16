# Moodle 5.x Breaking Changes & Migration Guide

**CRITICAL**: Moodle 5.x introduced significant breaking changes that MUST be handled correctly.

## 🚨 Database Structure Breaking Changes

### Question Bank Tables (MAJOR BREAKING CHANGE)
- **REMOVED**: `question.category` field
- **NEW**: Three-table structure with versioning
- **IMPACT**: ALL question queries must be updated

**Migration Pattern:**
```php
// OLD (Moodle 4.x and earlier)
FROM {question} q
JOIN {question_categories} qc ON q.category = qc.id

// NEW (Moodle 5.x) 
FROM {question} q
JOIN {question_versions} qv ON qv.questionid = q.id
JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
```

## 🚨 URL Structure Breaking Changes

### Question Bank Access URLs
- **REMOVED**: `/question/bank/view.php`
- **NEW**: `/question/edit.php`

**Migration Pattern:**
```php
// OLD (Moodle 4.x)
$url = new \moodle_url('/question/bank/view.php', ['cmid' => $cmid]);

// NEW (Moodle 5.x)
$url = new \moodle_url('/question/edit.php', ['cmid' => $cmid]);
```

## 🚨 Question Creation Breaking Changes

### Required Database Entries
- **OLD**: Insert only into `{question}` table
- **NEW**: Must insert into THREE tables

**Migration Pattern:**
```php
// OLD (Moodle 4.x) - INCOMPLETE in 5.x
$question->id = $DB->insert_record('question', $question);

// NEW (Moodle 5.x) - REQUIRED
$question->id = $DB->insert_record('question', $question);

$questionbankentry = new \stdClass();
$questionbankentry->questioncategoryid = $question->category;
$questionbankentry->idnumber = $unique_idnumber; // MUST BE UNIQUE
$questionbankentry->ownerid = $question->createdby;
$questionbankentry->id = $DB->insert_record('question_bank_entries', $questionbankentry);

$questionversion = new \stdClass();
$questionversion->questionbankentryid = $questionbankentry->id;
$questionversion->questionid = $question->id;
$questionversion->version = 1;
$questionversion->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
$DB->insert_record('question_versions', $questionversion);
```

## 🚨 API Breaking Changes

### Question Context Access
- **REMOVED**: `get_question_bank()` methods in plugin features
- **NEW**: Use global `$PAGE` for context access

### File Requirements
- **NEW**: `editlib.php` required for `get_module_from_cmid()`

**Migration Pattern:**
```php
// NEW (Moodle 5.x) - REQUIRED
require_once($CFG->dirroot . '/question/editlib.php');
[$module, $cm] = get_module_from_cmid($cmid);
```

## 🚨 Constraint Breaking Changes

### Database Unique Constraints
- **NEW**: `(questioncategoryid, idnumber)` unique constraint on `question_bank_entries`
- **IMPACT**: Multiple questions with null/empty idnumber fail
- **SOLUTION**: Generate unique idnumbers for created questions

## Backward Compatibility Strategy

### Detection Pattern
```php
// Detect Moodle version in code
if (class_exists('\core_question\local\bank\question_version_status')) {
    // Moodle 5.x path
    $this->use_moodle5x_database_structure();
} else {
    // Legacy path
    $this->use_legacy_database_structure();
}
```

### Version-Specific Code Paths
```php
public function get_questions_by_ids(array $questionids): array {
    global $DB, $CFG;
    
    if ($CFG->version >= 2024042200) { // Moodle 5.0+
        return $this->get_questions_moodle5x($questionids);
    } else {
        return $this->get_questions_legacy($questionids);
    }
}
```

## Testing Strategy for Breaking Changes

### Essential Tests
1. **Database Structure**: Verify all queries use new table structure
2. **URL Structure**: Verify all links use new URLs  
3. **Question Creation**: Verify all three tables populated
4. **Context Access**: Verify no deprecated method calls
5. **Constraint Handling**: Test multiple question creation

### Migration Checklist
- [ ] All question queries updated to 3-table structure
- [ ] All URLs updated to new structure
- [ ] Question creation includes all required tables
- [ ] Unique constraints handled properly
- [ ] Required files included (editlib.php)
- [ ] Context access via $PAGE not deprecated methods

This guide ensures proper handling of ALL Moodle 5.x breaking changes that caused issues during development.