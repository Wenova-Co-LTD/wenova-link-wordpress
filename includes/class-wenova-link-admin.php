<?php
/**
 * Admin settings UI.
 *
 * @package Wenova_Link
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Settings → Wenova Link screen.
 */
class Wenova_Link_Admin {

	/**
	 * Settings page hook suffix.
	 *
	 * @var string
	 */
	private $hook_suffix = '';

	/**
	 * Adds the settings submenu.
	 *
	 * @return void
	 */
	public function register_menu() {
		$this->hook_suffix = add_options_page(
			__( 'Wenova Link', 'wenova-link' ),
			__( 'Wenova Link', 'wenova-link' ),
			'manage_options',
			'wenova-link',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueues CSS/JS only on this plugin's settings page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'wenova-link-admin',
			WENOVA_LINK_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			WENOVA_LINK_VERSION
		);

		wp_enqueue_script(
			'wenova-link-admin',
			WENOVA_LINK_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			WENOVA_LINK_VERSION,
			true
		);

		wp_localize_script(
			'wenova-link-admin',
			'wenovaLinkAdmin',
			array(
				'sendingLabel'      => __( 'Sending…', 'wenova-link' ),
				'configured'        => Wenova_Link_Options::is_configured(),
				'removeKeyConfirm'  => __( 'Remove the saved API Key from this site?', 'wenova-link' ),
			)
		);
	}

	/**
	 * Renders flashed admin notices.
	 *
	 * @return void
	 */
	public function render_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'settings_page_wenova-link' !== $screen->id ) {
			return;
		}

		$notice = Wenova_Link_Options::consume_notice();
		if ( null === $notice ) {
			return;
		}

		$class = 'notice notice-info is-dismissible';
		if ( 'success' === $notice['type'] ) {
			$class = 'notice notice-success is-dismissible';
		} elseif ( 'error' === $notice['type'] ) {
			$class = 'notice notice-error is-dismissible';
		} elseif ( 'warning' === $notice['type'] ) {
			$class = 'notice notice-warning is-dismissible';
		}

		printf(
			'<div class="%1$s"><p>%2$s</p></div>',
			esc_attr( $class ),
			esc_html( $notice['message'] )
		);
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'wenova-link' ) );
		}

		Wenova_Link_Options::ensure_defaults();

		$has_token   = Wenova_Link_Options::has_api_token();
		$sender_id   = Wenova_Link_Options::get_sender_id();
		$configured  = Wenova_Link_Options::is_configured();
		$request_id = function_exists( 'wp_generate_uuid4' )
			? wp_generate_uuid4()
			: preg_replace( '/[^A-Za-z0-9_-]/', '', uniqid( 'wl_', true ) );
		?>
		<div class="wrap wenova-link-wrap">
			<h1><?php echo esc_html__( 'Wenova Link', 'wenova-link' ); ?></h1>
			<p class="description">
				<?php echo esc_html__( 'Connect your Wenova Link account and send a real SMS. The plugin stores your credentials on this site and calls Wenova Link from the server.', 'wenova-link' ); ?>
			</p>

			<div class="wenova-link-panel">
				<h2><?php echo esc_html__( 'Connection Settings', 'wenova-link' ); ?></h2>

				<?php if ( $has_token ) : ?>
					<div class="notice notice-info inline">
						<p><?php echo esc_html__( 'An API Key is saved. Leave the key field blank to keep the existing key. Saving settings does not verify that the key works.', 'wenova-link' ); ?></p>
					</div>
				<?php else : ?>
					<div class="notice notice-warning inline">
						<p><?php echo esc_html__( 'No API Key is saved yet.', 'wenova-link' ); ?></p>
					</div>
				<?php endif; ?>

				<form method="post" action="" class="wenova-link-form" autocomplete="off">
					<?php wp_nonce_field( 'wenova_link_save_settings', 'wenova_link_nonce' ); ?>
					<input type="hidden" name="wenova_link_action" value="save_settings" />

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="wenova_link_api_token"><?php echo esc_html__( 'API Key / Token', 'wenova-link' ); ?></label>
							</th>
							<td>
								<input
									type="password"
									class="regular-text"
									name="wenova_link_api_token"
									id="wenova_link_api_token"
									value=""
									autocomplete="new-password"
									spellcheck="false"
								/>
								<p class="description">
									<?php
									echo $has_token
										? esc_html__( 'Leave blank to keep the saved key. Enter a new value only when replacing it.', 'wenova-link' )
										: esc_html__( 'Paste the token from your Wenova Link dashboard.', 'wenova-link' );
									?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="wenova_link_sender_id"><?php echo esc_html__( 'Sender ID', 'wenova-link' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									class="regular-text"
									name="wenova_link_sender_id"
									id="wenova_link_sender_id"
									value="<?php echo esc_attr( $sender_id ); ?>"
									autocomplete="off"
									required
								/>
								<p class="description">
									<?php echo esc_html__( 'Use the Sender ID approved for your Wenova Link account. Example values such as WNV-OTP are only samples and may not work for every account.', 'wenova-link' ); ?>
								</p>
							</td>
						</tr>
					</table>

					<?php submit_button( __( 'Save Settings', 'wenova-link' ), 'primary', 'wenova_link_save', false ); ?>
				</form>

				<?php if ( $has_token ) : ?>
					<form method="post" action="" class="wenova-link-remove-key-form" data-wenova-confirm-remove="1">
						<?php wp_nonce_field( 'wenova_link_remove_api_key', 'wenova_link_nonce' ); ?>
						<input type="hidden" name="wenova_link_action" value="remove_api_key" />
						<?php submit_button( __( 'Remove API Key', 'wenova-link' ), 'delete', 'wenova_link_remove_key', false ); ?>
					</form>
				<?php endif; ?>
			</div>

			<div class="wenova-link-panel">
				<h2><?php echo esc_html__( 'Send SMS', 'wenova-link' ); ?></h2>

				<p class="wenova-link-warning" role="status">
					<?php echo esc_html__( 'This sends a real SMS and uses your Wenova Link package.', 'wenova-link' ); ?>
				</p>

				<?php if ( ! $configured ) : ?>
					<div class="notice notice-warning inline">
						<p><?php echo esc_html__( 'Save both an API Key / Token and a Sender ID before sending.', 'wenova-link' ); ?></p>
					</div>
				<?php endif; ?>

				<form method="post" action="" class="wenova-link-form wenova-link-send-form" data-wenova-send-form="1" autocomplete="off">
					<?php wp_nonce_field( 'wenova_link_send_sms', 'wenova_link_nonce' ); ?>
					<input type="hidden" name="wenova_link_action" value="send_sms" />
					<input type="hidden" name="wenova_link_request_id" value="<?php echo esc_attr( $request_id ); ?>" />

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row">
								<label for="wenova_link_phone_number"><?php echo esc_html__( 'Recipient phone number', 'wenova-link' ); ?></label>
							</th>
							<td>
								<input
									type="text"
									class="regular-text"
									name="wenova_link_phone_number"
									id="wenova_link_phone_number"
									value=""
									inputmode="numeric"
									pattern="20[0-9]{8}"
									placeholder="2012345678"
									<?php disabled( ! $configured ); ?>
									required
								/>
								<p class="description">
									<?php echo esc_html__( 'Example: 2012345678 (10 digits starting with 20).', 'wenova-link' ); ?>
								</p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="wenova_link_message"><?php echo esc_html__( 'Message', 'wenova-link' ); ?></label>
							</th>
							<td>
								<textarea
									class="large-text"
									name="wenova_link_message"
									id="wenova_link_message"
									rows="5"
									maxlength="500"
									<?php disabled( ! $configured ); ?>
									required
								></textarea>
								<p class="description">
									<?php echo esc_html__( 'Lao, Thai, and English text are supported. Maximum 500 characters. Links are not allowed.', 'wenova-link' ); ?>
								</p>
							</td>
						</tr>
					</table>

					<?php
					$send_button_attrs = array(
						'id' => 'wenova_link_send_button',
					);
					if ( ! $configured ) {
						$send_button_attrs['disabled'] = 'disabled';
					}
					submit_button(
						__( 'Send SMS', 'wenova-link' ),
						'primary',
						'wenova_link_send',
						false,
						$send_button_attrs
					);
					?>
					<span class="wenova-link-send-status" aria-live="polite"></span>
				</form>
			</div>
		</div>
		<?php
	}
}
