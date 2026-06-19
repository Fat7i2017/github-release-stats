<?php
/**
 * Plugin Name: GitHub Release Stats
 * Plugin URI:  https://github.com/Fat7i2017/github-release-stats
 * Description: Display GitHub repository stars, release download counts, latest versions, and release dates with WordPress shortcodes.
 * Version:     0.1.1
 * Author:      Abdallah Aboelmagd
 * Author URI:  https://abdallahaboelmagd.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: github-release-stats
 *
 * @package GitHubReleaseStats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GRS_VERSION', '0.1.1' );
define( 'GRS_PLUGIN_FILE', __FILE__ );
define( 'GRS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GRS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GRS_OPTION_SETTINGS', 'grs_settings' );
define( 'GRS_OPTION_TOKEN', 'grs_github_token' );
define( 'GRS_OPTION_CACHE_KEYS', 'grs_cache_keys' );
define( 'GRS_OPTION_CACHE_BACKUP', 'grs_cache_backup_' );
define( 'GRS_MENU_SLUG', 'github-release-stats' );
define( 'GRS_DEFAULT_CACHE', 1800 );
define( 'GRS_SUPPORT_EMAIL', 'me@fat7i2017.com' );
define( 'GRS_WEBSITE_URL', 'https://abdallahaboelmagd.com' );
define( 'GRS_GITHUB_URL', 'https://github.com/Fat7i2017/github-release-stats' );
define( 'GRS_GITHUB_ISSUES_URL', 'https://github.com/Fat7i2017/github-release-stats/issues' );
define( 'GRS_SUPPORT_URL', 'https://www.buymeacoffee.com/fat7i2017' );

require_once GRS_PLUGIN_DIR . 'includes/class-grs-cache.php';
require_once GRS_PLUGIN_DIR . 'includes/class-grs-api.php';
require_once GRS_PLUGIN_DIR . 'includes/class-grs-shortcodes.php';
require_once GRS_PLUGIN_DIR . 'includes/class-grs-admin.php';

/**
 * Bootstrap the plugin.
 *
 * @return void
 */
function grs_init_plugin() {
	GRS_Shortcodes::init();
	GRS_Admin::init();
}

add_action( 'plugins_loaded', 'grs_init_plugin' );
