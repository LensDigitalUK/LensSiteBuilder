=== Lens Site Builder ===
Contributors: lensdigitaluk
Tags: site-builder, csv, pages, website-setup
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 0.1.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tools to help build and populate WordPress websites.

== Description ==

Lens Site Builder is a collection of practical tools for setting up WordPress websites.

The first feature, Populate, imports page URLs and titles from a CSV file and creates any missing pages as drafts.

== Installation ==

1. Upload the lens-site-builder folder to the /wp-content/plugins/ directory, or upload the ZIP through the WordPress Plugins screen.
2. Activate the plugin.
3. Open Site Builder in the WordPress admin menu.

== Populate pages ==

Prepare a CSV file with two columns, named URL and Title.

Example:

URL,Title
/about-us/,About Us
/services/,Services
/services/web-design/,Web Design

Use relative paths, not full website URLs.

Pages are created as drafts. Existing pages are not overwritten. Nested paths create parent pages where required. Parent page titles are generated from their URL slugs.

== Changelog ==

= 0.1.7 =
* Set newly created Home and CSV pages up for Elementor with the Elementor Full Width layout.

= 0.1.6 =
* Fix a PHP syntax error that prevented plugin activation.

= 0.1.5 =
* Add required website name field and display build results as a bulleted list.

= 0.1.4 =
* Preserve existing Hello Elementor child themes and customise new child theme details for the website.

= 0.1.0 =
* Initial development release with CSV page population.
