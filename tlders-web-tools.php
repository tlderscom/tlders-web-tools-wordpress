<?php
/**
 * Plugin Name:       TLDers Web Tools
 * Plugin URI:        https://tlders.com/
 * Description:       Web utilities: what is my IP, IP address lookup (RDAP + reverse DNS), HTTP headers with redirect chain and a security header grade. Shortcodes: [tlders_my_ip] [tlders_ip_lookup] [tlders_http_headers]
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Requires Plugins:  tlders-core
 * Author:            TLDers
 * License:           GPL-2.0-or-later
 * Text Domain:       tlders-web-tools
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'tlders_core_loaded',
	static function (): void {
		require_once __DIR__ . '/src/Tools.php';
		require_once __DIR__ . '/src/Module.php';
		( new TLDers\WebTools\Module( __FILE__ ) )->boot();
	}
);

add_action(
	'admin_notices',
	static function (): void {
		if ( ! did_action( 'tlders_core_loaded' ) && current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Web Tools requires the TLDers Core plugin.', 'tlders-web-tools' ) . '</p></div>';
		}
	}
);
