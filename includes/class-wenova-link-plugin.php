<?php
/**
 * Main plugin bootstrap.
 *
 * @package Wenova_Link
 */

defined( 'ABSPATH' ) || exit;

/**
 * Coordinates admin UI and request handlers.
 */
class Wenova_Link_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Wenova_Link_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Admin controller.
	 *
	 * @var Wenova_Link_Admin
	 */
	private $admin;

	/**
	 * Request handlers.
	 *
	 * @var Wenova_Link_Handlers
	 */
	private $handlers;

	/**
	 * Returns the shared plugin instance.
	 *
	 * @return Wenova_Link_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Hooks WordPress actions.
	 */
	private function __construct() {
		$this->admin    = new Wenova_Link_Admin();
		$this->handlers = new Wenova_Link_Handlers();

		add_action( 'admin_menu', array( $this->admin, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this->admin, 'enqueue_assets' ) );
		add_action( 'admin_init', array( $this->handlers, 'handle_requests' ) );
		add_action( 'admin_notices', array( $this->admin, 'render_notices' ) );
	}

	/**
	 * Creates empty options on activate. Does not call the API or send SMS.
	 *
	 * @return void
	 */
	public static function activate() {
		Wenova_Link_Options::ensure_defaults();
	}
}
