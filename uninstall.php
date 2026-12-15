<?php
/**
 * Uninstall cleanup for Wenova Link.
 *
 * Removes only this plugin's options and related transients.
 * Does not call the Wenova Link API.
 *
 * @package Wenova_Link
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once dirname( __FILE__ ) . '/includes/class-wenova-link-options.php';

Wenova_Link_Options::uninstall();
