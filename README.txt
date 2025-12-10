=== TecDevs Scrubber ===
Contributors: souravchowdhury
Tags: media, cleanup, unused images, elementor, optimization
Requires at least: 6.0
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Safely detect, report, and quarantine unused WordPress media with specialized Elementor scanning.

== Description ==

TecDevs Scrubber is a powerful media cleanup tool designed specifically for WordPress sites using Elementor and other page builders. It helps you identify truly unused media files with advanced deep scanning technology.

= Key Features =

* **Deep Elementor Scanning** - Accurately detects images used in Elementor layouts
* **Safe Quarantine System** - Never permanently deletes files in the free version
* **Comprehensive Detection** - Scans post content, featured images, meta fields, and theme options
* **Smart Exclusions** - Automatically protects site logos, favicons, and theme files
* **Batch Processing** - Handles large media libraries without timeout issues
* **Easy Restoration** - One-click restore from quarantine

= How It Works =

1. **Run Deep Scan** - The plugin analyzes your entire media library
2. **Review Results** - See exactly which files are unused
3. **Quarantine Safely** - Move unused files to a secure quarantine directory
4. **Restore Anytime** - Easily restore files if needed

= What Gets Scanned =

* Post and page content
* Featured images
* Custom post types
* Elementor page builder content
* Post meta fields (ACF, custom fields, etc.)
* Theme modifications and widgets
* All image sizes (thumbnails, medium, large)

= Pro Features =

Upgrade to TecDevs Scrubber Pro for advanced features:

* Permanent deletion with one click
* Filesystem orphan scan (find files with no database entry)
* Deep compatibility for Divi Builder
* Deep compatibility for Beaver Builder
* Priority support

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/tecdevs-scrubber/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Navigate to 'TecDevs Scrubber' in the admin menu
4. Click 'Run Deep Scan' to analyze your media library

== Frequently Asked Questions ==

= Is it safe to use? =

Yes! The free version never permanently deletes files. All files are moved to a quarantine directory where you can restore them anytime.

= Does it work with Elementor? =

Absolutely! TecDevs Scrubber has specialized scanning for Elementor content, ensuring accurate detection of images used in your designs.

= What happens to quarantined files? =

Files are moved to `/wp-content/uploads/tdcp-quarantine/` with their original directory structure preserved. You can restore them with one click.

= Can I permanently delete files? =

Permanent deletion is a Pro feature. The free version focuses on safe quarantine and restoration.

= Will it slow down my site? =

No. The scanning process runs in batches and only when you initiate it. It has no impact on your site's front-end performance.

= Does it support other page builders? =

The free version has deep scanning for Elementor. Pro version adds support for Divi and Beaver Builder.

== Screenshots ==

1. Main dashboard with scan button
2. Scan progress indicator
3. Unused media results table
4. Quarantine management interface
5. Pro features preview

== Changelog ==

= 1.0.0 =
* Initial release
* Deep Elementor scanning
* Safe quarantine system
* Batch processing for large libraries
* Smart exclusions for logos and theme files

== Upgrade Notice ==

= 1.0.0 =
Initial release of TecDevs Scrubber. Start cleaning your media library safely!

== Developer Notes ==

Built by Sourav Chowdhury for TecDevs. This plugin follows WordPress coding standards and best practices.

**Technical Features:**
* Secure AJAX with nonces
* Transient-based result caching
* Recursive JSON parsing for Elementor
* Safe file operations with WordPress filesystem API
* Database queries optimized with $wpdb
* Proper permission checks (manage_options)

**Support:**
For support, feature requests, or bug reports, visit https://tecdevs.com/support