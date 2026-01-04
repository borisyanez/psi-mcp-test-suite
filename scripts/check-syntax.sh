#!/bin/bash

# Check syntax of all PHP files in the project
# Run this after performing MCP class moves to verify the changes are valid

PROJECT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
SRC_DIR="$PROJECT_DIR/src"

echo "=== PHP Syntax Check ==="
echo "Checking files in: $SRC_DIR"
echo ""

FAILED=0
PASSED=0

# Find all PHP files and check syntax
while IFS= read -r -d '' file; do
    relative_path="${file#$PROJECT_DIR/}"

    if php -l "$file" > /dev/null 2>&1; then
        echo "[PASS] $relative_path"
        ((PASSED++))
    else
        echo "[FAIL] $relative_path"
        php -l "$file" 2>&1 | sed 's/^/       /'
        ((FAILED++))
    fi
done < <(find "$SRC_DIR" -name "*.php" -print0)

echo ""
echo "=== Results ==="
echo "Passed: $PASSED"
echo "Failed: $FAILED"

if [ $FAILED -gt 0 ]; then
    exit 1
fi

echo ""
echo "All syntax checks passed!"
exit 0
