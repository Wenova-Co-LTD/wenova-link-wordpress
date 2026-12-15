<?php
/**
 * Plugin Name:       Wenova Link
 * Plugin URI:        https://github.com/Wenova-Co-LTD/wenova-link-wordpress
 * Description:       Connect your WordPress site to Wenova Link and send SMS from the admin settings screen.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WENOVA CO., LTD.
 * Author URI:        https://wenovalink.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wenova-link
 *
 * @package Wenova_Link
 */

defined( 'ABSPATH' ) || exit;

define( 'WENOVA_LINK_VERSION', '1.0.0' );
define( 'WENOVA_LINK_PLUGIN_FILE', __FILE__ );
define( 'WENOVA_LINK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WENOVA_LINK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WENOVA_LINK_API_ENDPOINT', 'https://apimicroservices.wenova.fun/sms/package' );

require_once WENOVA_LINK_PLUGIN_DIR . 'includes/class-wenova-link-options.php';
require_once WENOVA_LINK_PLUGIN_DIR . 'includes/class-wenova-link-validator.php';
require_once WENOVA_LINK_PLUGIN_DIR . 'includes/class-wenova-link-api-response.php';
require_once WENOVA_LINK_PLUGIN_DIR . 'includes/class-wenova-link-api-client.php';
require_once WENOVA_LINK_PLUGIN_DIR . 'includes/class-wenova-link-handlers.php';
require_once WENOVA_LINK_PLUGIN_DIR . 'includes/class-wenova-link-admin.php';
require_once WENOVA_LINK_PLUGIN_DIR . 'includes/class-wenova-link-plugin.php';

/**
 * Returns the main plugin instance.
 *
 * @return Wenova_Link_Plugin
 */
function wenova_link() {
	return Wenova_Link_Plugin::instance();
}

register_activation_hook( __FILE__, array( 'Wenova_Link_Plugin', 'activate' ) );

wenova_link();
