<?php
/**
 * Settings storage and sanitization.
 *
 * @package ExpertsGrowSpeedBoost
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the plugin options.
 */
class EGSB_Settings {

	const OPTION     = 'egsb_settings';
	const PSI_OPTION = 'egsb_psi_settings';
	const HISTORY    = 'egsb_psi_history';

	/**
	 * Default values. Every optimization is off until the user turns it on.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'disable_emojis'         => 0,
			'disable_embeds'         => 0,
			'disable_xmlrpc'         => 0,
			'clean_head'             => 0,
			'remove_feed_links'      => 0,
			'remove_rest_links'      => 0,
			'disable_jquery_migrate' => 0,
			'disable_dashicons'      => 0,
			'disable_block_css'      => 0,
			'remove_query_strings'   => 0,
			'disable_self_pingbacks' => 0,
			'defer_js'               => 0,
			'heartbeat'              => 'default',
			'revisions_limit'        => 0,
			'defer_exclude'          => '',
			'preconnect_hosts'       => '',
		);
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Sanitize the main settings array.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array();

		$text_keys = array( 'heartbeat', 'revisions_limit', 'defer_exclude', 'preconnect_hosts' );

		foreach ( $defaults as $key => $default ) {
			if ( in_array( $key, $text_keys, true ) ) {
				continue;
			}
			$clean[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}

		$heartbeat          = isset( $input['heartbeat'] ) ? sanitize_key( $input['heartbeat'] ) : 'default';
		$clean['heartbeat'] = in_array( $heartbeat, array( 'default', 'slow', 'disable_except_editor' ), true ) ? $heartbeat : 'default';

		$limit                    = isset( $input['revisions_limit'] ) ? absint( $input['revisions_limit'] ) : 0;
		$clean['revisions_limit'] = min( $limit, 100 );

		$handles = array();
		if ( ! empty( $input['defer_exclude'] ) ) {
			foreach ( preg_split( '/[\r\n,]+/', (string) $input['defer_exclude'] ) as $handle ) {
				$handle = preg_replace( '/[^A-Za-z0-9_\-\.]/', '', trim( $handle ) );
				if ( '' !== $handle ) {
					$handles[] = $handle;
				}
			}
		}
		$clean['defer_exclude'] = implode( "\n", array_slice( array_unique( $handles ), 0, 50 ) );

		$hosts = array();
		if ( ! empty( $input['preconnect_hosts'] ) ) {
			foreach ( preg_split( '/[\r\n,]+/', (string) $input['preconnect_hosts'] ) as $line ) {
				$line = trim( $line );
				if ( '' === $line ) {
					continue;
				}
				$host = wp_parse_url( 'https://' . preg_replace( '#^https?://#i', '', $line ), PHP_URL_HOST );
				if ( $host && preg_match( '/^[a-z0-9]([a-z0-9\-\.]*[a-z0-9])?$/i', $host ) && false !== strpos( $host, '.' ) ) {
					$hosts[] = strtolower( $host );
				}
			}
		}
		$clean['preconnect_hosts'] = implode( "\n", array_slice( array_unique( $hosts ), 0, 10 ) );

		return $clean;
	}

	/**
	 * Sanitize the PageSpeed Insights settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize_psi( $input ) {
		$input = is_array( $input ) ? $input : array();
		$key   = isset( $input['api_key'] ) ? trim( sanitize_text_field( $input['api_key'] ) ) : '';
		if ( ! preg_match( '/^[A-Za-z0-9_\-]{20,80}$/', $key ) ) {
			$key = '';
		}
		return array( 'api_key' => $key );
	}

	/**
	 * Get the saved PageSpeed Insights API key.
	 *
	 * @return string
	 */
	public static function api_key() {
		$opts = get_option( self::PSI_OPTION, array() );
		return ( is_array( $opts ) && ! empty( $opts['api_key'] ) ) ? (string) $opts['api_key'] : '';
	}
}
