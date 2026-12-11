<?php
/**
 * Admin dashboard.
 *
 * @package ExpertsGrowSpeedBoost
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Menu, settings registration and page rendering.
 */
class EGSB_Admin {

	const SLUG = 'egsb';

	/**
	 * Hook suffix of our page.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( EGSB_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	/**
	 * Add the menu page.
	 */
	public function menu() {
		$this->hook = add_menu_page(
			__( 'Speed Boost', 'experts-grow-speed-boost' ),
			__( 'Speed Boost', 'experts-grow-speed-boost' ),
			'manage_options',
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-performance',
			80
		);
		add_filter( 'admin_footer_text', array( $this, 'footer_text' ) );
	}

	/**
	 * Footer credit, only on our own screen.
	 *
	 * @param string $text Default text.
	 * @return string
	 */
	public function footer_text( $text ) {
		$screen = get_current_screen();
		if ( $screen && $this->hook === $screen->id ) {
			return sprintf(
				/* translators: %s: link to the author website. */
				esc_html__( 'Speed Boost is made by %s.', 'experts-grow-speed-boost' ),
				'<a href="https://expertsgrow.com/" target="_blank" rel="noopener">Experts Grow</a>'
			);
		}
		return $text;
	}

	/**
	 * Register the two settings.
	 */
	public function register_settings() {
		register_setting(
			'egsb_settings_group',
			EGSB_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'EGSB_Settings', 'sanitize' ),
				'default'           => EGSB_Settings::defaults(),
			)
		);
		register_setting(
			'egsb_psi_group',
			EGSB_Settings::PSI_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'EGSB_Settings', 'sanitize_psi' ),
				'default'           => array( 'api_key' => '' ),
			)
		);
	}

	/**
	 * Load CSS and JS on our screen only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function assets( $hook ) {
		if ( $hook !== $this->hook ) {
			return;
		}

		wp_enqueue_style( 'egsb-admin', EGSB_URL . 'assets/admin.css', array(), EGSB_VERSION );
		wp_enqueue_script( 'egsb-admin', EGSB_URL . 'assets/admin.js', array(), EGSB_VERSION, true );

		$history = get_option( EGSB_Settings::HISTORY, array() );
		wp_localize_script(
			'egsb-admin',
			'egsbData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'egsb_psi' ),
				'history' => is_array( $history ) ? $history : array(),
				'i18n'    => array(
					'running'       => __( 'Running the test. This can take up to a minute.', 'experts-grow-speed-boost' ),
					'failed'        => __( 'The test failed.', 'experts-grow-speed-boost' ),
					'cached'        => __( 'Showing a result from the last 10 minutes.', 'experts-grow-speed-boost' ),
					'performance'   => __( 'Performance', 'experts-grow-speed-boost' ),
					'accessibility' => __( 'Accessibility', 'experts-grow-speed-boost' ),
					'bestPractices' => __( 'Best Practices', 'experts-grow-speed-boost' ),
					'seo'           => __( 'SEO', 'experts-grow-speed-boost' ),
					'labMetrics'    => __( 'Lab metrics', 'experts-grow-speed-boost' ),
					'fieldData'     => __( 'Real-user data (Chrome UX Report)', 'experts-grow-speed-boost' ),
					'opportunities' => __( 'Opportunities', 'experts-grow-speed-boost' ),
					'diagnostics'   => __( 'Diagnostics', 'experts-grow-speed-boost' ),
					'noField'       => __( 'Google has no real-user data for this URL yet.', 'experts-grow-speed-boost' ),
					'mobile'        => __( 'Mobile', 'experts-grow-speed-boost' ),
					'desktop'       => __( 'Desktop', 'experts-grow-speed-boost' ),
					'noHistory'     => __( 'No tests yet.', 'experts-grow-speed-boost' ),
					'confirm'       => __( 'This permanently deletes the items. Continue?', 'experts-grow-speed-boost' ),
				),
			)
		);
	}

	/**
	 * Settings link on the plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Dashboard', 'experts-grow-speed-boost' ) . '</a>' );
		return $links;
	}

	/**
	 * Extra links under the plugin description.
	 *
	 * @param array  $links Existing links.
	 * @param string $file  Plugin file.
	 * @return array
	 */
	public function row_meta( $links, $file ) {
		if ( plugin_basename( EGSB_FILE ) === $file ) {
			$links[] = '<a href="https://expertsgrow.com/" target="_blank" rel="noopener">' . esc_html__( 'By Experts Grow', 'experts-grow-speed-boost' ) . '</a>';
		}
		return $links;
	}

	/**
	 * Tabs.
	 *
	 * @return array
	 */
	private function tabs() {
		return array(
			'dashboard' => __( 'Dashboard', 'experts-grow-speed-boost' ),
			'boost'     => __( 'Boost', 'experts-grow-speed-boost' ),
			'cleanup'   => __( 'Database cleanup', 'experts-grow-speed-boost' ),
			'about'     => __( 'About', 'experts-grow-speed-boost' ),
		);
	}

	/**
	 * Render the page shell.
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$tabs = $this->tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'dashboard';
		}

		echo '<div class="wrap egsb-wrap">';
		echo '<h1>' . esc_html__( 'Experts Grow Speed Boost', 'experts-grow-speed-boost' ) . '</h1>';

		$this->notices();

		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $key => $label ) {
			printf(
				'<a href="%1$s" class="nav-tab%2$s">%3$s</a>',
				esc_url( add_query_arg( array( 'page' => self::SLUG, 'tab' => $key ), admin_url( 'admin.php' ) ) ),
				$tab === $key ? ' nav-tab-active' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';

		echo '<div class="egsb-panel">';
		call_user_func( array( $this, 'tab_' . $tab ) );
		echo '</div></div>';
	}

	/**
	 * Notices after saving or cleaning.
	 */
	private function notices() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only, values are validated.
		if ( isset( $_GET['settings-updated'] ) && 'true' === sanitize_key( wp_unslash( $_GET['settings-updated'] ) ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'experts-grow-speed-boost' ) . '</p></div>';
		}
		if ( isset( $_GET['egsb_cleaned'] ) ) {
			$task  = sanitize_key( wp_unslash( $_GET['egsb_cleaned'] ) );
			$count = isset( $_GET['egsb_count'] ) ? absint( $_GET['egsb_count'] ) : 0;
			$tasks = EGSB_Cleaner::tasks();
			if ( isset( $tasks[ $task ] ) ) {
				echo '<div class="notice notice-success is-dismissible"><p>' . esc_html(
					sprintf(
						/* translators: 1: task name, 2: number of items. */
						__( '%1$s: %2$d item(s) processed.', 'experts-grow-speed-boost' ),
						$tasks[ $task ]['label'],
						$count
					)
				) . '</p></div>';
			}
		}
		// phpcs:enable
	}

	/**
	 * Dashboard tab: PageSpeed test and quick health check.
	 */
	private function tab_dashboard() {
		$posts   = get_posts(
			array(
				'post_type'      => array( 'page', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => 15,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$has_key = '' !== EGSB_Settings::api_key();
		?>
		<h2><?php esc_html_e( 'PageSpeed Insights test', 'experts-grow-speed-boost' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'When you click "Run test", the page URL is sent to the Google PageSpeed Insights API and the result is shown here. Nothing is sent automatically.', 'experts-grow-speed-boost' ); ?>
		</p>

		<form id="egsb-psi-form" class="egsb-psi-form">
			<label for="egsb-url" class="screen-reader-text"><?php esc_html_e( 'URL to test', 'experts-grow-speed-boost' ); ?></label>
			<input type="url" id="egsb-url" class="regular-text" list="egsb-urls" value="<?php echo esc_attr( home_url( '/' ) ); ?>" required>
			<datalist id="egsb-urls">
				<option value="<?php echo esc_attr( home_url( '/' ) ); ?>"></option>
				<?php foreach ( $posts as $p ) : ?>
					<option value="<?php echo esc_url( get_permalink( $p ) ); ?>"></option>
				<?php endforeach; ?>
			</datalist>
			<label for="egsb-strategy" class="screen-reader-text"><?php esc_html_e( 'Device', 'experts-grow-speed-boost' ); ?></label>
			<select id="egsb-strategy">
				<option value="mobile"><?php esc_html_e( 'Mobile', 'experts-grow-speed-boost' ); ?></option>
				<option value="desktop"><?php esc_html_e( 'Desktop', 'experts-grow-speed-boost' ); ?></option>
			</select>
			<button type="submit" id="egsb-psi-run" class="button button-primary"><?php esc_html_e( 'Run test', 'experts-grow-speed-boost' ); ?></button>
			<span id="egsb-psi-status" class="egsb-status" role="status" aria-live="polite"></span>
		</form>

		<div id="egsb-psi-result" class="egsb-result"></div>

		<h3><?php esc_html_e( 'Recent tests', 'experts-grow-speed-boost' ); ?></h3>
		<table class="widefat striped egsb-history">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Date', 'experts-grow-speed-boost' ); ?></th>
					<th><?php esc_html_e( 'URL', 'experts-grow-speed-boost' ); ?></th>
					<th><?php esc_html_e( 'Device', 'experts-grow-speed-boost' ); ?></th>
					<th><?php esc_html_e( 'Perf.', 'experts-grow-speed-boost' ); ?></th>
					<th><?php esc_html_e( 'A11y', 'experts-grow-speed-boost' ); ?></th>
					<th><?php esc_html_e( 'Best Pr.', 'experts-grow-speed-boost' ); ?></th>
					<th><?php esc_html_e( 'SEO', 'experts-grow-speed-boost' ); ?></th>
				</tr>
			</thead>
			<tbody id="egsb-history-body"></tbody>
		</table>

		<h3><?php esc_html_e( 'Google API key (optional)', 'experts-grow-speed-boost' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Without a key the test uses a shared quota and can fail when many people use it. A free key from the Google Cloud console avoids that. The key is stored in your database and is only sent to Google.', 'experts-grow-speed-boost' ); ?>
		</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'egsb_psi_group' ); ?>
			<label for="egsb-api-key" class="screen-reader-text"><?php esc_html_e( 'API key', 'experts-grow-speed-boost' ); ?></label>
			<input type="password" id="egsb-api-key" class="regular-text" name="<?php echo esc_attr( EGSB_Settings::PSI_OPTION ); ?>[api_key]" value="<?php echo esc_attr( EGSB_Settings::api_key() ); ?>" autocomplete="off">
			<?php submit_button( __( 'Save key', 'experts-grow-speed-boost' ), 'secondary', 'submit', false ); ?>
			<?php if ( $has_key ) : ?>
				<span class="egsb-ok"><?php esc_html_e( 'Key saved.', 'experts-grow-speed-boost' ); ?></span>
			<?php endif; ?>
		</form>

		<h2><?php esc_html_e( 'Quick health check', 'experts-grow-speed-boost' ); ?></h2>
		<ul class="egsb-health">
			<?php
			foreach ( $this->health_checks() as $check ) {
				printf(
					'<li class="egsb-h-%1$s"><span class="egsb-dot" aria-hidden="true"></span><strong>%2$s</strong> &mdash; %3$s</li>',
					esc_attr( $check['status'] ),
					esc_html( $check['label'] ),
					esc_html( $check['note'] )
				);
			}
			?>
		</ul>
		<?php
	}

	/**
	 * Simple server and site checks.
	 *
	 * @return array
	 */
	private function health_checks() {
		$checks = array();

		$php      = PHP_VERSION;
		$checks[] = array(
			'label'  => __( 'PHP version', 'experts-grow-speed-boost' ),
			'status' => version_compare( $php, '8.1', '>=' ) ? 'good' : 'warn',
			/* translators: %s: PHP version. */
			'note'   => sprintf( __( 'Running PHP %s. PHP 8.1 or newer is faster and receives security fixes.', 'experts-grow-speed-boost' ), $php ),
		);

		$checks[] = array(
			'label'  => __( 'HTTPS', 'experts-grow-speed-boost' ),
			'status' => is_ssl() ? 'good' : 'bad',
			'note'   => is_ssl() ? __( 'The site is served over HTTPS.', 'experts-grow-speed-boost' ) : __( 'The site is not using HTTPS.', 'experts-grow-speed-boost' ),
		);

		$cache_plugin = defined( 'LSCWP_V' ) || defined( 'WP_ROCKET_VERSION' ) || defined( 'W3TC' ) || defined( 'WPCACHEHOME' ) || defined( 'AUTOPTIMIZE_PLUGIN_VERSION' ) || ( defined( 'WP_CACHE' ) && WP_CACHE );
		$checks[]     = array(
			'label'  => __( 'Page caching', 'experts-grow-speed-boost' ),
			'status' => $cache_plugin ? 'good' : 'warn',
			'note'   => $cache_plugin ? __( 'A caching plugin or page cache looks active.', 'experts-grow-speed-boost' ) : __( 'No page cache detected. A caching plugin gives the biggest speed gain for most sites.', 'experts-grow-speed-boost' ),
		);

		$object_cache = wp_using_ext_object_cache();
		$checks[]     = array(
			'label'  => __( 'Persistent object cache', 'experts-grow-speed-boost' ),
			'status' => $object_cache ? 'good' : 'info',
			'note'   => $object_cache ? __( 'A persistent object cache is active.', 'experts-grow-speed-boost' ) : __( 'Not active. Optional, helpful for busy or database-heavy sites (Redis or Memcached).', 'experts-grow-speed-boost' ),
		);

		$memory   = wp_convert_hr_to_bytes( WP_MEMORY_LIMIT );
		$checks[] = array(
			'label'  => __( 'Memory limit', 'experts-grow-speed-boost' ),
			'status' => $memory >= 128 * MB_IN_BYTES ? 'good' : 'warn',
			/* translators: %s: memory limit. */
			'note'   => sprintf( __( 'WordPress memory limit is %s.', 'experts-grow-speed-boost' ), size_format( $memory ) ),
		);

		$checks[] = array(
			'label'  => __( 'Debug mode', 'experts-grow-speed-boost' ),
			'status' => ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? 'warn' : 'good',
			'note'   => ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ? __( 'WP_DEBUG is on. Turn it off on a live site.', 'experts-grow-speed-boost' ) : __( 'WP_DEBUG is off.', 'experts-grow-speed-boost' ),
		);

		return $checks;
	}

	/**
	 * Boost tab field definitions.
	 *
	 * @return array
	 */
	private function boost_groups() {
		return array(
			__( 'Remove bloat', 'experts-grow-speed-boost' )       => array(
				'disable_emojis'         => array( __( 'Disable emoji scripts', 'experts-grow-speed-boost' ), __( 'Removes the emoji detection script and styles from every page. Emojis still display in modern browsers.', 'experts-grow-speed-boost' ) ),
				'disable_embeds'         => array( __( 'Disable the embed script', 'experts-grow-speed-boost' ), __( 'Removes wp-embed. Other sites will not be able to embed your posts as cards. Embedding YouTube and others is not affected.', 'experts-grow-speed-boost' ) ),
				'disable_jquery_migrate' => array( __( 'Remove jQuery Migrate', 'experts-grow-speed-boost' ), __( 'Stops loading the legacy jQuery Migrate file on the front end. Test your site; very old plugins may need it.', 'experts-grow-speed-boost' ) ),
				'disable_dashicons'      => array( __( 'Remove Dashicons for visitors', 'experts-grow-speed-boost' ), __( 'Stops loading the admin icon font for logged-out visitors. Keep it off if your theme or a plugin uses Dashicons on the front end.', 'experts-grow-speed-boost' ) ),
				'disable_block_css'      => array( __( 'Remove block library CSS (classic themes only)', 'experts-grow-speed-boost' ), __( 'Removes Gutenberg block styles. Only enable it if your content does not use blocks. Ignored automatically on block themes.', 'experts-grow-speed-boost' ) ),
			),
			__( 'Clean up the page head', 'experts-grow-speed-boost' ) => array(
				'clean_head'             => array( __( 'Remove generator, RSD, WLW and shortlink tags', 'experts-grow-speed-boost' ), __( 'Removes small, unneeded lines from the HTML head, including the WordPress version.', 'experts-grow-speed-boost' ) ),
				'remove_feed_links'      => array( __( 'Remove RSS feed links from the head', 'experts-grow-speed-boost' ), __( 'Feeds still work; only the discovery links are removed.', 'experts-grow-speed-boost' ) ),
				'remove_rest_links'      => array( __( 'Remove REST API links from the head', 'experts-grow-speed-boost' ), __( 'The REST API itself keeps working.', 'experts-grow-speed-boost' ) ),
			),
			__( 'Requests and security', 'experts-grow-speed-boost' ) => array(
				'disable_xmlrpc'         => array( __( 'Disable XML-RPC', 'experts-grow-speed-boost' ), __( 'Turns off xmlrpc.php. Do not enable it if you use the old WordPress mobile app or Jetpack.', 'experts-grow-speed-boost' ) ),
				'disable_self_pingbacks' => array( __( 'Disable self-pingbacks', 'experts-grow-speed-boost' ), __( 'Stops your site from pinging itself when you link to your own posts.', 'experts-grow-speed-boost' ) ),
				'remove_query_strings'   => array( __( 'Remove version query strings from CSS and JS', 'experts-grow-speed-boost' ), __( 'Removes ?ver= from asset URLs. Browsers may then keep old files longer after updates, so clear your cache after changes.', 'experts-grow-speed-boost' ) ),
			),
			__( 'Experimental', 'experts-grow-speed-boost' )       => array(
				'defer_js'               => array( __( 'Defer front-end JavaScript', 'experts-grow-speed-boost' ), __( 'Adds defer to scripts so they do not block rendering. jQuery is excluded. Test your site after enabling; use the exclude list below if something breaks.', 'experts-grow-speed-boost' ) ),
			),
		);
	}

	/**
	 * Boost tab: settings form.
	 */
	private function tab_boost() {
		$s   = EGSB_Settings::get();
		$opt = EGSB_Settings::OPTION;
		?>
		<p class="description"><?php esc_html_e( 'Everything is off by default. Turn on one option at a time, then check your site.', 'experts-grow-speed-boost' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'egsb_settings_group' ); ?>

			<?php foreach ( $this->boost_groups() as $group => $fields ) : ?>
				<h2><?php echo esc_html( $group ); ?></h2>
				<table class="form-table" role="presentation">
					<?php foreach ( $fields as $key => $info ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $info[0] ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $opt . '[' . $key . ']' ); ?>" value="1" <?php checked( 1, (int) $s[ $key ] ); ?>>
									<?php esc_html_e( 'Enable', 'experts-grow-speed-boost' ); ?>
								</label>
								<p class="description"><?php echo esc_html( $info[1] ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
			<?php endforeach; ?>

			<h2><?php esc_html_e( 'Heartbeat and revisions', 'experts-grow-speed-boost' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="egsb-heartbeat"><?php esc_html_e( 'Heartbeat API', 'experts-grow-speed-boost' ); ?></label></th>
					<td>
						<select id="egsb-heartbeat" name="<?php echo esc_attr( $opt ); ?>[heartbeat]">
							<option value="default" <?php selected( $s['heartbeat'], 'default' ); ?>><?php esc_html_e( 'WordPress default', 'experts-grow-speed-boost' ); ?></option>
							<option value="slow" <?php selected( $s['heartbeat'], 'slow' ); ?>><?php esc_html_e( 'Slow down to every 60 seconds', 'experts-grow-speed-boost' ); ?></option>
							<option value="disable_except_editor" <?php selected( $s['heartbeat'], 'disable_except_editor' ); ?>><?php esc_html_e( 'Disable except in the post editor', 'experts-grow-speed-boost' ); ?></option>
						</select>
						<p class="description"><?php esc_html_e( 'Heartbeat sends background requests that can load busy servers. The post editor keeps it so autosave and edit locks work.', 'experts-grow-speed-boost' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="egsb-rev"><?php esc_html_e( 'Limit post revisions', 'experts-grow-speed-boost' ); ?></label></th>
					<td>
						<input type="number" id="egsb-rev" min="0" max="100" class="small-text" name="<?php echo esc_attr( $opt ); ?>[revisions_limit]" value="<?php echo esc_attr( (int) $s['revisions_limit'] ); ?>">
						<p class="description"><?php esc_html_e( 'Keep this many revisions per post. 0 leaves the WordPress default (unlimited). A wp-config.php setting for WP_POST_REVISIONS takes priority.', 'experts-grow-speed-boost' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Advanced', 'experts-grow-speed-boost' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="egsb-hosts"><?php esc_html_e( 'Preconnect to domains', 'experts-grow-speed-boost' ); ?></label></th>
					<td>
						<textarea id="egsb-hosts" class="large-text code" rows="4" name="<?php echo esc_attr( $opt ); ?>[preconnect_hosts]" placeholder="fonts.gstatic.com"><?php echo esc_textarea( $s['preconnect_hosts'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One domain per line (max 10). Adds preconnect and dns-prefetch hints so the browser opens those connections early. Use it for third-party fonts or scripts your pages always load.', 'experts-grow-speed-boost' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="egsb-exclude"><?php esc_html_e( 'Do not defer these scripts', 'experts-grow-speed-boost' ); ?></label></th>
					<td>
						<textarea id="egsb-exclude" class="large-text code" rows="4" name="<?php echo esc_attr( $opt ); ?>[defer_exclude]" placeholder="my-script-handle"><?php echo esc_textarea( $s['defer_exclude'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'One script handle per line. jquery, jquery-core and jquery-migrate are always excluded.', 'experts-grow-speed-boost' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>
		<p class="description">
			<?php esc_html_e( 'Tip: for the biggest gains, combine these options with a page caching plugin and optimized images.', 'experts-grow-speed-boost' ); ?>
		</p>
		<?php
	}

	/**
	 * Cleanup tab.
	 */
	private function tab_cleanup() {
		?>
		<p class="description"><?php esc_html_e( 'Remove clutter from your database. Each button deletes up to 500 items at a time, so run it again if items remain. Take a backup first.', 'experts-grow-speed-boost' ); ?></p>
		<table class="widefat striped egsb-cleanup">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Item', 'experts-grow-speed-boost' ); ?></th>
					<th><?php esc_html_e( 'Found', 'experts-grow-speed-boost' ); ?></th>
					<th><?php esc_html_e( 'Action', 'experts-grow-speed-boost' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( EGSB_Cleaner::tasks() as $key => $task ) : ?>
					<?php $count = EGSB_Cleaner::count( $key ); ?>
					<tr>
						<td>
							<strong><?php echo esc_html( $task['label'] ); ?></strong><br>
							<span class="description"><?php echo esc_html( $task['desc'] ); ?></span>
						</td>
						<td><?php echo null === $count ? '&ndash;' : esc_html( number_format_i18n( $count ) ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="egsb-clean-form">
								<input type="hidden" name="action" value="egsb_clean">
								<input type="hidden" name="task" value="<?php echo esc_attr( $key ); ?>">
								<?php wp_nonce_field( 'egsb_clean' ); ?>
								<button type="submit" class="button" <?php disabled( 0 === $count ); ?>><?php esc_html_e( 'Clean', 'experts-grow-speed-boost' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Services shown on the About tab, grouped. Slugs are pages on expertsgrow.com.
	 *
	 * @return array
	 */
	private function service_groups() {
		return array(
			__( 'Websites and development', 'experts-grow-speed-boost' ) => array(
				'wordpress-development'  => array( __( 'WordPress Development', 'experts-grow-speed-boost' ), __( 'Custom themes, plugins and fast, secure builds.', 'experts-grow-speed-boost' ) ),
				'elementor-website-design' => array( __( 'Elementor Website Design', 'experts-grow-speed-boost' ), __( 'Clean, flexible designs built with Elementor.', 'experts-grow-speed-boost' ) ),
				'woocommerce-development' => array( __( 'WooCommerce Development', 'experts-grow-speed-boost' ), __( 'Online stores set up to sell.', 'experts-grow-speed-boost' ) ),
				'shopify-development'    => array( __( 'Shopify Development', 'experts-grow-speed-boost' ), __( 'Custom Shopify stores and themes.', 'experts-grow-speed-boost' ) ),
				'web-development'        => array( __( 'Web Development', 'experts-grow-speed-boost' ), __( 'Websites and web apps built for your goals.', 'experts-grow-speed-boost' ) ),
				'mobile-app-development' => array( __( 'Mobile App Development', 'experts-grow-speed-boost' ), __( 'Apps for iOS and Android.', 'experts-grow-speed-boost' ) ),
			),
			__( 'Speed and care', 'experts-grow-speed-boost' ) => array(
				'wordpress-speed-optimization'  => array( __( 'WordPress Speed Optimization', 'experts-grow-speed-boost' ), __( 'Better Core Web Vitals and faster page loads.', 'experts-grow-speed-boost' ) ),
				'wordpress-maintenance-support' => array( __( 'Maintenance and Support', 'experts-grow-speed-boost' ), __( 'Updates, backups, security and fixes.', 'experts-grow-speed-boost' ) ),
			),
			__( 'SEO and marketing', 'experts-grow-speed-boost' ) => array(
				'seo-services'               => array( __( 'SEO Services', 'experts-grow-speed-boost' ), __( 'Technical SEO, content and rankings.', 'experts-grow-speed-boost' ) ),
				'local-seo-services'         => array( __( 'Local SEO', 'experts-grow-speed-boost' ), __( 'Get found in local searches and maps.', 'experts-grow-speed-boost' ) ),
				'seo-link-building-services' => array( __( 'Link Building', 'experts-grow-speed-boost' ), __( 'Earned backlinks that build authority.', 'experts-grow-speed-boost' ) ),
				'white-label-seo-services'   => array( __( 'White Label SEO', 'experts-grow-speed-boost' ), __( 'SEO delivery for agencies.', 'experts-grow-speed-boost' ) ),
				'social-media-marketing'     => array( __( 'Social Media Marketing', 'experts-grow-speed-boost' ), __( 'Content and campaigns for your channels.', 'experts-grow-speed-boost' ) ),
			),
			__( 'Brand and automation', 'experts-grow-speed-boost' ) => array(
				'brand-identity-design'        => array( __( 'Brand Identity Design', 'experts-grow-speed-boost' ), __( 'A consistent look for your business.', 'experts-grow-speed-boost' ) ),
				'logo-design-services'         => array( __( 'Logo Design', 'experts-grow-speed-boost' ), __( 'Memorable logos and brand marks.', 'experts-grow-speed-boost' ) ),
				'whatsapp-automation-woocommerce' => array( __( 'WhatsApp Automation', 'experts-grow-speed-boost' ), __( 'Order messages and customer chat for WooCommerce.', 'experts-grow-speed-boost' ) ),
				'ai-workflow-automation'       => array( __( 'AI Workflow Automation', 'experts-grow-speed-boost' ), __( 'Automate repetitive business tasks.', 'experts-grow-speed-boost' ) ),
				'web-tools-dashboards'         => array( __( 'Web Tools and Dashboards', 'experts-grow-speed-boost' ), __( 'Custom tools and reporting dashboards.', 'experts-grow-speed-boost' ) ),
			),
		);
	}

	/**
	 * Build a link to expertsgrow.com with a source tag.
	 *
	 * @param string $path Path on the site.
	 * @return string
	 */
	private function eg_url( $path = '' ) {
		return add_query_arg(
			array(
				'utm_source'   => 'speed-boost-plugin',
				'utm_medium'   => 'plugin-about',
			),
			'https://expertsgrow.com/' . ltrim( $path, '/' )
		);
	}

	/**
	 * About tab.
	 */
	private function tab_about() {
		?>
		<div class="egsb-about-hero">
			<h2><?php esc_html_e( 'Experts Grow', 'experts-grow-speed-boost' ); ?></h2>
			<p class="egsb-lead"><?php esc_html_e( 'Websites, speed, SEO and automation for growing businesses.', 'experts-grow-speed-boost' ); ?></p>
			<p>
				<?php esc_html_e( 'Experts Grow Speed Boost is made by the Experts Grow team. We build and maintain WordPress, WooCommerce and Shopify websites, improve their speed and search rankings, and automate day-to-day work. This plugin is free, has no tracking and no ads.', 'experts-grow-speed-boost' ); ?>
			</p>
			<p class="egsb-about-links">
				<a class="button button-primary" href="<?php echo esc_url( $this->eg_url( '' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Visit expertsgrow.com', 'experts-grow-speed-boost' ); ?></a>
				<a class="button" href="<?php echo esc_url( $this->eg_url( 'about-us/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'About us', 'experts-grow-speed-boost' ); ?></a>
				<a class="button" href="<?php echo esc_url( $this->eg_url( 'portfolio/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Portfolio', 'experts-grow-speed-boost' ); ?></a>
				<a class="button" href="<?php echo esc_url( $this->eg_url( 'blogs/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Blog', 'experts-grow-speed-boost' ); ?></a>
				<a class="button" href="<?php echo esc_url( $this->eg_url( 'contact-us/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Contact', 'experts-grow-speed-boost' ); ?></a>
			</p>
		</div>

		<h2><?php esc_html_e( 'Our services', 'experts-grow-speed-boost' ); ?></h2>
		<div class="egsb-services">
			<?php foreach ( $this->service_groups() as $group => $items ) : ?>
				<div class="egsb-service-group">
					<h3><?php echo esc_html( $group ); ?></h3>
					<ul>
						<?php foreach ( $items as $slug => $info ) : ?>
							<li>
								<a href="<?php echo esc_url( $this->eg_url( 'services/' . $slug . '/' ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $info[0] ); ?></a>
								<span><?php echo esc_html( $info[1] ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>

		<h2><?php esc_html_e( 'Plugin information', 'experts-grow-speed-boost' ); ?></h2>
		<table class="widefat striped egsb-info">
			<tbody>
				<tr><th scope="row"><?php esc_html_e( 'Version', 'experts-grow-speed-boost' ); ?></th><td><?php echo esc_html( EGSB_VERSION ); ?></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'Author', 'experts-grow-speed-boost' ); ?></th><td><a href="<?php echo esc_url( $this->eg_url( '' ) ); ?>" target="_blank" rel="noopener">Experts Grow</a></td></tr>
				<tr><th scope="row"><?php esc_html_e( 'License', 'experts-grow-speed-boost' ); ?></th><td>GPL v2 or later</td></tr>
			</tbody>
		</table>

		<h3><?php esc_html_e( 'External service', 'experts-grow-speed-boost' ); ?></h3>
		<p>
			<?php
			printf(
				/* translators: 1: link to Google terms, 2: link to Google privacy policy. */
				esc_html__( 'The Dashboard tab can contact the Google PageSpeed Insights API, only when an administrator clicks "Run test". The tested page URL (and your API key, if you added one) is sent to Google. See Google\'s %1$s and %2$s.', 'experts-grow-speed-boost' ),
				'<a href="https://developers.google.com/terms" target="_blank" rel="noopener">' . esc_html__( 'terms of service', 'experts-grow-speed-boost' ) . '</a>',
				'<a href="https://policies.google.com/privacy" target="_blank" rel="noopener">' . esc_html__( 'privacy policy', 'experts-grow-speed-boost' ) . '</a>'
			);
			?>
		</p>
		<?php
	}
}
