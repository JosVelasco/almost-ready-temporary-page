# Almost Ready Temporary Page

A simple WordPress plugin that displays a customizable temporary page to visitors while allowing logged-in users to work on the site. Fully editable using native WordPress blocks.

## What makes this different?

**Almost Ready Temporary Page** is the only temporary/coming soon plugin that uses **native WordPress core blocks**. No proprietary builders, no custom block libraries — just pure Gutenberg.

## What it does

* Creates a temporary page automatically when activated
* Shows this page to all website visitors
* Lets you and other logged-in users access the site normally to keep working
* Uses your theme's styling so it looks consistent with your brand
* Completely customizable using WordPress's native block editor

## Key Features

* **Native Blocks** - Uses WordPress core blocks, no proprietary builders
* **Automatic Setup** - No complicated configuration needed
* **Smart Detection** - Visitors see the temporary page, you see the normal site
* **Fully Customizable** - Change text, colors, layout, add images using blocks
* **Settings Page** - Activate/deactivate and assign any page directly from Settings > Almost Ready
* **Rename Freely** - Rename the page title and slug without breaking anything — the plugin tracks it by ID
* **SEO Friendly** - Tells search engines not to index the temporary page
* **Private Content** - Blocks the REST API for visitors while active (open routes with the `artp_rest_allowed_routes` filter)
* **Theme Compatible** - Works with any WordPress theme
* **Clean Removal** - When deactivated, everything returns to normal
* **Clean Uninstall** - Optionally delete all plugin data when uninstalling (the page itself is kept)

## Installation

1. Download the plugin
2. Upload to `/wp-content/plugins/almost-ready-temporary-page` or install through WordPress admin
3. Activate the plugin through the 'Plugins' screen
4. That's it! The temporary page is now live for visitors
5. To manage settings, go to Settings > Almost Ready

## Customization

To customize the page, go to Pages > All Pages and edit the page labeled "Temporary Page" ("Almost Ready" by default) using the WordPress block editor. It's a regular page, not a template in the Site Editor.

You can also rename the page to anything you like — the plugin tracks it by ID, not by slug.

## Settings

Go to **Settings > Almost Ready** to:

* Activate or deactivate the temporary page
* Assign any existing page as the temporary page
* Optionally delete plugin data on uninstall

## AI assistants (Abilities API)

On WordPress 6.9 or later the plugin registers these abilities, so an AI assistant connected to the site (for example through the [MCP Adapter](https://wordpress.org/plugins/mcp-adapter/)) or a REST client can manage the temporary page:

| Ability | What it does |
|---|---|
| `almost-ready/get-status` | Whether visitors see the temporary page, and which page it is |
| `almost-ready/list-pages` | Published and draft pages that can be used, with an optional `search` |
| `almost-ready/set-page` | Choose the page visitors see (`page_id`) |
| `almost-ready/activate` | Show the temporary page to visitors (`dry_run` optional) |
| `almost-ready/deactivate` | Launch the site (`dry_run` optional) |

All of them require the `manage_options` capability. REST: `/wp-json/wp-abilities/v1/abilities/<name>/run`.

## Hooks

- `artp_activated( int $page_id )` fires when visitors start seeing the temporary page.
- `artp_deactivated( int $page_id )` fires when the site becomes public, including when the temporary page is trashed or unpublished while the mode is on. Use it to purge a page cache at launch.
- `artp_settings_page_limit` (filter, default 500) sets how many pages the Settings selector lists; past it, a field takes a page ID.
- `artp_rest_allowed_routes` (filter) opens REST routes for visitors while the temporary page is active.

## License

GPL v2 or later
