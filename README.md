# Simple MCP - WebMCP for WordPress

Simple MCP - WebMCP for WordPress makes a WordPress site agent-ready by exposing site capabilities as WebMCP tools via `navigator.modelContext.registerTool()`.

## Features

- Frontend bridge script that registers tools for content discovery and retrieval.
- Optional MCP-B polyfill loading from unpkg.
- Admin settings page under **Settings > Simple MCP - WebMCP for WordPress**.
- Public REST config endpoint at `/wp-json/simple-mcp-webmcp-for-wordpress/v1/config`.
- WooCommerce tool support (when WooCommerce is installed and enabled in settings).

## Installation

1. Copy this plugin folder to `wp-content/plugins/simple-mcp-webmcp-for-wordpress`.
2. Activate **Simple MCP - WebMCP for WordPress** from the Plugins screen.
3. Configure settings at **Settings > Simple MCP - WebMCP for WordPress**.

## Development

```bash
composer install
bin/install-wp-tests.sh wordpress_test root '' localhost latest
composer test
```

## Architecture

- `simple-mcp-webmcp-for-wordpress.php`: bootstrap and hook wiring
- `admin/`: settings page and sanitization
- `public/`: polyfill + bridge script enqueue
- `rest-api/`: config endpoint used by bridge JS
- `assets/js/rextea-smwfw-bridge.js`: WebMCP tool registration

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

GPLv2 or later. See [LICENSE](LICENSE).

## WebMCP Reference

- W3C proposal: https://github.com/webmachinelearning/webmcp
- Draft spec: https://webmachinelearning.github.io/webmcp/
