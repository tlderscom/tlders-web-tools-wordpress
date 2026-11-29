<?php
namespace TLDers\WebTools;

use TLDers\Core\Module as Base;
use TLDers\Core\Plugin;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	public function slug(): string {
		return 'webtools';
	}

	public function name(): string {
		return 'TLDers Web Tools';
	}

	public function version(): string {
		return '0.1.0';
	}

	public function description(): string {
		return __( 'What is my IP, IP lookup, HTTP headers, redirects and security header grade.', 'tlders-web-tools' );
	}

	public function shortcodes(): array {
		return array( 'tlders_my_ip', 'tlders_ip_lookup', 'tlders_http_headers' );
	}

	protected function menu_title(): string {
		return __( 'Web Tools', 'tlders-web-tools' );
	}

	public function settings_fields(): array {
		return array(
			'rate_limit' => array( 'type' => 'number', 'label' => __( 'Lookups per visitor per minute', 'tlders-web-tools' ), 'default' => 15, 'min' => 1 ),
		);
	}

	public function init(): void {
		add_shortcode( 'tlders_my_ip', array( $this, 'shortcode_my_ip' ) );
		add_shortcode( 'tlders_ip_lookup', array( $this, 'shortcode_ip' ) );
		add_shortcode( 'tlders_http_headers', array( $this, 'shortcode_headers' ) );
	}

	public function register_routes(): void {
		// Never cached: every visitor must see their own address.
		register_rest_route(
			Plugin::REST_NAMESPACE,
			'/myip',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => static function () {
					$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
					$ip  = (string) apply_filters( 'tlders_client_ip', $ip );
					$res = rest_ensure_response( array( 'ip' => $ip, 'version' => str_contains( $ip, ':' ) ? 6 : 4, 'kind' => Tools::ip_kind( $ip ) ) );
					$res->header( 'Cache-Control', 'no-store, private' );
					return $res;
				},
			)
		);
		$this->public_route( '/ip', fn( WP_REST_Request $r ) => Tools::ip_lookup( (string) $r['ip'] ), array( 'ip' => array( 'required' => true, 'type' => 'string' ) ) );
		$this->public_route( '/headers', fn( WP_REST_Request $r ) => Tools::inspect( (string) $r['url'] ), array( 'url' => array( 'required' => true, 'type' => 'string' ) ) );
	}

	public function shortcode_my_ip(): string {
		$this->enqueue_assets();
		return '<div class="tlders-tool tlders-wt-myip" aria-live="polite"><p class="tlders-wt-myip__label">' . esc_html__( 'Your public IP address', 'tlders-web-tools' ) . '</p><p class="tlders-wt-myip__ip">…</p><p class="tlders-wt-myip__meta"></p></div>';
	}

	public function shortcode_ip(): string {
		$this->enqueue_assets();
		$field = '<label class="screen-reader-text" for="tlders-wt-ip">' . esc_html__( 'IP address or domain', 'tlders-web-tools' ) . '</label><input type="text" id="tlders-wt-ip" name="ip" placeholder="8.8.8.8 or example.com" required spellcheck="false">';
		return $this->tool_markup( 'tlders-wt-ip', $field, __( 'Look up', 'tlders-web-tools' ) );
	}

	public function shortcode_headers(): string {
		$this->enqueue_assets();
		$field = '<label class="screen-reader-text" for="tlders-wt-url">' . esc_html__( 'URL', 'tlders-web-tools' ) . '</label><input type="text" id="tlders-wt-url" name="url" placeholder="https://example.com" required spellcheck="false" inputmode="url">';
		return $this->tool_markup( 'tlders-wt-headers', $field, __( 'Check headers', 'tlders-web-tools' ) );
	}
}
