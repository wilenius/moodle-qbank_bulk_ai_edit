# Database Constraint Violation Debugging

**Error Patterns**: 
- `duplicate key value violates unique constraint`
- `m_quesbankentr_queidn_uix`
- `Key (questioncategoryid, idnumber)=(X, ) already exists`

## 🚨 Root Cause Analysis

### Common Constraint Violations in Moodle 5.x

1. **question_bank_entries unique constraint** on `(questioncategoryid, idnumber)`
2. **Multiple NULL/empty idnumbers** in same category
3. **PostgreSQL treats empty strings as equal** values

## 🔧 Debugging Steps

### 1. Identify the Constraint
```sql
-- Check existing entries in problematic category
SELECT questioncategoryid, idnumber, COUNT(*) 
FROM mdl_question_bank_entries 
WHERE questioncategoryid = [CATEGORY_ID]
GROUP BY questioncategoryid, idnumber 
HAVING COUNT(*) > 1;
```

### 2. Check for Empty/NULL Values
```sql
-- Find empty or null idnumbers in category
SELECT * FROM mdl_question_bank_entries 
WHERE questioncategoryid = [CATEGORY_ID] 
AND (idnumber = '' OR idnumber IS NULL);
```

### 3. Trace Question Creation Code
```php
// Check if your code handles idnumber properly
$questionbankentry->idnumber = $questiondata->idnumber ?? null;

// PROBLEM: Multiple null values violate constraint
// SOLUTION: Generate unique idnumbers
```

## ✅ Fix Patterns

### Pattern 1: Generate Unique idnumbers
```php
// Generate unique idnumber for created questions
$idnumber = $questiondata->idnumber ?? null;
if ($idnumber === null || (string)$idnumber === '') {
    $idnumber = 'generated_' . $question->id . '_' . time();
    
    // Ensure uniqueness in category
    $counter = 1;
    $originalidnumber = $idnumber;
    while ($DB->record_exists('question_bank_entries', 
            ['idnumber' => $idnumber, 'questioncategoryid' => $question->category])) {
        $idnumber = $originalidnumber . '_' . $counter;
        $counter++;
    }
}
```

### Pattern 2: Pre-check for Duplicates
```php
// Check for existing idnumber before insertion
if ($idnumber !== null) {
    if ($DB->record_exists('question_bank_entries', 
            ['idnumber' => $idnumber, 'questioncategoryid' => $question->category])) {
        // Handle duplicate - generate new or set to null
        $idnumber = $this->generate_unique_idnumber($question->category);
    }
}
```

### Pattern 3: Use Transactions for Safety
```php
$transaction = $DB->start_delegated_transaction();
try {
    // Create question
    $question->id = $DB->insert_record('question', $question);
    
    // Create bank entry with unique idnumber
    $questionbankentry = $this->create_unique_bank_entry($question);
    
    // Create version
    $questionversion = $this->create_question_version($questionbankentry, $question);
    
    $transaction->allow_commit();
} catch (\Exception $e) {
    $transaction->rollback($e);
    throw $e;
}
```

## 🔍 Prevention Checklist

- [ ] Always validate idnumber uniqueness before insertion
- [ ] Generate unique idnumbers for programmatically created questions
- [ ] Handle both NULL and empty string cases
- [ ] Test with multiple question creation in same category
- [ ] Use database transactions for multi-table operations
- [ ] Log constraint violations for debugging

## 🚨 Emergency Fixes

### Quick Fix: Clean Existing Duplicates
```sql
-- Find and update duplicate entries (BE CAREFUL)
UPDATE mdl_question_bank_entries 
SET idnumber = CONCAT('fixed_', id, '_', EXTRACT(EPOCH FROM NOW())::bigint)
WHERE id IN (
    SELECT MIN(id) 
    FROM mdl_question_bank_entries 
    WHERE questioncategoryid = [CATEGORY] AND idnumber = ''
    GROUP BY questioncategoryid, idnumber 
    HAVING COUNT(*) > 1
);
```

### Code Patch: Immediate Constraint Avoidance  
```php
// Emergency patch - add this before any question_bank_entries insertion
$existingcount = $DB->count_records('question_bank_entries', [
    'questioncategoryid' => $question->category,
    'idnumber' => $idnumber ?? ''
]);

if ($existingcount > 0) {
    $idnumber = 'emergency_fix_' . uniqid();
}
```

This debugging guide provides systematic approach to identifying, understanding, and fixing database constraint violations in Moodle plugin development.