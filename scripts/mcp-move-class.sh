#!/bin/bash

# MCP Move PHP Class Script
# Moves a PHP class using the PSI MCP Server

set -e

MCP_HOST="${MCP_HOST:-localhost}"
MCP_PORT="${MCP_PORT:-3000}"
PROJECT_DIR="$(cd "$(dirname "$0")/.." && pwd)"

usage() {
    echo "Usage: $0 <source_file> <target_directory> <new_namespace>"
    echo ""
    echo "Arguments:"
    echo "  source_file      - Path to the PHP file to move (relative to project or absolute)"
    echo "  target_directory - Target directory (relative to project or absolute)"
    echo "  new_namespace    - New namespace for the class"
    echo ""
    echo "Examples:"
    echo "  $0 src/GlobalCart.php src/Entities App\\\\Entities"
    echo "  $0 src/Models/User.php src/Entities App\\\\Entities"
    echo ""
    echo "Environment variables:"
    echo "  MCP_HOST - MCP server host (default: localhost)"
    echo "  MCP_PORT - MCP server port (default: 3000)"
    exit 1
}

if [ $# -lt 3 ]; then
    usage
fi

SOURCE_FILE="$1"
TARGET_DIR="$2"
NEW_NAMESPACE="$3"

# Convert relative paths to absolute
if [[ ! "$SOURCE_FILE" = /* ]]; then
    SOURCE_FILE="$PROJECT_DIR/$SOURCE_FILE"
fi

if [[ ! "$TARGET_DIR" = /* ]]; then
    TARGET_DIR="$PROJECT_DIR/$TARGET_DIR"
fi

# Verify source file exists
if [ ! -f "$SOURCE_FILE" ]; then
    echo "[ERROR] Source file does not exist: $SOURCE_FILE"
    exit 1
fi

# Create target directory if it doesn't exist
mkdir -p "$TARGET_DIR"

echo "=== MCP Move PHP Class ==="
echo "Source:      $SOURCE_FILE"
echo "Target:      $TARGET_DIR"
echo "Namespace:   $NEW_NAMESPACE"
echo "Server:      $MCP_HOST:$MCP_PORT"
echo ""

# Escape backslashes for JSON
NEW_NAMESPACE_ESCAPED=$(echo "$NEW_NAMESPACE" | sed 's/\\/\\\\/g')

# Create the request
REQUEST=$(cat <<EOF
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"move_php_class","arguments":{"source_file":"$SOURCE_FILE","target_directory":"$TARGET_DIR","new_namespace":"$NEW_NAMESPACE_ESCAPED"}}}
EOF
)

echo "Sending request to MCP server..."
echo ""

# Send request
RESPONSE=$(echo "$REQUEST" | nc -w 30 $MCP_HOST $MCP_PORT 2>/dev/null)

if [ -z "$RESPONSE" ]; then
    echo "[ERROR] No response from server. Is the MCP server running?"
    exit 1
fi

# Pretty print response
echo "Response:"
echo "$RESPONSE" | python3 -c "
import sys, json
try:
    data = json.load(sys.stdin)
    print(json.dumps(data, indent=2))

    # Check for success
    if 'result' in data:
        result = data['result']
        if isinstance(result, dict) and result.get('content'):
            for item in result['content']:
                if item.get('type') == 'text':
                    text = item.get('text', '')
                    if 'success' in text.lower():
                        print()
                        print('[SUCCESS] Class moved successfully!')
                        sys.exit(0)
        elif isinstance(result, list):
            for item in result:
                if item.get('type') == 'text':
                    text = item.get('text', '')
                    inner = json.loads(text) if text.startswith('{') else {}
                    if inner.get('success'):
                        print()
                        print('[SUCCESS] Class moved successfully!')
                        sys.exit(0)

    if 'error' in data:
        print()
        print('[ERROR] Move failed:', data['error'].get('message', 'Unknown error'))
        sys.exit(1)

except Exception as e:
    print('Raw response:', sys.stdin.read())
    print('Parse error:', e)
" 2>/dev/null || echo "$RESPONSE"

echo ""
echo "Verifying syntax after move..."
"$PROJECT_DIR/scripts/check-syntax.sh"
