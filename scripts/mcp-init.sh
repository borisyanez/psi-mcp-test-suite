#!/bin/bash

# MCP Server Initialization Script
# Connects to PSI MCP Server and initializes the session

MCP_HOST="${MCP_HOST:-localhost}"
MCP_PORT="${MCP_PORT:-3000}"

echo "=== MCP Server Initialization ==="
echo "Connecting to $MCP_HOST:$MCP_PORT"
echo ""

# Initialize request
INIT_REQUEST=$(cat <<'EOF'
{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2024-11-05","capabilities":{},"clientInfo":{"name":"psi-mcp-test-client","version":"1.0.0"}}}
EOF
)

echo "Sending initialize request..."
RESPONSE=$(echo "$INIT_REQUEST" | nc -w 5 $MCP_HOST $MCP_PORT 2>/dev/null)

if [ -z "$RESPONSE" ]; then
    echo "[ERROR] No response from server. Is the MCP server running?"
    echo "        Make sure PHPStorm is open with the PSI MCP Server plugin enabled."
    exit 1
fi

echo "Response: $RESPONSE"
echo ""

# Check if response contains error
if echo "$RESPONSE" | grep -q '"error"'; then
    echo "[ERROR] Server returned an error"
    exit 1
fi

echo "[SUCCESS] MCP Server initialized successfully!"
echo ""

# List available tools
echo "=== Listing Available Tools ==="

LIST_TOOLS_REQUEST=$(cat <<'EOF'
{"jsonrpc":"2.0","id":2,"method":"tools/list","params":{}}
EOF
)

echo "Sending tools/list request..."
TOOLS_RESPONSE=$(echo "$LIST_TOOLS_REQUEST" | nc -w 5 $MCP_HOST $MCP_PORT 2>/dev/null)

if [ -z "$TOOLS_RESPONSE" ]; then
    echo "[ERROR] No response for tools/list"
    exit 1
fi

echo "Available tools:"
echo "$TOOLS_RESPONSE" | python3 -c "
import sys, json
try:
    data = json.load(sys.stdin)
    if 'result' in data and 'tools' in data['result']:
        for tool in data['result']['tools']:
            print(f\"  - {tool['name']}: {tool.get('description', 'No description')[:60]}...\")
    else:
        print(json.dumps(data, indent=2))
except:
    print(sys.stdin.read())
" 2>/dev/null || echo "$TOOLS_RESPONSE"

echo ""
echo "[SUCCESS] MCP Server is ready!"
