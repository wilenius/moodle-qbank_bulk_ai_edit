# Lessons Learned: Moodle Plugin Development Improvements

Based on the qbank_bulk_ai_edit development experience, here are critical improvements for the modular prompt system.

## 🎯 Prompt System Enhancements Needed

### 1. Version Detection is CRITICAL
**Problem**: Spent significant time debugging Moodle 5.x breaking changes
**Solution**: Always detect and load version-specific prompts first

### 2. Progressive Prompt Loading Strategy
**Current**: Load all prompts upfront
**Improved**: Load prompts as issues are discovered

```
INITIAL LOAD: Base + Plugin Type + Version
ON ERROR: Load relevant debugging prompts
ON PATTERN: Load pattern-specific prompts
```

### 3. Bug Pattern Recognition
**Need**: Prompts that recognize common error patterns and suggest solutions

### 4. Integration Testing Prompts
**Need**: Prompts specifically for testing plugin integration with Moodle core

## 📚 New Prompt Categories Needed

### Database Migration Prompts
**File**: `.prompts/patterns/database-migration.md`
**Triggers**: Database structure changes, constraint violations
**Content**: Migration patterns, constraint handling, backward compatibility

### API Integration Prompts  
**File**: `.prompts/patterns/api-integration.md`
**Triggers**: Third-party API integration (AI Manager, etc.)
**Content**: Authentication, error handling, response parsing

### Background Task Prompts
**File**: `.prompts/patterns/background-tasks.md`  
**Triggers**: Adhoc tasks, progress tracking, cron processing
**Content**: Task patterns, progress systems, error recovery

### Form Processing Prompts
**File**: `.prompts/patterns/form-processing.md`
**Triggers**: Form submission, AJAX vs traditional, validation
**Content**: Processing patterns, security, user experience

### Question Format Prompts
**File**: `.prompts/patterns/question-formats.md`
**Triggers**: GIFT, XML, question import/export
**Content**: Format parsing, data structure handling, validation

## 🔧 Enhanced Prompt Structure

### Version-Aware Prompt Hierarchy
```
.prompts/
├── core/
│   ├── base-instructions.md           (Always load)
│   ├── moodle5x-breaking-changes.md   (Load if Moodle 5.x)
│   ├── moodle4x-differences.md        (Load if Moodle 4.x)
│   └── security-checklist.md          (Always load)
├── plugins/
│   ├── qbank-moodle5x-complete.md     (Most specific)
│   ├── qbank-moodle5x.md              (Version specific)  
│   ├── qbank.md                       (Generic fallback)
│   ├── mod-moodle5x.md                (Activity modules)
│   └── local-moodle5x.md              (Local plugins)
├── patterns/
│   ├── database-migration.md          (DB structure changes)
│   ├── api-integration.md             (External APIs)
│   ├── background-tasks.md            (Adhoc tasks)
│   ├── form-processing.md             (Forms and AJAX)
│   ├── question-formats.md            (Import/export)
│   └── progress-tracking.md           (User feedback)
├── debugging/
│   ├── context-access-errors.md       (get_question_bank() issues)
│   ├── database-constraint-errors.md  (Unique violations)
│   ├── parameter-mixing-errors.md     (SQL parameter issues)
│   ├── method-chaining-errors.md      (PHP syntax issues)
│   └── url-structure-errors.md        (404 errors)
└── testing/
    ├── integration-testing.md          (Moodle integration)
    ├── database-testing.md             (DB compatibility)
    └── ui-testing.md                   (User interface)
```

### Error-Triggered Loading
**Concept**: Load specific debugging prompts when errors detected

```bash
# Error pattern recognition
if [[ "$error_message" == *"get_question_bank"* ]]; then
    LOAD: .prompts/debugging/context-access-errors.md
fi

if [[ "$error_message" == *"duplicate key"* ]]; then
    LOAD: .prompts/debugging/database-constraint-errors.md
fi

if [[ "$error_message" == *"Mixed types of sql"* ]]; then
    LOAD: .prompts/debugging/parameter-mixing-errors.md
fi
```

## 🎯 Specific Prompt Improvements

### 1. Context Detection Enhancement
**Add to PROMPT.md**:
```bash
# Detect development context
if [[ -f "classes/plugin_feature.php" ]]; then
    CONTEXT_TYPE="qbank_plugin"
fi

if [[ -f "db/install.xml" ]] && grep -q "question" db/install.xml; then
    DATA_TYPE="question_handling"
fi

if [[ -d "classes/task" ]]; then
    FEATURES="$FEATURES background_tasks"
fi
```

### 2. Dependency Detection
**Add to base instructions**:
```bash
# Detect plugin dependencies
if grep -q "local_ai_manager" version.php; then
    DEPENDENCIES="$DEPENDENCIES ai_manager"
    LOAD: .prompts/patterns/api-integration.md
fi

if grep -q "stored_progress" classes/**/*.php; then
    FEATURES="$FEATURES progress_tracking"
    LOAD: .prompts/patterns/progress-tracking.md
fi
```

### 3. Progressive Learning System
**Add to PROMPT.md**:
```bash
# Learn from previous errors in session
if [[ -f ".claude/error_log.txt" ]]; then
    while read error_pattern; do
        case "$error_pattern" in
            *"context_access"*) LOAD: .prompts/debugging/context-access-errors.md ;;
            *"database_constraint"*) LOAD: .prompts/debugging/database-constraint-errors.md ;;
        esac
    done < .claude/error_log.txt
fi
```

## 🔄 Workflow Improvements

### Development Phase Detection
```bash
# Detect development phase
if [[ $(git log --oneline | wc -l) -lt 5 ]]; then
    DEV_PHASE="initial"
    LOAD: .prompts/tasks/create.md
elif grep -q "TODO\|FIXME" **/*.php; then
    DEV_PHASE="debugging"
    LOAD: .prompts/debugging/*.md
elif [[ -d "tests/" ]]; then
    DEV_PHASE="testing"
    LOAD: .prompts/testing/*.md
fi
```

### Quality Gates
```bash
# Require specific checks before marking complete
QUALITY_GATES=(
    "database_compatibility"
    "url_structure_updated"  
    "context_access_correct"
    "sql_parameters_consistent"
    "error_handling_complete"
)
```

## 📖 Documentation Strategy

### Self-Updating Prompts
**Concept**: Prompts that update themselves based on discovered patterns

### Pattern Library Growth
**Strategy**: Each new bug pattern becomes a prompt for future prevention

### Experience Aggregation  
**Goal**: Combine experiences across multiple plugin developments

## 🎯 Implementation Priority

1. **HIGH**: Version detection and loading system
2. **HIGH**: Error pattern recognition and targeted prompt loading
3. **MEDIUM**: Progressive prompt structure with patterns/
4. **MEDIUM**: Quality gates and phase detection
5. **LOW**: Self-updating and learning systems

This enhancement strategy transforms the prompt system from static instructions to an adaptive, learning system that improves with each development experience.