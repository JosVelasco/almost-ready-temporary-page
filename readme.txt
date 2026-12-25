=== Almost Ready Temporary Page ===
Contributors: josvelasco
Tags: temporary page, coming soon, maintenance mode, blocks, under construction
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple plugin that displays a customizable temporary page to visitors while you work on your site. Fully editable using native WordPress blocks.

== Description ==

Almost Ready Temporary Page is a simple plugin that shows a friendly temporary page to visitors while you work on your WordPress site. Unlike other plugins, it uses **native WordPress core blocks** — no custom builders or proprietary templates required.

https://www.youtube.com/watch?v=ohvNAfx4KH0

**What it does:**

* Creates a simple temporary page automatically when activated
* Shows this page to all website visitors
* Lets you and other logged-in users access the site normally to keep working
* Uses your theme's styling so it looks consistent with your brand
* Completely customizable using WordPress's native block editor

**Key Features:**

* **Native Blocks** - Uses WordPress core blocks, no proprietary builders
* **Automatic Setup** - No complicated configuration needed
* **Smart Detection** - Visitors see the temporary page, logged-in users see the normal site
* **Fully Customizable** - Change text, colors, layout, add images using blocks
* **Settings Page** - Activate/deactivate and assign any page directly from Settings > Almost Ready
* **Rename Freely** - Rename the page title and slug without breaking anything — the plugin tracks it by ID
* **SEO Friendly** - Tells search engines not to index the temporary page
* **Private Content** - Visitors can't read your posts and pages through the REST API while the temporary page is active
* **Theme Compatible** - Works with any WordPress theme
* **Clean Removal** - When deactivated, everything returns to normal
* **Clean Uninstall** - Optionally delete all plugin data when uninstalling (the page itself is kept)

**Perfect for:**

* Website updates and maintenance
* Launching new websites while still working on them
* Making design changes without visitors seeing work-in-progress
* Temporary downtime periods
* Any time you need privacy while working on your site

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/almost-ready-temporary-page` or install through WordPress admin
2. Activate the plugin through the 'Plugins' screen
3. That's it! The temporary page is now live for visitors
4. To customize the page, go to Pages > All Pages and edit "Almost Ready"
5. To manage settings, go to Settings > Almost Ready

== Frequently Asked Questions ==

= How do I customize the temporary page? =

Go to Pages > All Pages in your WordPress admin and click "Edit" on the page labeled "Temporary Page" ("Almost Ready" unless you renamed it or chose another). It's a regular page edited in the block editor, not a template in the Site Editor. You can change the text, add images, modify colors, and rearrange the layout using the block editor - just like editing any other page.

= Can I preview what visitors see? =

Yes! Either log out of WordPress or open a private/incognito browser window to see exactly what your visitors see.

= Will this affect my website permanently? =

Not at all. When you deactivate the plugin or turn the temporary page off, your website returns to normal immediately. The default "Almost Ready" page is saved as a draft but isn't deleted, so you can turn it back on anytime. If you chose one of your own pages instead, it becomes a regular page again. It is only set back to draft if it was a draft that the plugin published.

= Can I still access my admin area? =

Absolutely. You and anyone else who is logged in can access everything normally - the admin area, your regular pages, everything. Only visitors who aren't logged in see the temporary page.

= What about search engines? =

The plugin tells search engines not to index the temporary page, so it won't hurt your SEO. When you deactivate the plugin or turn the temporary page off, your normal site pages will be crawled again.

= Do I need to know any code? =

Nope! Everything works automatically. If you want to customize the page, you can do it through the familiar WordPress page editor without touching any code.

= Can I rename the temporary page? =

Yes! You can rename the page title and slug to anything you like. The plugin tracks the page by its ID, not its slug, so renaming it won't break anything.

= Can I use an existing page instead of the one the plugin created? =

Yes. Go to Settings > Almost Ready and select any page from the dropdown.

= Will the plugin delete my page if I uninstall it? =

No. The temporary page is always kept. If you want the plugin to also remove its data from the database on uninstall, enable "Delete plugin data when uninstalling" in Settings > Almost Ready before deleting the plugin.

= Does it block the REST API? =

Yes. While the temporary page is active, visitors who aren't logged in get an error from the REST API (/wp-json/), so they can't read your content that way either. The block editor and anything you do while logged in keep working.

If a plugin needs a REST route for visitors, such as a contact form on the temporary page, you can open its route with a filter:

`add_filter( 'artp_rest_allowed_routes', function ( $routes ) {
	$routes[] = '/contact-form-7/v1';
	return $routes;
} );`

= What happens to the old page when I choose a different one? =

If you switch away from the default "Almost Ready" page the plugin created, it is set to draft so it doesn't stay public. A page you chose yourself keeps its status, because it may have real content, both when you switch pages and when you turn the temporary page off. The exception is a draft that the plugin published for you: it goes back to draft. Nothing is deleted.

= Can an AI assistant turn the temporary page on or off? =

Yes, on WordPress 6.9 or later. The plugin registers abilities with the WordPress Abilities API, so an AI assistant connected to your site (for example through the MCP Adapter plugin) can:

* `almost-ready/get-status` – check whether visitors see the temporary page, and which page it is
* `almost-ready/list-pages` – list the pages you can use as the temporary page
* `almost-ready/set-page` – choose which page visitors see
* `almost-ready/activate` – show the temporary page to visitors
* `almost-ready/deactivate` – launch the site

Only administrators (users who can manage options) can use them. Turning the temporary page on or off accepts `dry_run`, which reports what would change without changing anything. The abilities are also available through the REST API at `/wp-json/wp-abilities/v1/`.

= Can another plugin react when the site launches? =

Yes. The plugin fires `artp_activated` when visitors start seeing the temporary page and `artp_deactivated` when the site becomes public, whether that happens from Settings, the admin notice, an AI assistant, or because the temporary page was trashed. For example, to clear a page cache when the site launches:

`add_action( 'artp_deactivated', function () {
	// Purge your cache here.
} );`

= What if the temporary page is trashed or unpublished? =

Visitors then see your site, so the plugin shows a warning in the admin with two options: choose a temporary page again, or keep the site public.

= Does it work on multisite? =

Yes. Each site has its own temporary page and its own setting. Network activating the plugin turns the temporary page on for the main site only, and a notice in the Network Admin says so. Every other site stays public until its admin turns it on under Settings > Almost Ready, which creates the page on that site. Only users of that site, and super admins, get past the temporary page; being logged in to another site in the network isn't enough. Network deactivating the plugin turns it off on every site.

= What makes this different from other maintenance plugins? =

The temporary page is a regular WordPress page made of core blocks. There's no builder or template system to learn: edit it like any other page, and it keeps working as WordPress evolves.

== Screenshots ==

1. The friendly temporary page that visitors see
2. Easy customization through WordPress's native block editor
3. The admin notice while the temporary page is active, with quick links to edit the page, turn it off or open Settings, and the page labeled "Temporary Page" in the Pages list
4. Settings > Almost Ready: turn the temporary page on or off and choose which page visitors see

== Changelog ==

= 1.4.0 =
* New: Multisite support. Each site has its own temporary page and setting. Network activating the plugin turns the temporary page on for the main site only, and a notice in the Network Admin says so. Other sites stay public until their admin turns it on. Network deactivating turns it off on every site.
* Fix: On multisite, being logged in to another site in the network no longer gets past a site's temporary page or REST API block. Only users of that site and super admins do.
* Fix: Uninstalling on a network removes the plugin's data from every site that opted in to deletion.
* Changed: Requires WordPress 6.4 or later. The plugin header now declares the WordPress and PHP minimums, so WordPress won't activate it on older versions.

= 1.3.0 =
* New: AI assistants and other tools can manage the temporary page through the WordPress Abilities API (WordPress 6.9+): check its status, list and choose the page, and turn it on or off, with a dry run option. Only administrators can use them.
* New: The `artp_activated` and `artp_deactivated` actions fire when the temporary page turns on or off, so other plugins can react, for example to clear a page cache at launch.
* New: If the temporary page is trashed or unpublished while the mode is on, an admin warning says the site is public and offers to show a temporary page again or keep the site public.
* Fix: Trashing the page you chose no longer silently switches the plugin to its default page.
* Improved: The page selector in Settings lists up to 500 pages (filter `artp_settings_page_limit`). Sites with more get a field to enter a page ID.
* Improved: Looking up the temporary page no longer writes to the database; installs from before 1.1.0 are migrated once instead.

= 1.2.1 =
* Fix: With a block theme, a temporary page using grid, row or custom-width layouts now looks the same as in the editor. The layout styles those blocks need were missing on the temporary page.

= 1.2.0 =
* New: The REST API is blocked for visitors while the temporary page is active, so posts and pages can't be read through /wp-json/. Use the `artp_rest_allowed_routes` filter to open specific routes.
* New: The redirect and the temporary page send no-cache headers, so browsers and proxies don't keep showing them after you turn the mode off.
* New: The temporary page is labeled "Temporary Page" in the Pages list, like the front page and privacy policy page.
* New: The "Page Options" menu in the admin notice links to Settings.
* Fix: Choosing a different page in Settings now sets the default "Almost Ready" page to draft instead of leaving it published.
* Change: Turning the temporary page off, or switching away from it, no longer unpublishes a page you chose yourself, unless it was a draft the plugin published. The default "Almost Ready" page still goes to draft. On/off is now stored as its own setting; existing sites keep their current state.
* Removed the manual textdomain loading; WordPress.org language packs load automatically.

= 1.1.3 =
* Fix: On WordPress 7.2 and later, random content redirects (/random/, ?random) sent visitors to real post URLs before the temporary page, revealing their addresses. Visitors now go straight to the temporary page.

= 1.1.2 =
* Fix: Plugin textdomain was never loaded, preventing translations from being applied
* Removed incomplete bundled es_ES translation in favour of community translations on translate.wordpress.org

= 1.1.1 =
* Fix: /login and /admin URL shortcuts now correctly redirect to wp-login.php when the temporary page is active
* Props @pmmueller for the report

= 1.1.0 =
* Added Settings page under Settings > Almost Ready
* Activate/deactivate the temporary page from the Settings page
* Assign any existing page as the temporary page via a dropdown
* Pages are now tracked by ID instead of slug — renaming the page title or slug is fully supported
* Plugin row link switches to Settings when the temporary page is inactive
* Added "Delete plugin data when uninstalling" option (the temporary page itself is always kept)
* Existing installs are migrated automatically
* Props @pmmueller for suggesting the ability to rename the temporary page

= 1.0.0 =
* Initial release
* Automatic temporary page creation
* Native block editor customization
* SEO-friendly noindex tags
* Smart user detection

== Upgrade Notice ==

= 1.4.0 =
Adds multisite support and requires WordPress 6.4 or later.

= 1.3.0 =
Lets AI assistants manage the temporary page, adds launch hooks for cache plugins, and warns you if the temporary page is trashed while the mode is on.

= 1.2.1 =
Fixes grid, row and custom-width block layouts on the temporary page with block themes.

= 1.2.0 =
Blocks the REST API for visitors while the temporary page is active, and stops turning the mode off from unpublishing your own pages.

= 1.1.3 =
Recommended before updating to WordPress 7.2: stops /random/ from revealing post URLs to visitors while the temporary page is active.

= 1.1.2 =
Fixes translations not loading. Removes the bundled es_ES translation — community translations are available on translate.wordpress.org.

= 1.1.1 =
Fixes /login and /admin URL shortcuts being intercepted by the temporary page redirect.

= 1.1.0 =
Adds a Settings page with an activate/deactivate toggle, page selector, and optional data deletion on uninstall. Pages are now tracked by ID, so you can freely rename the temporary page. Existing installs are migrated automatically — no action needed.

= 1.0.0 =
Initial release of Almost Ready Temporary Page.
