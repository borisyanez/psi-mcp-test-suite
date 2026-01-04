# PSI MCP Server Test Suite

A PHP project for integration testing of the PSI MCP Server plugin's PHP class moving functionality.

## Project Structure

```
psi-mcp-test-suite/
├── src/
│   ├── GlobalCart.php          # Global namespace class with DateTime, Exception refs
│   ├── GlobalHelper.php        # Simple global namespace class
│   ├── GlobalOrder.php         # Global class with multiple references + JsonSerializable
│   ├── Models/
│   │   ├── User.php            # Namespaced class (App\Models)
│   │   └── Product.php         # Namespaced class with sibling reference
│   ├── Services/
│   │   └── UserService.php     # Service with cross-namespace references
│   ├── Controllers/
│   │   └── UserController.php  # Controller with multiple dependencies
│   ├── Entities/               # Target directory for moves
│   └── Helpers/                # Target directory for moves
├── tests/
│   └── run-tests.php           # Test runner script
├── scripts/
│   ├── check-syntax.sh         # Quick syntax check
│   └── test-cases.md           # Detailed test case documentation
├── composer.json
└── README.md
```

## Setup

```bash
cd psi-mcp-test-suite
composer install
```

## MCP Client Scripts

Command-line scripts for interacting with the PSI MCP Server.

### Prerequisites

1. PHPStorm must be running with the PSI MCP Server plugin enabled
2. The MCP server should be listening on localhost:3000 (default)

### Initialize Connection

```bash
# Test connection and list available tools
./scripts/mcp init

# Or with custom host/port
./scripts/mcp --host localhost --port 3000 init
```

### List Available Tools

```bash
./scripts/mcp list-tools
```

### Move a Single Class

```bash
# Move GlobalCart.php to App\Entities namespace
./scripts/mcp move src/GlobalCart.php src/Entities "App\\Entities"

# Move User.php from App\Models to App\Entities
./scripts/mcp move src/Models/User.php src/Entities "App\\Entities"
```

### Batch Move Classes

```bash
# Using preset: move all global classes to App\Entities
./scripts/mcp batch-move --preset global-to-entities

# Using preset: move all models to App\Entities
./scripts/mcp batch-move --preset models-to-entities

# Using custom JSON file
./scripts/mcp batch-move --file my-moves.json
```

### JSON File Format for Batch Move

```json
{
  "moves": [
    {
      "source_file": "src/GlobalCart.php",
      "target_directory": "src/Entities",
      "new_namespace": "App\\Entities"
    },
    {
      "source_file": "src/GlobalHelper.php",
      "target_directory": "src/Entities",
      "new_namespace": "App\\Entities"
    }
  ]
}
```

### Environment Variables

- `MCP_HOST` - Server host (default: localhost)
- `MCP_PORT` - Server port (default: 3000)

```bash
MCP_PORT=3001 ./scripts/mcp init
```

## Running Tests

### Quick Syntax Check

```bash
./scripts/check-syntax.sh
```

### Full Test Suite

```bash
php tests/run-tests.php
```

Or using composer:

```bash
composer test
```

## Test Scenarios

### 1. Global to Namespace Move

Move `GlobalCart.php` from global namespace to `App\Entities`:

- All PHP built-in classes (DateTime, Exception, ArrayObject) should be prefixed with `\`
- Custom global classes (GlobalHelper) should be prefixed with `\`
- Interfaces (JsonSerializable) should be prefixed with `\`

### 2. Namespace to Namespace Move

Move `User.php` from `App\Models` to `App\Entities`:

- Namespace declaration should update
- External references should update their `use` statements
- Sibling class references (Product referencing User) should add `use` statement

### 3. Service Layer Move

Move `UserService.php` from `App\Services` to `App\Core\Services`:

- Namespace declaration should update
- Controllers referencing the service should update their `use` statements

### 4. Batch Move

Move all global classes to `App\Entities` at once:

- All classes should be properly namespaced
- Cross-references between moved classes should work (same namespace)
- References to PHP built-ins should all be prefixed

## Edge Cases

The test suite covers these edge cases:

1. **Already qualified references** - `\DateTime` stays as `\DateTime`
2. **String literals** - `'DateTime is a class'` is not modified
3. **Partial class names** - `DateTimeImmutable` not affected by `DateTime` prefix
4. **Multiple occurrences** - All instances updated consistently
5. **Property types** - `private DateTime $date` updated correctly
6. **Return types** - `function foo(): DateTime` updated correctly
7. **Parameter types** - `function foo(DateTime $d)` updated correctly
8. **Implements clause** - `implements JsonSerializable` updated correctly

## Validating MCP Server Changes

1. Open this project in PHPStorm
2. Configure the MCP Server connection
3. Use the `move_php_class` or `batch_move_php_classes` tool
4. Run `./scripts/check-syntax.sh` to verify no syntax errors
5. Run `php tests/run-tests.php` to verify class loading works

## Expected Tool Calls

### Single Class Move

```json
{
  "tool": "move_php_class",
  "arguments": {
    "source_file": "/Users/boris/PhpProjects/psi-mcp-test-suite/src/GlobalCart.php",
    "target_directory": "/Users/boris/PhpProjects/psi-mcp-test-suite/src/Entities",
    "new_namespace": "App\\Entities"
  }
}
```

### Batch Move

```json
{
  "tool": "batch_move_php_classes",
  "arguments": {
    "moves": [
      {
        "source_file": "/Users/boris/PhpProjects/psi-mcp-test-suite/src/GlobalCart.php",
        "target_directory": "/Users/boris/PhpProjects/psi-mcp-test-suite/src/Entities",
        "new_namespace": "App\\Entities"
      },
      {
        "source_file": "/Users/boris/PhpProjects/psi-mcp-test-suite/src/GlobalHelper.php",
        "target_directory": "/Users/boris/PhpProjects/psi-mcp-test-suite/src/Entities",
        "new_namespace": "App\\Entities"
      }
    ]
  }
}
```

## Resetting After Tests

To reset the project after testing moves:

```bash
git checkout -- src/
```

Or use git to see what changed:

```bash
git diff src/
git status
```
