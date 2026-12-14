<?php
namespace TLDers\WebTools;

use TLDers\Core\Features;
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
		return '0.2.2';
	}

	public function description(): string {
		return __( 'What is my IP, IP lookup, HTTP headers, redirects and security header grade.', 'tlders-web-tools' );
	}

	public function shortcodes(): array {
		return array( 'tlders_my_ip', 'tlders_ip_lookup', 'tlders_http_headers', 'tlders_ip_blocklist', 'tlders_tech_detect', 'tlders_user_agent' );
	}

	protected function menu_title(): string {
		return __( 'Web Tools', 'tlders-web-tools' );
	}

	public function free_features(): array {
		return array(
			__( 'What is my IP, with browser and time zone', 'tlders-web-tools' ),
			__( 'IP address lookup (registry data and reverse DNS)', 'tlders-web-tools' ),
			__( 'HTTP headers with the full redirect chain and a security header grade', 'tlders-web-tools' ),
		);
	}

	public function pro_features(): array {
		return array(
			'webtools.bulk' => array( 'label' => __( 'Bulk header and redirect checks', 'tlders-web-tools' ), 'description' => __( 'Check up to 100 URLs at once, with CSV export.', 'tlders-web-tools' ) ),
			'webtools.monitor' => array( 'label' => __( 'Redirect and header monitoring', 'tlders-web-tools' ), 'description' => __( 'A daily check of chosen URLs, with an email or webhook alert when the redirect target, status or security grade changes.', 'tlders-web-tools' ) ),
			'webtools.extra' => array( 'label' => __( 'Extra tools', 'tlders-web-tools' ), 'description' => __( 'IP blocklist check, website technology detector and user agent parser: [tlders_ip_blocklist] [tlders_tech_detect] [tlders_user_agent].', 'tlders-web-tools' ) ),
		);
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
		// Extra tools: TLDers Pro features. Without Pro these shortcodes output nothing.
		foreach ( array( 'tlders_ip_blocklist', 'tlders_tech_detect', 'tlders_user_agent' ) as $tag ) {
			add_shortcode( $tag, static fn( $atts ) => self::kses( (string) apply_filters( $tag . '_html', '', (array) $atts ) ) );
		}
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
		return self::kses( '<div class="tlders-tool tlders-wt-myip" aria-live="polite"><p class="tlders-wt-myip__label">' . esc_html__( 'Your public IP address', 'tlders-web-tools' ) . '</p><p class="tlders-wt-myip__ip">…</p><p class="tlders-wt-myip__meta"></p></div>' );
	}

	public function shortcode_ip(): string {
		$this->enqueue_assets();
		$field = '<label class="screen-reader-text" for="tlders-wt-ip">' . esc_html__( 'IP address or domain', 'tlders-web-tools' ) . '</label><input type="text" id="tlders-wt-ip" name="ip" placeholder="8.8.8.8 or example.com" required spellcheck="false">';
		return self::kses( $this->tool_markup( 'tlders-wt-ip', $field, __( 'Look up', 'tlders-web-tools' ) ) );
	}

	public function shortcode_headers(): string {
		$this->enqueue_assets();
		$field = '<label class="screen-reader-text" for="tlders-wt-url">' . esc_html__( 'URL', 'tlders-web-tools' ) . '</label><input type="text" id="tlders-wt-url" name="url" placeholder="https://example.com" required spellcheck="false" inputmode="url">';
		return self::kses( $this->tool_markup( 'tlders-wt-headers', $field, __( 'Check headers', 'tlders-web-tools' ) ) );
	}

	protected function render_settings_extra(): void {
		/** TLDers Pro adds its tools for this plugin here. */
		do_action( 'tlders_webtools_settings_extra', $this );
		foreach ( array_keys( $this->pro_features() ) as $id ) {
			if ( ! Features::can_use( $id ) ) {
				echo wp_kses( Features::locked( $id ), \TLDers\Core\Module::allowed_html() );
			}
		}
	}
}
