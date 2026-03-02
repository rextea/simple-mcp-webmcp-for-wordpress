=== Simple MCP - WebMCP for WordPress ===
Contributors: rextea
Tags: webmcp, ai, agents, mcp, woocommerce
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Make your WordPress site agent-ready by exposing site capabilities as WebMCP tools.

== Description ==

Simple MCP - WebMCP for WordPress loads a frontend bridge that registers tools through `navigator.modelContext.registerTool()`.
The bridge consumes a public plugin REST config endpoint and exposes content/navigation tools, plus WooCommerce tools when enabled.

== Installation ==

1. Upload the `simple-mcp-webmcp-for-wordpress` folder to `/wp-content/plugins/`.
2. Activate the plugin through the "Plugins" menu in WordPress.
3. Configure options in **Settings > Simple MCP - WebMCP for WordPress**.

== FAQ ==

= Does this require WooCommerce? =

No. WooCommerce tools are optional and only available when WooCommerce is active.

= Does this expose private content? =

No. The tools target published/public content and never expose admin-only secrets.

== Screenshots ==

1. Settings page with tool toggles.
2. Example `/wp-json/simple-mcp-webmcp-for-wordpress/v1/config` response.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
