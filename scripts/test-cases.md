# PSI MCP Server Test Cases

This document describes the test cases for validating PHP class moving functionality.

## Test Case 1: Move Global Class to Namespace

**File:** `src/GlobalCart.php`
**Move to:** `src/Entities/GlobalCart.php` with namespace `App\Entities`

**Expected changes in GlobalCart.php:**
- Add `namespace App\Entities;` after `<?php`
- `DateTime` should become `\DateTime`
- `ArrayObject` should become `\ArrayObject`
- `Exception` should become `\Exception`
- `InvalidArgumentException` should become `\InvalidArgumentException`
- `GlobalHelper` should become `\GlobalHelper`

**MCP Command:**
```json
{
  "tool": "move_php_class",
  "arguments": {
    "source_file": "/path/to/src/GlobalCart.php",
    "target_directory": "/path/to/src/Entities",
    "new_namespace": "App\\Entities"
  }
}
```

---

## Test Case 2: Move Global Class with References

**File:** `src/GlobalHelper.php`
**Move to:** `src/Helpers/GlobalHelper.php` with namespace `App\Helpers`

**Expected changes in GlobalHelper.php:**
- Add `namespace App\Helpers;` after `<?php`
- `DateTime` should become `\DateTime`
- `Exception` should become `\Exception`
- `InvalidArgumentException` should become `\InvalidArgumentException`

**Expected changes in GlobalCart.php (if not yet moved):**
- `GlobalHelper` references should become `\GlobalHelper` (already global)

**Expected changes in GlobalCart.php (if already in App\Entities):**
- Should add `use App\Helpers\GlobalHelper;`
- Or use `\App\Helpers\GlobalHelper` for references

---

## Test Case 3: Move Namespaced Class to Different Namespace

**File:** `src/Models/User.php` (namespace `App\Models`)
**Move to:** `src/Entities/User.php` with namespace `App\Entities`

**Expected changes in User.php:**
- `namespace App\Models;` becomes `namespace App\Entities;`
- `use DateTime;` and `use JsonSerializable;` remain unchanged

**Expected changes in files that reference User:**
- `src/Models/Product.php`: Add `use App\Entities\User;`
- `src/Services/UserService.php`: `use App\Models\User;` becomes `use App\Entities\User;`
- `src/Controllers/UserController.php`: `use App\Models\User;` becomes `use App\Entities\User;`

---

## Test Case 4: Move Service Class

**File:** `src/Services/UserService.php` (namespace `App\Services`)
**Move to:** `src/Core/Services/UserService.php` with namespace `App\Core\Services`

**Expected changes in UserService.php:**
- `namespace App\Services;` becomes `namespace App\Core\Services;`
- `use App\Models\User;` remains unchanged (absolute reference)

**Expected changes in UserController.php:**
- `use App\Services\UserService;` becomes `use App\Core\Services\UserService;`

---

## Test Case 5: Batch Move - All Global Classes

**Files:**
- `src/GlobalCart.php`
- `src/GlobalHelper.php`
- `src/GlobalOrder.php`

**Move all to:** `src/Entities/` with namespace `App\Entities`

**MCP Command:**
```json
{
  "tool": "batch_move_php_classes",
  "arguments": {
    "moves": [
      {
        "source_file": "/path/to/src/GlobalCart.php",
        "target_directory": "/path/to/src/Entities",
        "new_namespace": "App\\Entities"
      },
      {
        "source_file": "/path/to/src/GlobalHelper.php",
        "target_directory": "/path/to/src/Entities",
        "new_namespace": "App\\Entities"
      },
      {
        "source_file": "/path/to/src/GlobalOrder.php",
        "target_directory": "/path/to/src/Entities",
        "new_namespace": "App\\Entities"
      }
    ]
  }
}
```

**Expected results:**
- All classes get `namespace App\Entities;`
- PHP built-in classes prefixed with `\`
- Cross-references between moved classes should NOT have `\` prefix (same namespace)

---

## Validation Steps

After each move, run:

```bash
# Check syntax
./scripts/check-syntax.sh

# Run full tests (requires composer install first)
composer install
php tests/run-tests.php
```

## Edge Cases to Verify

1. **Already qualified references** - `\DateTime` should NOT become `\\DateTime`
2. **String literals** - Class names in strings should NOT be modified
3. **Partial class names** - `DateTimeImmutable` should not be affected when prefixing `DateTime`
4. **Comments** - Class names in comments should NOT be modified
5. **Same namespace references** - Classes in the same namespace don't need `use` statements
6. **Multiple occurrences** - All occurrences of a class reference should be updated
7. **Implements/extends** - Interface and parent class references should be updated
8. **Type hints** - Parameter and return type hints should be updated
9. **Property types** - Typed properties should be updated
10. **Static calls** - `ClassName::method()` references should be updated
