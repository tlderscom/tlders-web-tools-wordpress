<?php
namespace TLDers\WebTools;

use TLDers\Core\Domain;
use TLDers\Core\Http;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * IP lookup (RDAP), redirect-chain + header inspection, and security header grading.
 */
final class Tools {

	/** Private/reserved ranges never get a network lookup. */
	public static function ip_kind( string $ip ): string {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			return 'invalid';
		}
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE ) ) {
			return 'private';
		}
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_RES_RANGE ) ) {
			return 'reserved';
		}
		return 'public';
	}

	/** @return array|WP_Error */
	public static function ip_lookup( string $input ) {
		$input = trim( $input );
		$host  = '';
		if ( ! filter_var( $input, FILTER_VALIDATE_IP ) ) {
			$d = Domain::normalize( $input );
			if ( is_wp_error( $d ) ) {
				return new WP_Error( 'tlders_wt_ip', __( 'Enter an IP address (IPv4 or IPv6) or a domain name.', 'tlders-web-tools' ), array( 'status' => 400 ) );
			}
			$ips = (array) gethostbynamel( $d );
			if ( ! $ips ) {
				return new WP_Error( 'tlders_wt_dns', __( 'This domain does not resolve to an IP address.', 'tlders-web-tools' ), array( 'status' => 422 ) );
			}
			$host  = $d;
			$input = $ips[0];
		}
		$out = array( 'ip' => $input, 'host' => $host, 'version' => str_contains( $input, ':' ) ? 6 : 4, 'kind' => self::ip_kind( $input ) );
		if ( 'public' !== $out['kind'] ) {
			$out['note'] = 'private' === $out['kind']
				? __( 'This is a private network address (like a home router or office network). It is not reachable from the internet and has no public owner.', 'tlders-web-tools' )
				: __( 'This is a reserved address (loopback, link-local or documentation range) with no public owner.', 'tlders-web-tools' );
			return $out;
		}
		$rdns         = @gethostbyaddr( $input ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$out['rdns']  = $rdns && $rdns !== $input ? $rdns : '';
		$data         = Http::get_json( 'https://rdap.org/ip/' . rawurlencode( $input ), DAY_IN_SECONDS, array( 'Accept' => 'application/rdap+json' ) );
		if ( is_wp_error( $data ) ) {
			$out['rdap_error'] = __( 'Network registry information is not available right now.', 'tlders-web-tools' );
			return $out;
		}
		return $out + self::parse_ip_rdap( $data );
	}

	public static function parse_ip_rdap( array $d ): array {
		$org   = '';
		$abuse = '';
		$walk  = static function ( array $entities ) use ( &$walk, &$org, &$abuse ): void {
			foreach ( $entities as $e ) {
				$roles = (array) ( $e['roles'] ?? array() );
				$fn    = '';
				$email = '';
				foreach ( (array) ( $e['vcardArray'][1] ?? array() ) as $item ) {
					if ( 'fn' === ( $item[0] ?? '' ) && is_string( $item[3] ?? null ) ) {
						$fn = $item[3];
					}
					if ( 'email' === ( $item[0] ?? '' ) && is_string( $item[3] ?? null ) ) {
						$email = $item[3];
					}
				}
				if ( ! $org && array_intersect( $roles, array( 'registrant', 'administrative' ) ) && $fn ) {
					$org = $fn;
				}
				if ( ! $abuse && in_array( 'abuse', $roles, true ) && $email ) {
					$abuse = $email;
				}
				if ( ! empty( $e['entities'] ) ) {
					$walk( (array) $e['entities'] );
				}
			}
		};
		$walk( (array) ( $d['entities'] ?? array() ) );

		$cidrs = array();
		foreach ( (array) ( $d['cidr0_cidrs'] ?? array() ) as $c ) {
			$prefix = $c['v4prefix'] ?? ( $c['v6prefix'] ?? '' );
			if ( $prefix && isset( $c['length'] ) ) {
				$cidrs[] = $prefix . '/' . (int) $c['length'];
			}
		}
		$registered = '';
		foreach ( (array) ( $d['events'] ?? array() ) as $ev ) {
			if ( 'registration' === ( $ev['eventAction'] ?? '' ) ) {
				$registered = substr( (string) $ev['eventDate'], 0, 10 );
			}
		}
		return array(
			'network'    => sanitize_text_field( (string) ( $d['name'] ?? '' ) ),
			'handle'     => sanitize_text_field( (string) ( $d['handle'] ?? '' ) ),
			'range'      => isset( $d['startAddress'], $d['endAddress'] ) ? $d['startAddress'] . ' – ' . $d['endAddress'] : '',
			'cidr'       => implode( ', ', $cidrs ),
			'country'    => strtoupper( sanitize_text_field( (string) ( $d['country'] ?? '' ) ) ),
			'org'        => sanitize_text_field( $org ),
			'abuse'      => sanitize_email( $abuse ),
			'registered' => $registered,
		);
	}

	/**
	 * Follow redirects hop by hop (max 10) and return the chain plus final headers.
	 *
	 * @return array|WP_Error
	 */
	public static function inspect( string $url ) {
		$url = trim( $url );
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'https://' . $url;
		}
		if ( ! wp_http_validate_url( $url ) ) {
			return new WP_Error( 'tlders_wt_url', __( 'Enter a public http(s) URL.', 'tlders-web-tools' ), array( 'status' => 400 ) );
		}
		$chain = array();
		$seen  = array();
		for ( $i = 0; $i < 10; $i++ ) {
			if ( isset( $seen[ $url ] ) ) {
				return array( 'chain' => $chain, 'loop' => true ) + self::final_parts( array() );
			}
			$seen[ $url ] = true;
			$t0  = microtime( true );
			$res = wp_safe_remote_head( $url, array( 'redirection' => 0, 'timeout' => 10, 'user-agent' => 'Mozilla/5.0 (compatible; TLDers Web Tools; +' . home_url( '/' ) . ')' ) );
			if ( ! is_wp_error( $res ) && in_array( (int) wp_remote_retrieve_response_code( $res ), array( 405, 501 ), true ) ) {
				$res = wp_safe_remote_get( $url, array( 'redirection' => 0, 'timeout' => 10, 'limit_response_size' => 65536 ) ); // Servers that refuse HEAD.
			}
			$ms = (int) round( ( microtime( true ) - $t0 ) * 1000 );
			if ( is_wp_error( $res ) ) {
				if ( ! $chain ) {
					return new WP_Error( 'tlders_wt_fetch', __( 'Could not connect to that URL (it may be down, private or blocked).', 'tlders-web-tools' ), array( 'status' => 502 ) );
				}
				$chain[] = array( 'url' => $url, 'status' => 0, 'ms' => $ms, 'error' => __( 'Could not connect', 'tlders-web-tools' ) );
				break;
			}
			$code    = (int) wp_remote_retrieve_response_code( $res );
			$headers = wp_remote_retrieve_headers( $res );
			$headers = is_object( $headers ) && method_exists( $headers, 'getAll' ) ? $headers->getAll() : (array) $headers;
			$loc     = (string) ( is_array( $headers['location'] ?? '' ) ? end( $headers['location'] ) : ( $headers['location'] ?? '' ) );
			$chain[] = array( 'url' => $url, 'status' => $code, 'ms' => $ms );
			if ( $code >= 300 && $code < 400 && '' !== $loc ) {
				$url = \WP_Http::make_absolute_url( $loc, $url );
				continue;
			}
			return array( 'chain' => $chain, 'loop' => false ) + self::final_parts( $headers );
		}
		return array( 'chain' => $chain, 'loop' => false, 'too_many' => true ) + self::final_parts( array() );
	}

	private static function final_parts( array $headers ): array {
		$flat = array();
		foreach ( $headers as $k => $v ) {
			$flat[ strtolower( (string) $k ) ] = is_array( $v ) ? implode( ', ', $v ) : (string) $v;
		}
		ksort( $flat );
		return array( 'headers' => $flat, 'security' => self::grade( $flat ) );
	}

	/** Security header grade A–F with per-header results. */
	public static function grade( array $h ): array {
		$csp    = $h['content-security-policy'] ?? '';
		$checks = array(
			'strict-transport-security' => array( '' !== ( $h['strict-transport-security'] ?? '' ), __( 'Forces HTTPS on future visits (HSTS).', 'tlders-web-tools' ) ),
			'content-security-policy'   => array( '' !== $csp, __( 'Limits which scripts and resources can load (helps against XSS).', 'tlders-web-tools' ) ),
			'x-frame-options'           => array( '' !== ( $h['x-frame-options'] ?? '' ) || str_contains( $csp, 'frame-ancestors' ), __( 'Stops other sites from framing this page (clickjacking).', 'tlders-web-tools' ) ),
			'x-content-type-options'    => array( 'nosniff' === strtolower( trim( $h['x-content-type-options'] ?? '' ) ), __( 'Stops browsers guessing file types.', 'tlders-web-tools' ) ),
			'referrer-policy'           => array( '' !== ( $h['referrer-policy'] ?? '' ), __( 'Controls what the page leaks in the Referer header.', 'tlders-web-tools' ) ),
			'permissions-policy'        => array( '' !== ( $h['permissions-policy'] ?? '' ), __( 'Restricts camera, microphone, location and other browser features.', 'tlders-web-tools' ) ),
		);
		$score = count( array_filter( $checks, static fn( $c ) => $c[0] ) );
		$grade = array( 6 => 'A', 5 => 'A', 4 => 'B', 3 => 'C', 2 => 'D', 1 => 'E', 0 => 'F' )[ $score ];
		$leaks = array_values( array_filter( array( 'server', 'x-powered-by', 'x-aspnet-version' ), static fn( $k ) => '' !== ( $h[ $k ] ?? '' ) && preg_match( '/\d/', $h[ $k ] ) ) );
		return array(
			'grade'  => $grade,
			'score'  => $score,
			'checks' => array_map( static fn( $c ) => array( 'ok' => $c[0], 'why' => $c[1] ), $checks ),
			'leaks'  => $leaks,
		);
	}
}
