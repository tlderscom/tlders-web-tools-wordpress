<?php
/**
 * Plugin Name:       TLDers Web Tools
 * Plugin URI:        https://tlders.com/
 * Description:       Web utilities: what is my IP, IP address lookup (RDAP + reverse DNS), HTTP headers with redirect chain and a security header grade. Shortcodes: [tlders_my_ip] [tlders_ip_lookup] [tlders_http_headers], plus [tlders_ip_blocklist] [tlders_tech_detect] [tlders_user_agent] with TLDers Pro
 * Version:           0.2.1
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
		if ( version_compare( TLDERS_CORE_VERSION, '0.3.0', '<' ) ) {
			add_action( 'admin_notices', static fn() => print '<div class="notice notice-error"><p>' . esc_html__( 'TLDers Web Tools needs TLDers Core 0.3.0 or newer. Please update TLDers Core.', 'tlders-web-tools' ) . '</p></div>' );
			return;
		}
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
