<?php
/**
 * Plugin Name:       Accueilo – AI Chatbot & Appointment Booking Assistant
 * Plugin URI:        https://accueilo.com/installation.html
 * Description:       Add the Accueilo AI assistant to your site: it answers your visitors 24/7, collects their contact details and can book appointments in your calendar.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Accueilo
 * Author URI:        https://accueilo.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       accueilo
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ACCUEILO_VERSION', '1.0.0' );
define( 'ACCUEILO_WIDGET_URL', 'https://accueilo.com/w.js' );

/**
 * Register settings.
 */
function accueilo_register_settings() {
	register_setting(
		'accueilo_settings',
		'accueilo_key',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'accueilo_sanitize_key',
			'default'           => '',
		)
	);
	register_setting(
		'accueilo_settings',
		'accueilo_credit',
		array(
			'type'              => 'boolean',
			'sanitize_callback' => 'rest_sanitize_boolean',
			'default'           => false,
		)
	);
}
add_action( 'admin_init', 'accueilo_register_settings' );

/**
 * Keep only safe characters in the assistant key.
 *
 * @param string $value Raw value.
 * @return string
 */
function accueilo_sanitize_key( $value ) {
	return preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $value );
}

/**
 * Settings page under "Settings".
 */
function accueilo_admin_menu() {
	add_options_page(
		__( 'Accueilo', 'accueilo' ),
		__( 'Accueilo', 'accueilo' ),
		'manage_options',
		'accueilo',
		'accueilo_settings_page'
	);
}
add_action( 'admin_menu', 'accueilo_admin_menu' );

/**
 * "Settings" link on the Plugins screen.
 *
 * @param array $links Existing links.
 * @return array
 */
function accueilo_action_links( $links ) {
	$url = admin_url( 'options-general.php?page=accueilo' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'accueilo' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'accueilo_action_links' );

/**
 * Settings page output.
 */
function accueilo_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$key    = get_option( 'accueilo_key', '' );
	$credit = (bool) get_option( 'accueilo_credit', false );
	$trial  = 'https://accueilo.com/essai.html?src=wordpress';
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Accueilo – your online receptionist', 'accueilo' ); ?></h1>
		<p style="font-size:15px;max-width:720px">
			<?php esc_html_e( 'Visitors write to you in the evening, at weekends or while you are busy… and leave if nobody answers. Accueilo answers them instantly, 24/7, sends you their details by email and, with the Appointments plan, books the appointment directly in your calendar.', 'accueilo' ); ?>
		</p>

		<?php if ( '' === $key ) : ?>
			<div class="notice notice-info inline" style="padding:12px 14px;max-width:720px">
				<p><strong><?php esc_html_e( 'No assistant yet?', 'accueilo' ); ?></strong>
				<?php esc_html_e( 'Start your 14-day free trial (no credit card). We prepare your assistant from your website and email you your personal key.', 'accueilo' ); ?></p>
				<p><a class="button button-primary" href="<?php echo esc_url( $trial ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Start my free trial', 'accueilo' ); ?></a></p>
			</div>
		<?php else : ?>
			<div class="notice notice-success inline" style="padding:12px 14px;max-width:720px">
				<p><?php esc_html_e( 'Your assistant is active: the chat bubble appears at the bottom right of every page of your site.', 'accueilo' ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'accueilo_settings' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="accueilo_key"><?php esc_html_e( 'Assistant key', 'accueilo' ); ?></label></th>
					<td>
						<input name="accueilo_key" id="accueilo_key" type="text" class="regular-text" value="<?php echo esc_attr( $key ); ?>" placeholder="<?php echo esc_attr__( 'e.g. my-bakery', 'accueilo' ); ?>" />
						<p class="description"><?php esc_html_e( 'The key from your Accueilo welcome email (the data-key value).', 'accueilo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Credit link', 'accueilo' ); ?></th>
					<td>
						<label><input name="accueilo_credit" type="checkbox" value="1" <?php checked( $credit ); ?> />
						<?php esc_html_e( 'Show a small "Powered by Accueilo" link under the chat (optional).', 'accueilo' ); ?></label>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<p><?php esc_html_e( 'Questions? Write to us at contact@accueilo.com – reply within 24 business hours.', 'accueilo' ); ?></p>
	</div>
	<?php
}

/**
 * Load the assistant on the public site when a key is set.
 */
function accueilo_enqueue_widget() {
	if ( is_admin() ) {
		return;
	}
	$key = get_option( 'accueilo_key', '' );
	if ( '' === $key ) {
		return;
	}
	wp_enqueue_script( 'accueilo-widget', ACCUEILO_WIDGET_URL, array(), ACCUEILO_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'accueilo_enqueue_widget' );

/**
 * Add the key and credit choice to the widget script tag.
 *
 * @param string $tag    Script tag.
 * @param string $handle Handle.
 * @return string
 */
function accueilo_script_tag( $tag, $handle ) {
	if ( 'accueilo-widget' !== $handle ) {
		return $tag;
	}
	$key    = get_option( 'accueilo_key', '' );
	$credit = get_option( 'accueilo_credit', false ) ? '1' : '0';
	$attrs  = ' data-key="' . esc_attr( $key ) . '" data-credit="' . esc_attr( $credit ) . '" defer';
	return str_replace( ' src=', $attrs . ' src=', $tag );
}
add_filter( 'script_loader_tag', 'accueilo_script_tag', 10, 2 );

/**
 * Reminder on the dashboard until a key is entered.
 */
function accueilo_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) || '' !== get_option( 'accueilo_key', '' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && 'settings_page_accueilo' === $screen->id ) {
		return;
	}
	$url = admin_url( 'options-general.php?page=accueilo' );
	echo '<div class="notice notice-info is-dismissible"><p>' . esc_html__( 'Accueilo is installed. Add your assistant key to show the chat on your site.', 'accueilo' ) . ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Open settings', 'accueilo' ) . '</a></p></div>';
}
add_action( 'admin_notices', 'accueilo_admin_notice' );
