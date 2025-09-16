# Question Bank Plugin Development Guide - Moodle 5.x

You are developing a Moodle question bank (qbank) plugin for **Moodle 5.0+** with shared question banks. These plugins extend the question bank interface with additional columns, actions, filters, and controls.

## ⚠️ CRITICAL MOODLE 5.x PATTERNS & BUG PREVENTION

### 🚫 Context Access Anti-Patterns

**NEVER DO THIS in plugin_feature.php:**
```php
// ❌ WRONG - get_question_bank() doesn't exist in plugin_features_base
$context = $this->get_question_bank()->get_most_specific_context();

// ❌ WRONG - Circular dependency during initialization  
$contextparams = $this->get_question_bank()->get_pagevars('context');
```

**✅ CORRECT Pattern for Context Access:**
```php
// In plugin_feature.php - Use global $PAGE
public function get_bulk_actions(view $qbank): array {
    global $PAGE, $USER;
    
    // ✅ CORRECT - Access context via $PAGE
    if (!has_capability('moodle/question:editall', $PAGE->context)) {
        return [];
    }
    
    // ✅ CORRECT - Use $PAGE->context->id for API calls
    $config = \some_api::get_config($USER, $PAGE->context->id, null, ['purpose']);
    
    return [new your_bulk_action($qbank)];
}
```

### 🚫 Bulk Action vs Navigation Anti-Patterns

**NEVER DO THIS - Wrong Integration Type:**
```php
// ❌ WRONG - Don't use navigation for bulk operations on multiple questions
public function get_navigation_node(): ?navigation_node_base {
    // This creates a separate tab - wrong for bulk operations!
    return new navigation();
}
```

**✅ CORRECT - Bulk Actions for Multi-Question Operations:**
```php
// ✅ CORRECT - Use bulk actions for operations on selected questions
public function get_bulk_actions(view $qbank): array {
    // This integrates with "With selected" dropdown - correct!
    return [new your_bulk_action($qbank)];
}
```

### 🚫 Moodle 5.x Database Anti-Patterns

**NEVER DO THIS - Old Database Structure:**
```php
// ❌ WRONG - These fields/joins don't exist in Moodle 5.x
FROM {question} q
JOIN {question_categories} qc ON q.category = qc.id  // q.category doesn't exist
JOIN {question_bank_entries} qbe ON q.id = qbe.questionid  // qbe.questionid doesn't exist
```

**✅ CORRECT - Moodle 5.x Shared Question Banks Structure:**
```php
// ✅ CORRECT - Modern Moodle 5.x database structure
FROM {question} q
JOIN {question_versions} qv ON qv.questionid = q.id
JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid  
JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
WHERE qv.status <> 'hidden'
AND qv.version = (SELECT MAX(v.version) 
                  FROM {question_versions} v 
                  WHERE v.questionbankentryid = qbe.id)
```

### 🚫 SQL Parameter Anti-Patterns

**NEVER DO THIS - Mixed Parameter Types:**
```php
// ❌ WRONG - Mixing named and positional parameters
[$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED); // Named
$sql .= "AND q.qtype IN (" . implode(',', array_fill(0, count($types), '?')) . ")"; // Positional
$params = array_merge($params, $types); // Mixed - CAUSES ERROR!
```

**✅ CORRECT - Consistent Named Parameters:**
```php
// ✅ CORRECT - All parameters use named format
[$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);

$qtypeparams = [];
$qtypesql = [];
foreach ($types as $index => $qtype) {
    $paramname = 'qtype' . $index;
    $qtypeparams[$paramname] = $qtype;
    $qtypesql[] = ':' . $paramname;
}

$sql .= "AND q.qtype IN (" . implode(',', $qtypesql) . ")";
$params = array_merge($params, $qtypeparams);
```

### 🚫 PHP Syntax Anti-Patterns

**NEVER DO THIS - Method Chaining in Arrays:**
```php
// ❌ WRONG - Method chaining in array literals causes parse errors
$templatedata = [
    'returnurl' => new \moodle_url('/path', ['param' => $value])->out(false),
];
```

**✅ CORRECT - Separate Object Creation:**
```php
// ✅ CORRECT - Create objects first, then use in arrays
$returnurl = new \moodle_url('/path', ['param' => $value]);
$templatedata = [
    'returnurl' => $returnurl->out(false),
];
```

### 🚫 Language String Anti-Patterns

**NEVER DO THIS - Cache Issues:**
```php
// ❌ WRONG - Adding strings without version bump
$string['new_string'] = 'New String';
// Plugin version stays same - strings not loaded!
```

**✅ CORRECT - Proper String Management:**
```php
// ✅ CORRECT - Always bump version when adding strings
// In version.php: increment version number
$plugin->version = 2025091102; // Increment this!

// In lang file: use clear, descriptive identifiers  
$string['bulk_action_title'] = 'Bulk Action Title'; // Clear identifier
$string['your_feature_name'] = 'Feature Name'; // Not generic names
```

## Moodle 5.x Database Structure

### Understanding Shared Question Banks

Moodle 5.x uses a **three-table structure** for questions:

1. **{question}** - Contains question data (name, text, type, etc.)
2. **{question_versions}** - Links questions to question bank entries with versioning  
3. **{question_bank_entries}** - Groups question versions in categories (enables sharing)
4. **{question_categories}** - Contains category and context information

### Required Join Pattern for All Queries

```sql
-- Standard pattern for getting questions with category info
FROM {question} q
JOIN {question_versions} qv ON qv.questionid = q.id
JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid  
JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid

-- Always include version filtering
WHERE qv.status <> 'hidden'
AND qv.version = (SELECT MAX(v.version) 
                  FROM {question_versions} v 
                  WHERE v.questionbankentryid = qbe.id)
```

### Available Fields from Modern Structure

```php
// Question data
q.id, q.name, q.qtype, q.questiontext, q.generalfeedback

// Version data  
qv.version, qv.status, qv.id as versionid

// Question bank entry
qbe.id as questionbankentryid, qbe.idnumber, qbe.ownerid

// Category data
qc.id as categoryid, qc.name as categoryname, qc.contextid
```

## Bulk Action Implementation Patterns

### 1. Plugin Feature Class (Correct for Moodle 5.x)

```php
namespace qbank_yourplugin;

use core_question\local\bank\plugin_features_base;
use core_question\local\bank\view;

class plugin_feature extends plugin_features_base {
    
    public function get_bulk_actions(view $qbank): array {
        global $PAGE, $USER;

        // ✅ Use $PAGE->context, never get_question_bank()
        if (!has_capability('required/capability', $PAGE->context)) {
            return [];
        }

        // ✅ Check dependencies before creating actions
        if (!$this->is_dependency_available()) {
            return [];
        }

        return [new your_bulk_action($qbank)];
    }

    private function is_dependency_available(): bool {
        return class_exists('\required_plugin\class_name');
    }
}
```

### 2. Bulk Action Class (Moodle 5.x Pattern)

```php
namespace qbank_yourplugin;

use core_question\local\bank\bulk_action_base;

class your_bulk_action extends bulk_action_base {
    
    public function get_bulk_action_title(): string {
        return get_string('clear_action_title', 'qbank_yourplugin'); // Clear identifier
    }
    
    public function get_key(): string {
        return 'your_unique_key'; // Must be unique
    }
    
    // ✅ Simple static URL - handle context in target page
    public function get_bulk_action_url(): \moodle_url {
        return new \moodle_url('/question/bank/yourplugin/bulk_action.php');
    }
    
    public function get_bulk_action_capabilities(): ?array {
        return ['moodle/question:editall', 'your_plugin/capability:use'];
    }
}
```

### 3. Bulk Action Target Page (Essential Pattern)

```php
// File: bulk_action.php
<?php
require_once(__DIR__ . '/../../../config.php');

// ✅ CRITICAL: Use cmid parameter (not contextid)
$cmid = required_param('cmid', PARAM_INT);

// ✅ Standard Moodle 5.x pattern for context from cmid
[$module, $cm] = get_module_from_cmid($cmid);
require_login($cm->course, false, $cm);
$context = context_module::instance($cmid);

require_capability('your_plugin/capability:use', $context);

// ✅ Extract selected question IDs from bulk action form
$selectedquestions = [];
foreach ($_REQUEST as $key => $value) {
    if (preg_match('!^q([0-9]+)$!', $key, $matches)) {
        $questionid = (int)$matches[1];
        $selectedquestions[] = $questionid;
        // ✅ IMPORTANT: Check permission for each question
        question_require_capability_on($questionid, 'edit');
    }
}

if (empty($selectedquestions)) {
    $returnurl = new \moodle_url('/question/bank/view.php', ['cmid' => $cmid]);
    redirect($returnurl, 'No questions selected');
}

// ✅ Set up page with proper context
$PAGE->set_context($context);
$PAGE->set_url('/question/bank/yourplugin/bulk_action.php', ['cmid' => $cmid]);

// Process selected questions...
```

### 4. Question Manager Pattern (Moodle 5.x Compatible)

```php
namespace qbank_yourplugin\local;

class question_manager {
    
    // ✅ ESSENTIAL: Get questions by IDs using correct Moodle 5.x structure
    public static function get_questions_by_ids(array $questionids): array {
        global $DB;

        if (empty($questionids)) {
            return [];
        }

        [$insql, $params] = $DB->get_in_or_equal($questionids, SQL_PARAMS_NAMED);

        // ✅ Correct Moodle 5.x query structure
        $sql = "SELECT q.id, q.name, q.qtype, q.questiontext, 
                       qc.name as categoryname, qc.id as categoryid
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
                ORDER BY q.name";

        return $DB->get_records_sql($sql, $params);
    }
}
```

## User Experience Patterns

### Bulk Action UI Flow
1. **Question Bank**: Users select questions with checkboxes
2. **Bulk Menu**: Choose action from "With selected" dropdown
3. **Action Page**: Process selected questions (no re-selection needed!)
4. **Results**: Show results/status page

### Template Best Practices
- Show **summary** of selected questions, not selection interface
- Use **hidden inputs** to preserve question selection
- **Clear action buttons** with descriptive text
- **Progress feedback** for background operations

## Testing Checklist for Moodle 5.x

### Database Compatibility
- [ ] ✅ Uses {question_versions} table in all queries
- [ ] ✅ No references to old q.category field
- [ ] ✅ Version filtering with MAX() subquery
- [ ] ✅ Status filtering (hidden questions)

### Context & Parameters  
- [ ] ✅ Uses global $PAGE in plugin_feature.php
- [ ] ✅ Target page handles cmid parameter correctly
- [ ] ✅ No calls to get_question_bank() methods
- [ ] ✅ Proper context derivation from cmid

### SQL Parameters
- [ ] ✅ Consistent parameter naming (all named or all positional)
- [ ] ✅ No mixed parameter types in queries
- [ ] ✅ Proper parameter merging

### User Interface
- [ ] ✅ Bulk actions appear in "With selected" dropdown
- [ ] ✅ No redundant question selection interfaces
- [ ] ✅ Clear action flow from selection to processing

### Error Handling
- [ ] ✅ Graceful handling of no questions selected
- [ ] ✅ Individual question permission checking
- [ ] ✅ Proper redirects and error messages

This guide specifically addresses the common pitfalls in Moodle 5.x qbank plugin development and provides the correct patterns to avoid the database, context access, parameter mixing, and UI flow issues we encountered.