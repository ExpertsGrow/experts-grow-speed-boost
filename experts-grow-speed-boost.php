<?php
/**
 * Plugin Name:       Experts Grow Speed Boost
 * Description:       A speed dashboard with PageSpeed Insights testing, one-click front-end optimizations and database cleanup. No tracking, no ads.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Experts Grow
 * Author URI:        https://expertsgrow.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       experts-grow-speed-boost
 *
 * @package ExpertsGrowSpeedBoost
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EGSB_VERSION', '1.0.0' );
define( 'EGSB_FILE', __FILE__ );
define( 'EGSB_DIR', plugin_dir_path( __FILE__ ) );
define( 'EGSB_URL', plugin_dir_url( __FILE__ ) );

require_once EGSB_DIR . 'includes/class-egsb-settings.php';
require_once EGSB_DIR . 'includes/class-egsb-optimizer.php';
require_once EGSB_DIR . 'includes/class-egsb-psi.php';
require_once EGSB_DIR . 'includes/class-egsb-cleaner.php';
require_once EGSB_DIR . 'includes/class-egsb-admin.php';

new EGSB_Optimizer();

if ( is_admin() ) {
	new EGSB_PSI();
	new EGSB_Cleaner();
	new EGSB_Admin();
}
