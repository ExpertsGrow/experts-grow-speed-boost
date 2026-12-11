<?php
/**
 * Front-end optimizations. Everything here is opt-in.
 *
 * @package ExpertsGrowSpeedBoost
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies the enabled optimizations using core hooks only.
 */
class EGSB_Optimizer {

	/**
	 * Current settings.
	 *
	 * @var array
	 */
	private $s;

	/**
	 * Register hooks.
	 */
	public function __construct() {
		$this->s = EGSB_Settings::get();

		if ( $this->s['disable_jquery_migrate'] ) {
			add_action( 'wp_default_scripts', array( $this, 'remove_jquery_migrate' ) );
		}

		add_action( 'init', array( $this, 'apply' ), 1 );
	}

	/**
	 * Attach hooks for the enabled options.
	 */
	public function apply() {
		$s = $this->s;

		if ( $s['disable_emojis'] ) {
			$this->disable_emojis();
		}

		if ( $s['disable_embeds'] ) {
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'wp_head', 'wp_oembed_add_host_js' );
			add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_embed' ), 100 );
		}

		if ( $s['disable_xmlrpc'] ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'wp_headers', array( $this, 'remove_pingback_header' ) );
			remove_action( 'wp_head', 'rsd_link' );
		}

		if ( $s['clean_head'] ) {
			remove_action( 'wp_head', 'rsd_link' );
			remove_action( 'wp_head', 'wlwmanifest_link' );
			remove_action( 'wp_head', 'wp_generator' );
			remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
		}

		if ( $s['remove_feed_links'] ) {
			remove_action( 'wp_head', 'feed_links', 2 );
			remove_action( 'wp_head', 'feed_links_extra', 3 );
		}

		if ( $s['remove_rest_links'] ) {
			remove_action( 'wp_head', 'rest_output_link_wp_head' );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		}

		if ( $s['disable_dashicons'] || $s['disable_block_css'] ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'dequeue_styles' ), 100 );
		}

		if ( $s['remove_query_strings'] ) {
			add_filter( 'script_loader_src', array( $this, 'strip_version' ), 15 );
			add_filter( 'style_loader_src', array( $this, 'strip_version' ), 15 );
		}

		if ( $s['disable_self_pingbacks'] ) {
			add_action( 'pre_ping', array( $this, 'no_self_pings' ) );
		}

		if ( $s['defer_js'] ) {
			add_filter( 'script_loader_tag', array( $this, 'defer_tag' ), 10, 3 );
		}

		if ( 'slow' === $s['heartbeat'] ) {
			add_filter( 'heartbeat_settings', array( $this, 'slow_heartbeat' ) );
		} elseif ( 'disable_except_editor' === $s['heartbeat'] ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'maybe_dequeue_heartbeat' ), 100 );
			add_action( 'admin_enqueue_scripts', array( $this, 'maybe_dequeue_heartbeat' ), 100 );
		}

		if ( (int) $s['revisions_limit'] > 0 ) {
			add_filter( 'wp_revisions_to_keep', array( $this, 'revisions_limit' ) );
		}

		if ( '' !== $s['preconnect_hosts'] ) {
			add_filter( 'wp_resource_hints', array( $this, 'resource_hints' ), 10, 2 );
		}
	}

	/**
	 * Remove the emoji scripts and styles.
	 */
	private function disable_emojis() {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
		add_filter( 'tiny_mce_plugins', array( $this, 'tinymce_no_emoji' ) );
	}

	/**
	 * Remove the emoji plugin from TinyMCE.
	 *
	 * @param array $plugins TinyMCE plugins.
	 * @return array
	 */
	public function tinymce_no_emoji( $plugins ) {
		return is_array( $plugins ) ? array_diff( $plugins, array( 'wpemoji' ) ) : array();
	}

	/**
	 * Remove the jQuery Migrate dependency on the front end.
	 *
	 * @param WP_Scripts $scripts Scripts registry.
	 */
	public function remove_jquery_migrate( $scripts ) {
		if ( is_admin() || ! isset( $scripts->registered['jquery'] ) ) {
			return;
		}
		$jquery = $scripts->registered['jquery'];
		if ( ! empty( $jquery->deps ) ) {
			$jquery->deps = array_diff( $jquery->deps, array( 'jquery-migrate' ) );
		}
	}

	/**
	 * Dequeue the wp-embed script.
	 */
	public function dequeue_embed() {
		wp_dequeue_script( 'wp-embed' );
		wp_deregister_script( 'wp-embed' );
	}

	/**
	 * Remove the X-Pingback header.
	 *
	 * @param array $headers HTTP headers.
	 * @return array
	 */
	public function remove_pingback_header( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/**
	 * Dequeue dashicons and block library styles on the front end.
	 */
	public function dequeue_styles() {
		if ( $this->s['disable_dashicons'] && ! is_user_logged_in() ) {
			wp_dequeue_style( 'dashicons' );
			wp_deregister_style( 'dashicons' );
		}

		if ( $this->s['disable_block_css'] && ! wp_is_block_theme() ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'wp-block-library-theme' );
			wp_dequeue_style( 'classic-theme-styles' );
		}
	}

	/**
	 * Remove the ver query string from asset URLs.
	 *
	 * @param string $src Asset URL.
	 * @return string
	 */
	public function strip_version( $src ) {
		if ( is_string( $src ) && false !== strpos( $src, 'ver=' ) ) {
			return remove_query_arg( 'ver', $src );
		}
		return $src;
	}

	/**
	 * Skip pingbacks to this site.
	 *
	 * @param array $links Links to ping, passed by reference.
	 */
	public function no_self_pings( &$links ) {
		$home = home_url();
		foreach ( $links as $key => $link ) {
			if ( 0 === strpos( $link, $home ) ) {
				unset( $links[ $key ] );
			}
		}
	}

	/**
	 * Add the defer attribute to front-end scripts.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Script handle.
	 * @param string $src    Script URL.
	 * @return string
	 */
	public function defer_tag( $tag, $handle, $src ) {
		if ( is_admin() || is_customize_preview() || empty( $src ) ) {
			return $tag;
		}

		$skip = array( 'jquery', 'jquery-core', 'jquery-migrate' );
		if ( '' !== $this->s['defer_exclude'] ) {
			$skip = array_merge( $skip, explode( "\n", $this->s['defer_exclude'] ) );
		}
		if ( in_array( $handle, $skip, true ) ) {
			return $tag;
		}

		if ( false !== strpos( $tag, ' defer' ) || false !== strpos( $tag, ' async' ) || false !== strpos( $tag, 'type="module"' ) ) {
			return $tag;
		}

		return preg_replace( '/(<script[^>]*?) src=/', '$1 defer src=', $tag, 1 );
	}

	/**
	 * Slow the Heartbeat interval.
	 *
	 * @param array $settings Heartbeat settings.
	 * @return array
	 */
	public function slow_heartbeat( $settings ) {
		$settings['interval'] = 60;
		return $settings;
	}

	/**
	 * Turn Heartbeat off except in the post editor.
	 */
	public function maybe_dequeue_heartbeat() {
		global $pagenow;
		if ( is_admin() && in_array( $pagenow, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_deregister_script( 'heartbeat' );
	}

	/**
	 * Limit the number of stored revisions.
	 *
	 * @return int
	 */
	public function revisions_limit() {
		return (int) $this->s['revisions_limit'];
	}

	/**
	 * Add preconnect and dns-prefetch hints for the configured hosts.
	 *
	 * @param array  $urls          URLs.
	 * @param string $relation_type Hint type.
	 * @return array
	 */
	public function resource_hints( $urls, $relation_type ) {
		if ( 'preconnect' !== $relation_type && 'dns-prefetch' !== $relation_type ) {
			return $urls;
		}
		foreach ( explode( "\n", $this->s['preconnect_hosts'] ) as $host ) {
			if ( '' === $host ) {
				continue;
			}
			if ( 'preconnect' === $relation_type ) {
				$urls[] = array(
					'href'        => 'https://' . $host,
					'crossorigin' => 'anonymous',
				);
			} else {
				$urls[] = '//' . $host;
			}
		}
		return $urls;
	}
}
