<?php
/**
 * Plugin Name: Lens Site Builder
 * Description: Build and populate WordPress websites with practical site setup tools.
 * Version: 0.1.0
 * Author: Lens Digital
 * Author URI: https://wearelens.co.uk/
 * License: GPL-2.0-or-later
 * Text Domain: lens-site-builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LENS_SITE_BUILDER_VERSION', '0.1.0' );
define( 'LENS_SITE_BUILDER_PATH', plugin_dir_path( __FILE__ ) );

require_once LENS_SITE_BUILDER_PATH . 'includes/class-csv-import.php';
require_once LENS_SITE_BUILDER_PATH . 'includes/class-admin.php';

add_action(
	'plugins_loaded',
	static function () {
		$importer = new Lens_Site_Builder_CSV_Import();
		$admin    = new Lens_Site_Builder_Admin( $importer );
		$admin->init();
	}
);
