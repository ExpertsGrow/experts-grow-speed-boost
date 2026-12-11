<?php
/**
 * PageSpeed Insights test runner (admin only, user triggered).
 *
 * @package ExpertsGrowSpeedBoost
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sends a test request to the Google PageSpeed Insights API when an
 * administrator clicks "Run test". Nothing is sent automatically.
 */
class EGSB_PSI {

	const ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

	/**
	 * Register the AJAX handler.
	 */
	public function __construct() {
		add_action( 'wp_ajax_egsb_run_psi', array( $this, 'ajax_run' ) );
	}

	/**
	 * Check that a URL belongs to this site.
	 *
	 * @param string $url URL to check.
	 * @return bool
	 */
	private function is_own_url( $url ) {
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		$host   = wp_parse_url( $url, PHP_URL_HOST );
		$home   = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) || ! $host || ! $home ) {
			return false;
		}
		$strip = static function ( $h ) {
			return preg_replace( '/^www\./i', '', strtolower( $h ) );
		};
		return $strip( $host ) === $strip( $home );
	}

	/**
	 * Run a test and return trimmed results.
	 */
	public function ajax_run() {
		check_ajax_referer( 'egsb_psi', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'experts-grow-speed-boost' ) ), 403 );
		}

		$url      = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : home_url( '/' );
		$strategy = ( isset( $_POST['strategy'] ) && 'desktop' === sanitize_key( wp_unslash( $_POST['strategy'] ) ) ) ? 'desktop' : 'mobile';

		if ( empty( $url ) || ! $this->is_own_url( $url ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a URL that belongs to this website.', 'experts-grow-speed-boost' ) ), 400 );
		}

		$cache_key = 'egsb_psi_' . md5( $url . '|' . $strategy );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			$cached['cached']  = true;
			$cached['history'] = $this->get_history();
			wp_send_json_success( $cached );
		}

		$query = array(
			'url'      => $url,
			'strategy' => $strategy,
		);
		$key   = EGSB_Settings::api_key();
		if ( '' !== $key ) {
			$query['key'] = $key;
		}
		$request_url = self::ENDPOINT . '?' . http_build_query( $query, '', '&' )
			. '&category=performance&category=accessibility&category=best-practices&category=seo';

		$response = wp_remote_get(
			$request_url,
			array(
				'timeout'    => 60,
				'redirection' => 2,
				'user-agent' => 'ExpertsGrowSpeedBoost/' . EGSB_VERSION,
			)
		);

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => sanitize_text_field( $response->get_error_message() ) ), 502 );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) || empty( $body['lighthouseResult'] ) ) {
			$message = ( is_array( $body ) && ! empty( $body['error']['message'] ) )
				? sanitize_text_field( $body['error']['message'] )
				: __( 'The PageSpeed Insights API returned an unexpected response.', 'experts-grow-speed-boost' );
			if ( 429 === $code ) {
				$message = __( 'The shared PageSpeed Insights quota is used up. Add a free API key below, or try again in a few minutes.', 'experts-grow-speed-boost' );
			}
			wp_send_json_error( array( 'message' => $message ), 502 );
		}

		$result = $this->parse( $body, $url, $strategy );

		set_transient( $cache_key, $result, 10 * MINUTE_IN_SECONDS );
		$this->add_history( $result );

		$result['cached']  = false;
		$result['history'] = $this->get_history();
		wp_send_json_success( $result );
	}

	/**
	 * Reduce the API response to what the dashboard shows.
	 *
	 * @param array  $body     Decoded API body.
	 * @param string $url      Tested URL.
	 * @param string $strategy mobile or desktop.
	 * @return array
	 */
	private function parse( $body, $url, $strategy ) {
		$lh     = $body['lighthouseResult'];
		$audits = isset( $lh['audits'] ) && is_array( $lh['audits'] ) ? $lh['audits'] : array();

		$scores = array();
		foreach ( array( 'performance', 'accessibility', 'best-practices', 'seo' ) as $cat ) {
			$scores[ $cat ] = isset( $lh['categories'][ $cat ]['score'] ) ? (int) round( (float) $lh['categories'][ $cat ]['score'] * 100 ) : null;
		}

		$metric_map = array(
			'first-contentful-paint'   => 'FCP',
			'largest-contentful-paint' => 'LCP',
			'total-blocking-time'      => 'TBT',
			'cumulative-layout-shift'  => 'CLS',
			'speed-index'              => 'Speed Index',
		);
		$metrics    = array();
		foreach ( $metric_map as $id => $label ) {
			if ( isset( $audits[ $id ] ) ) {
				$metrics[] = array(
					'label' => $label,
					'value' => isset( $audits[ $id ]['displayValue'] ) ? sanitize_text_field( $audits[ $id ]['displayValue'] ) : '',
					'score' => isset( $audits[ $id ]['score'] ) ? (float) $audits[ $id ]['score'] : null,
				);
			}
		}

		$field = array();
		if ( ! empty( $body['loadingExperience']['metrics'] ) && is_array( $body['loadingExperience']['metrics'] ) ) {
			$field_map = array(
				'LARGEST_CONTENTFUL_PAINT_MS'    => array( 'LCP', 'ms_s' ),
				'INTERACTION_TO_NEXT_PAINT'      => array( 'INP', 'ms' ),
				'CUMULATIVE_LAYOUT_SHIFT_SCORE'  => array( 'CLS', 'cls' ),
				'FIRST_CONTENTFUL_PAINT_MS'      => array( 'FCP', 'ms_s' ),
			);
			foreach ( $field_map as $key => $info ) {
				if ( ! isset( $body['loadingExperience']['metrics'][ $key ]['percentile'] ) ) {
					continue;
				}
				$p = (float) $body['loadingExperience']['metrics'][ $key ]['percentile'];
				if ( 'ms_s' === $info[1] ) {
					$display = number_format( $p / 1000, 1 ) . ' s';
				} elseif ( 'cls' === $info[1] ) {
					$display = number_format( $p / 100, 2 );
				} else {
					$display = (int) $p . ' ms';
				}
				$field[] = array(
					'label'    => $info[0],
					'value'    => $display,
					'category' => isset( $body['loadingExperience']['metrics'][ $key ]['category'] ) ? sanitize_key( $body['loadingExperience']['metrics'][ $key ]['category'] ) : '',
				);
			}
		}

		$opportunities = array();
		$diagnostics   = array();
		foreach ( $audits as $audit ) {
			if ( ! is_array( $audit ) || empty( $audit['title'] ) ) {
				continue;
			}
			$title   = $this->clean_title( $audit['title'] );
			$display = isset( $audit['displayValue'] ) ? sanitize_text_field( $audit['displayValue'] ) : '';
			$score   = isset( $audit['score'] ) ? $audit['score'] : null;

			if ( isset( $audit['details']['type'] ) && 'opportunity' === $audit['details']['type'] && ! empty( $audit['details']['overallSavingsMs'] ) ) {
				$opportunities[] = array(
					'title'   => $title,
					'display' => $display,
					'saving'  => (float) $audit['details']['overallSavingsMs'],
				);
			} elseif ( null !== $score && (float) $score < 0.9 && isset( $audit['scoreDisplayMode'] ) && in_array( $audit['scoreDisplayMode'], array( 'numeric', 'binary' ), true ) ) {
				$diagnostics[] = array(
					'title'   => $title,
					'display' => $display,
					'score'   => (float) $score,
				);
			}
		}
		usort(
			$opportunities,
			static function ( $a, $b ) {
				return $b['saving'] <=> $a['saving'];
			}
		);
		usort(
			$diagnostics,
			static function ( $a, $b ) {
				return $a['score'] <=> $b['score'];
			}
		);

		return array(
			'url'           => $url,
			'strategy'      => $strategy,
			'time'          => time(),
			'scores'        => $scores,
			'metrics'       => $metrics,
			'field'         => $field,
			'opportunities' => array_slice( $opportunities, 0, 8 ),
			'diagnostics'   => array_slice( $diagnostics, 0, 8 ),
		);
	}

	/**
	 * Remove Markdown links and tags from Lighthouse titles.
	 *
	 * @param string $title Raw title.
	 * @return string
	 */
	private function clean_title( $title ) {
		$title = preg_replace( '/\[([^\]]+)\]\([^)]*\)/', '$1', (string) $title );
		return trim( wp_strip_all_tags( $title ) );
	}

	/**
	 * Get saved test history.
	 *
	 * @return array
	 */
	private function get_history() {
		$history = get_option( EGSB_Settings::HISTORY, array() );
		return is_array( $history ) ? $history : array();
	}

	/**
	 * Save a short history entry (newest first, max 20).
	 *
	 * @param array $result Parsed result.
	 */
	private function add_history( $result ) {
		$history = $this->get_history();
		array_unshift(
			$history,
			array(
				'time'     => $result['time'],
				'url'      => $result['url'],
				'strategy' => $result['strategy'],
				'scores'   => $result['scores'],
			)
		);
		update_option( EGSB_Settings::HISTORY, array_slice( $history, 0, 20 ), false );
	}
}
