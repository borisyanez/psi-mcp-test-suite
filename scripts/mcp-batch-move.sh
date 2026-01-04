#!/bin/bash

# MCP Batch Move PHP Classes Script
# Moves multiple PHP classes using the PSI MCP Server

set -e

MCP_HOST="${MCP_HOST:-localhost}"
MCP_PORT="${MCP_PORT:-3000}"
PROJECT_DIR="$(cd "$(dirname "$0")/.." && pwd)"

usage() {
    echo "Usage: $0 <moves_json_file>"
    echo "   or: $0 --preset <preset_name>"
    echo ""
    echo "Presets:"
    echo "  global-to-entities  - Move all global classes to App\\Entities"
    echo "  models-to-entities  - Move all models to App\\Entities"
    echo ""
    echo "JSON file format:"
    echo '  {'
    echo '    "moves": ['
    echo '      {"source_file": "src/GlobalCart.php", "target_directory": "src/Entities", "new_namespace": "App\\Entities"},'
    echo '      {"source_file": "src/GlobalHelper.php", "target_directory": "src/Entities", "new_namespace": "App\\Entities"}'
    echo '    ]'
    echo '  }'
    echo ""
    echo "Environment variables:"
    echo "  MCP_HOST - MCP server host (default: localhost)"
    echo "  MCP_PORT - MCP server port (default: 3000)"
    exit 1
}

# Generate preset moves JSON
generate_preset() {
    local preset="$1"

    case "$preset" in
        global-to-entities)
            cat <<EOF
{
  "moves": [
    {"source_file": "$PROJECT_DIR/src/GlobalCart.php", "target_directory": "$PROJECT_DIR/src/Entities", "new_namespace": "App\\\\Entities"},
    {"source_file": "$PROJECT_DIR/src/GlobalHelper.php", "target_directory": "$PROJECT_DIR/src/Entities", "new_namespace": "App\\\\Entities"},
    {"source_file": "$PROJECT_DIR/src/GlobalOrder.php", "target_directory": "$PROJECT_DIR/src/Entities", "new_namespace": "App\\\\Entities"}
  ]
}
EOF
            ;;
        models-to-entities)
            cat <<EOF
{
  "moves": [
    {"source_file": "$PROJECT_DIR/src/Models/User.php", "target_directory": "$PROJECT_DIR/src/Entities", "new_namespace": "App\\\\Entities"},
    {"source_file": "$PROJECT_DIR/src/Models/Product.php", "target_directory": "$PROJECT_DIR/src/Entities", "new_namespace": "App\\\\Entities"}
  ]
}
EOF
            ;;
        *)
            echo "[ERROR] Unknown preset: $preset"
            usage
            ;;
    esac
}

if [ $# -lt 1 ]; then
    usage
fi

# Handle presets
if [ "$1" == "--preset" ]; then
    if [ $# -lt 2 ]; then
        usage
    fi
    MOVES_JSON=$(generate_preset "$2")
    echo "Using preset: $2"
else
    # Read from file
    MOVES_FILE="$1"
    if [ ! -f "$MOVES_FILE" ]; then
        echo "[ERROR] Moves file does not exist: $MOVES_FILE"
        exit 1
    fi
    MOVES_JSON=$(cat "$MOVES_FILE")
fi

echo "=== MCP Batch Move PHP Classes ==="
echo "Server: $MCP_HOST:$MCP_PORT"
echo ""

# Parse moves and convert paths to absolute
MOVES_ARRAY=$(echo "$MOVES_JSON" | python3 -c "
import sys, json, os

project_dir = '$PROJECT_DIR'
data = json.load(sys.stdin)
moves = data.get('moves', [])

result = []
for move in moves:
    source = move['source_file']
    target = move['target_directory']

    # Convert relative paths to absolute
    if not source.startswith('/'):
        source = os.path.join(project_dir, source)
    if not target.startswith('/'):
        target = os.path.join(project_dir, target)

    result.append({
        'source_file': source,
        'target_directory': target,
        'new_namespace': move['new_namespace']
    })

print(json.dumps(result))
")

echo "Moves to perform:"
echo "$MOVES_ARRAY" | python3 -c "
import sys, json
moves = json.load(sys.stdin)
for i, move in enumerate(moves, 1):
    print(f\"  {i}. {move['source_file'].split('/')[-1]} -> {move['new_namespace']}\")
"
echo ""

# Create the request
REQUEST=$(cat <<EOF
{"jsonrpc":"2.0","id":1,"method":"tools/call","params":{"name":"batch_move_php_classes","arguments":{"moves":$MOVES_ARRAY}}}
EOF
)

echo "Sending batch move request to MCP server..."
echo ""

# Send request (longer timeout for batch operations)
RESPONSE=$(echo "$REQUEST" | nc -w 120 $MCP_HOST $MCP_PORT 2>/dev/null)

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

    if 'error' in data:
        print()
        print('[ERROR] Batch move failed:', data['error'].get('message', 'Unknown error'))
        sys.exit(1)

    if 'result' in data:
        print()
        print('[SUCCESS] Batch move completed!')

except Exception as e:
    print('Raw response:', sys.stdin.read())
" 2>/dev/null || echo "$RESPONSE"

echo ""
echo "Verifying syntax after batch move..."
"$PROJECT_DIR/scripts/check-syntax.sh"
