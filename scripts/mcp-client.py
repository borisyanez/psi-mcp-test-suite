#!/usr/bin/env python3
"""
MCP Client for PSI MCP Server

A Python client for interacting with the PSI MCP Server.
Supports initialization, listing tools, and executing tool calls.
"""

import socket
import json
import sys
import os
import argparse

DEFAULT_HOST = "localhost"
DEFAULT_PORT = 3000
TIMEOUT = 30

class MCPClient:
    def __init__(self, host=DEFAULT_HOST, port=DEFAULT_PORT):
        self.host = host
        self.port = port
        self.request_id = 0

    def send_request(self, method, params=None):
        """Send a JSON-RPC request and return the response."""
        self.request_id += 1
        request = {
            "jsonrpc": "2.0",
            "id": self.request_id,
            "method": method,
            "params": params or {}
        }

        try:
            sock = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
            sock.settimeout(TIMEOUT)
            sock.connect((self.host, self.port))

            # Send request
            request_str = json.dumps(request)
            sock.sendall(request_str.encode('utf-8'))

            # Receive response
            response_data = b""
            while True:
                try:
                    chunk = sock.recv(4096)
                    if not chunk:
                        break
                    response_data += chunk
                    # Try to parse - if successful, we have complete response
                    try:
                        json.loads(response_data.decode('utf-8'))
                        break
                    except json.JSONDecodeError:
                        continue
                except socket.timeout:
                    break

            sock.close()

            if response_data:
                return json.loads(response_data.decode('utf-8'))
            return None

        except ConnectionRefusedError:
            print(f"[ERROR] Connection refused. Is the MCP server running on {self.host}:{self.port}?")
            return None
        except Exception as e:
            print(f"[ERROR] {e}")
            return None

    def initialize(self):
        """Initialize the MCP session."""
        params = {
            "protocolVersion": "2024-11-05",
            "capabilities": {},
            "clientInfo": {
                "name": "psi-mcp-test-client",
                "version": "1.0.0"
            }
        }
        return self.send_request("initialize", params)

    def list_tools(self):
        """List available tools."""
        return self.send_request("tools/list", {})

    def call_tool(self, name, arguments):
        """Call a tool with the given arguments."""
        params = {
            "name": name,
            "arguments": arguments
        }
        return self.send_request("tools/call", params)

    def move_php_class(self, source_file, target_directory, new_namespace):
        """Move a PHP class."""
        return self.call_tool("move_php_class", {
            "source_file": source_file,
            "target_directory": target_directory,
            "new_namespace": new_namespace
        })

    def batch_move_php_classes(self, moves):
        """Batch move PHP classes."""
        return self.call_tool("batch_move_php_classes", {
            "moves": moves
        })


def cmd_init(client, args):
    """Initialize connection and list tools."""
    print("=== Initializing MCP Connection ===")
    print(f"Server: {client.host}:{client.port}")
    print()

    response = client.initialize()
    if not response:
        sys.exit(1)

    if "error" in response:
        print(f"[ERROR] {response['error'].get('message', 'Unknown error')}")
        sys.exit(1)

    print("[SUCCESS] MCP session initialized")
    print()

    print("=== Available Tools ===")
    tools_response = client.list_tools()
    if tools_response and "result" in tools_response:
        tools = tools_response["result"].get("tools", [])
        for tool in tools:
            print(f"  - {tool['name']}")
            if "description" in tool:
                desc = tool["description"][:80]
                print(f"    {desc}...")
    print()


def cmd_move(client, args):
    """Move a single PHP class."""
    source = os.path.abspath(args.source_file)
    target = os.path.abspath(args.target_directory)

    print("=== Moving PHP Class ===")
    print(f"Source:    {source}")
    print(f"Target:    {target}")
    print(f"Namespace: {args.new_namespace}")
    print()

    if not os.path.exists(source):
        print(f"[ERROR] Source file does not exist: {source}")
        sys.exit(1)

    os.makedirs(target, exist_ok=True)

    response = client.move_php_class(source, target, args.new_namespace)

    if not response:
        sys.exit(1)

    print("Response:")
    print(json.dumps(response, indent=2))

    if "error" in response:
        print()
        print(f"[ERROR] Move failed: {response['error'].get('message', 'Unknown error')}")
        sys.exit(1)

    print()
    print("[SUCCESS] Class moved!")


def cmd_batch_move(client, args):
    """Batch move PHP classes."""
    project_dir = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))

    presets = {
        "global-to-entities": [
            {"source_file": f"{project_dir}/src/GlobalCart.php",
             "target_directory": f"{project_dir}/src/Entities",
             "new_namespace": "App\\Entities"},
            {"source_file": f"{project_dir}/src/GlobalHelper.php",
             "target_directory": f"{project_dir}/src/Entities",
             "new_namespace": "App\\Entities"},
            {"source_file": f"{project_dir}/src/GlobalOrder.php",
             "target_directory": f"{project_dir}/src/Entities",
             "new_namespace": "App\\Entities"},
        ],
        "models-to-entities": [
            {"source_file": f"{project_dir}/src/Models/User.php",
             "target_directory": f"{project_dir}/src/Entities",
             "new_namespace": "App\\Entities"},
            {"source_file": f"{project_dir}/src/Models/Product.php",
             "target_directory": f"{project_dir}/src/Entities",
             "new_namespace": "App\\Entities"},
        ]
    }

    if args.preset:
        if args.preset not in presets:
            print(f"[ERROR] Unknown preset: {args.preset}")
            print(f"Available presets: {', '.join(presets.keys())}")
            sys.exit(1)
        moves = presets[args.preset]
        print(f"Using preset: {args.preset}")
    elif args.moves_file:
        with open(args.moves_file) as f:
            data = json.load(f)
            moves = data.get("moves", [])
            # Convert relative paths to absolute
            for move in moves:
                if not move["source_file"].startswith("/"):
                    move["source_file"] = os.path.join(project_dir, move["source_file"])
                if not move["target_directory"].startswith("/"):
                    move["target_directory"] = os.path.join(project_dir, move["target_directory"])
    else:
        print("[ERROR] Either --preset or --file must be specified")
        sys.exit(1)

    print("=== Batch Moving PHP Classes ===")
    print(f"Server: {client.host}:{client.port}")
    print()
    print("Moves:")
    for i, move in enumerate(moves, 1):
        filename = os.path.basename(move["source_file"])
        print(f"  {i}. {filename} -> {move['new_namespace']}")
    print()

    # Create target directories
    for move in moves:
        os.makedirs(move["target_directory"], exist_ok=True)

    response = client.batch_move_php_classes(moves)

    if not response:
        sys.exit(1)

    print("Response:")
    print(json.dumps(response, indent=2))

    if "error" in response:
        print()
        print(f"[ERROR] Batch move failed: {response['error'].get('message', 'Unknown error')}")
        sys.exit(1)

    print()
    print("[SUCCESS] Batch move completed!")


def cmd_list_tools(client, args):
    """List available tools."""
    response = client.list_tools()

    if not response:
        sys.exit(1)

    if "result" in response:
        tools = response["result"].get("tools", [])
        print("=== Available Tools ===")
        for tool in tools:
            print(f"\n{tool['name']}")
            if "description" in tool:
                print(f"  {tool['description']}")
            if "inputSchema" in tool:
                schema = tool["inputSchema"]
                if "properties" in schema:
                    print("  Parameters:")
                    for prop, details in schema["properties"].items():
                        req = "(required)" if prop in schema.get("required", []) else "(optional)"
                        print(f"    - {prop}: {details.get('type', 'any')} {req}")


def main():
    parser = argparse.ArgumentParser(description="MCP Client for PSI MCP Server")
    parser.add_argument("--host", default=os.environ.get("MCP_HOST", DEFAULT_HOST),
                        help=f"MCP server host (default: {DEFAULT_HOST})")
    parser.add_argument("--port", type=int, default=int(os.environ.get("MCP_PORT", DEFAULT_PORT)),
                        help=f"MCP server port (default: {DEFAULT_PORT})")

    subparsers = parser.add_subparsers(dest="command", help="Command to run")

    # init command
    init_parser = subparsers.add_parser("init", help="Initialize MCP connection")

    # list-tools command
    list_parser = subparsers.add_parser("list-tools", help="List available tools")

    # move command
    move_parser = subparsers.add_parser("move", help="Move a single PHP class")
    move_parser.add_argument("source_file", help="Source PHP file")
    move_parser.add_argument("target_directory", help="Target directory")
    move_parser.add_argument("new_namespace", help="New namespace")

    # batch-move command
    batch_parser = subparsers.add_parser("batch-move", help="Batch move PHP classes")
    batch_group = batch_parser.add_mutually_exclusive_group(required=True)
    batch_group.add_argument("--preset", choices=["global-to-entities", "models-to-entities"],
                             help="Use a preset move configuration")
    batch_group.add_argument("--file", dest="moves_file", help="JSON file with moves configuration")

    args = parser.parse_args()

    if not args.command:
        parser.print_help()
        sys.exit(1)

    client = MCPClient(args.host, args.port)

    commands = {
        "init": cmd_init,
        "list-tools": cmd_list_tools,
        "move": cmd_move,
        "batch-move": cmd_batch_move,
    }

    commands[args.command](client, args)


if __name__ == "__main__":
    main()
