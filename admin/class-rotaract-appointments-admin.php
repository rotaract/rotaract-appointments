<?php
/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://github.com/rotaract/rotaract-appointments
 * @since      1.0.0
 *
 * @package    Rotaract_Appointments
 * @subpackage Rotaract_Appointments/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @since      1.0.0
 * @package    Rotaract_Appointments
 * @subpackage Rotaract_Appointments/admin
 * @author     Ressort IT-Entwicklung - Rotaract Deutschland <it-entwicklung@rotaract.de>
 */
class Rotaract_Appointments_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $rotaract_appointments    The ID of this plugin.
	 */
	private string $rotaract_appointments;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private string $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @param    string $rotaract_appointments The name of this plugin.
	 * @param    string $version     The version of this plugin.
	 * @since    1.0.0
	 */
	public function __construct( string $rotaract_appointments, string $version ) {

		$this->rotaract_appointments = $rotaract_appointments;
		$this->version               = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles(): void {

		wp_enqueue_style( '$this->rotaract_appointments', plugins_url( 'css/admin.css', __FILE__ ), array(), $this->version );
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts(): void {

		wp_enqueue_script( $this->rotaract_appointments, plugins_url( 'js/settings.js', __FILE__ ), array(), $this->version, true );
	}

	/**
	 * Returns the full include path for a partial.
	 *
	 * @param string $filename Name of the file to be included.
	 *
	 * @return string Path for include statement.
	 */
	private function get_partial( string $filename ): string {

		return plugin_dir_path( __FILE__ ) . 'partials/' . $filename;
	}

	/**
	 * Adds setting fields for this plugin.
	 */
	public function admin_init(): void {

		// Register our settings.

		// Dismiss if no aurora URL has been set.
		if ( defined( 'ROTARACT_AURORA_URL' ) ) {
			register_setting(
				'rotaract_appointments',
				'rotaract_appointment_owners',
				array(
					'type'              => 'array',
					'default'           => array(),
					'sanitize_callback' => array( $this, 'sanitize_rotaract_appointment_owners' ),
				)
			);
		}

		register_setting(
			'rotaract_appointments',
			'rotaract_appointment_ics',
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( $this, 'sanitize_rotaract_appointment_ics' ),
			)
		);

		add_settings_section(
			'rotaract_appointment_settings',
			__( 'Rotaract Events', 'rotaract-appointments' ),
			array( $this, 'rotaract_appointment_section' ),
			'rotaract'
		);

		// Dismiss if no aurora URL has been set.
		if ( defined( 'ROTARACT_AURORA_URL' ) ) {
			add_settings_field(
				'rotaract_appointment_owners',
				__( 'Owners', 'rotaract-appointments' ),
				array( $this, 'appointment_owners_field' ),
				'rotaract',
				'rotaract_appointment_settings',
				array(
					'label_for' => 'rotaract_appointment_owners',
					'class'     => 'appointment_owners',
				)
			);
		}

		add_settings_field(
			'rotaract_appointment_ics',
			__( 'External Calendar (ics)', 'rotaract-appointments' ),
			array( $this, 'appointment_ics_field' ),
			'rotaract',
			'rotaract_appointment_settings',
			array(
				'label_for' => 'rotaract_appointment_ics',
				'class'     => 'appointment_ics',
			)
		);

		add_settings_field(
			'rotaract_appointment_shortcode_manual',
			__( 'Manual', 'rotaract-appointments' ),
			array( $this, 'appointment_owners_shortcode_manual' ),
			'rotaract',
			'rotaract_appointment_settings'
		);
	}

	/**
	 * Adds setting menu and submenu page for this plugin.
	 */
	public function admin_menu(): void {
		if ( empty( $GLOBALS['admin_page_hooks']['rotaract'] ) ) {

			add_menu_page(
				'Rotaract',
				'Rotaract',
				'manage_options',
				'rotaract',
				array( $this, 'rotaract_settings_html' ),
				plugins_url( 'images/wheel.svg', __DIR__ ),
			);

		}
	}

	/**
	 * Builds the HTML for the appointments submenu page.
	 */
	public function rotaract_settings_html(): void {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Add error/update messages.

		// Check if the user has submitted the settings.
		// WordPress will add the "settings-updated" $_GET parameter to the URL.
		if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore
			// Add settings saved message with the class of "updated".
			add_settings_error( 'rotaract_messages', 'rotaract_message', __( 'Settings Saved', 'rotaract-appointments' ), 'updated' );
		}

		// Show error/update messages.
		settings_errors( 'rotaract_messages' );

		include $this->get_partial( 'page-rotaract-settings.php' );
	}

	/**
	 * Builds select tag containing grouped appointment options.
	 *
	 * @return array
	 */
	private function get_palette(): array {
		return array(
			'#d41367' => __( 'Cranberry', 'rotaract-appointments' ),
			'#0050a2' => __( 'Azure', 'rotaract-appointments' ),
			'#0c3c7c' => __( 'Royal Blue', 'rotaract-appointments' ),
			'#019fcb' => __( 'Sky Blue', 'rotaract-appointments' ),
			'#f7a81b' => __( 'Gold', 'rotaract-appointments' ),
			'#ff7600' => __( 'Orange', 'rotaract-appointments' ),
			'#872175' => __( 'Violet', 'rotaract-appointments' ),
			'#018d8d' => __( 'Turquoise', 'rotaract-appointments' ),
		);
	}

	/**
	 * Developers section callback function.
	 *
	 * @param array $args  The settings array, defining title, id, callback.
	 */
	public function rotaract_appointment_section( array $args ): void { // phpcs:ignore

		include $this->get_partial( 'section-rotaract-appointments.php' );
	}

	/**
	 * Builds select tag containing grouped appointment owners options.
	 *
	 * @param array $args  The settings array, defining ...
	 */
	public function appointment_owners_field( array $args ): void { // phpcs:ignore
		// Dismiss if no aurora URL has been set.
		if ( ! defined( 'ROTARACT_AURORA_URL' ) ) {
			return;
		}

		// Get the value of the setting we've registered with register_setting().
		$selected_owners = get_option( 'rotaract_appointment_owners' );
		$selected_owners = is_array( $selected_owners ) ? $selected_owners : array();
		$orgs            = $this->aurora_get_orgs();

		include $this->get_partial( 'field-appointment-owners.php' );
	}

	/**
	 * Receive possible event owners from aurora.
	 *
	 * @since  5.0.0
	 * @return array of organizations
	 */
	public function aurora_get_orgs(): array|object {
		if ( ! defined( 'ROTARACT_AURORA_URL' ) ) {
			return array();
		}

		$res  = wp_remote_get(
			ROTARACT_AURORA_URL . '/calendars/hosts',
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
				),
			)
		);
		$orgs = json_decode( wp_remote_retrieve_body( $res ) );

		return is_array( $orgs ) || is_object( $orgs ) ? $orgs : array();
	}


	/**
	 * Builds select tag containing grouped appointment options.
	 *
	 * @param bool        $is_prototype Flag for identifying create/update.
	 * @param int         $index Index of the parameter.
	 * @param string|null $owner_name The owner's name.
	 * @param string|null $owner_slug The owner's slug.
	 * @param string|null $owner_type The owner's type.
	 * @param string|null $owner_color Selected color.
	 */
	private function print_appointment_owners_line( bool $is_prototype, int $index = -1, ?string $owner_name = null, ?string $owner_slug = null, ?string $owner_type = null, ?string $owner_color = null ): void { // phpcs:ignore
		$color_palette = $this->get_palette();

		include $this->get_partial( 'field-appointment-owner.php' );
	}

	/**
	 * Builds select tag containing grouped appointment ics options.
	 *
	 * @param array $args  The settings array, defining ...
	 */
	public function appointment_ics_field( array $args ): void { // phpcs:ignore
		// Get the value of the setting we've registered with register_setting().
		$ics_feeds = get_option( 'rotaract_appointment_ics' );
		$ics_feeds = is_array( $ics_feeds ) ? $ics_feeds : array();

		include $this->get_partial( 'field-ics.php' );
	}

	/**
	 * Builds select tag containing grouped appointment options.
	 *
	 * @param bool        $is_new True if this intends to be a new owner.
	 * @param int         $index Index of the parameter.
	 * @param string|null $feed_name The owner's name.
	 * @param string|null $feed_url The ICS URL.
	 * @param string|null $feed_color Selected color.
	 */
	private function print_ics_line( bool $is_new, int $index, ?string $feed_name = null, ?string $feed_url = null, ?string $feed_color = null ): void { // phpcs:ignore
		$color_palette = $this->get_palette();

		include $this->get_partial( 'field-ics-line.php' );
	}

	/**
	 * Builds select tag containing grouped appointment options.
	 *
	 * @param mixed $input The POST data of the request on saving.
	 * @return array
	 */
	public function sanitize_rotaract_appointment_owners( mixed $input ): array {
		if ( null !== $input && ! is_array( $input ) ) {
			return $this->keep_saved( 'rotaract_appointment_owners' );
		}

		$new_input = array();
		// Re-indexing the array.
		foreach ( $input ?? array() as $owner ) {
			$owner = $this->string_fields( $owner );
			$name  = sanitize_text_field( $owner['name'] ?? '' );
			$type  = sanitize_text_field( $owner['type'] ?? '' );
			$slug  = sanitize_text_field( $owner['slug'] ?? '' );
			$color = sanitize_hex_color( $owner['color'] ?? '' );
			if ( empty( $name ) || empty( $type ) || empty( $slug ) || empty( $color ) ) {
				// The form always submits an empty prototype row; its color is preselected.
				$entered = implode( '', array( $owner['name'] ?? '', $owner['type'] ?? '', $owner['slug'] ?? '' ) );
				if ( '' !== $entered ) {
					/* translators: %s: name of the owner */
					$this->warn( sprintf( __( 'Owner "%s" was not saved because it is incomplete.', 'rotaract-appointments' ), $name ) );
				}
				continue;
			}
			$new_input[] = array(
				'name'  => $name,
				'type'  => $type,
				'slug'  => $slug,
				'color' => $color,
			);
		}
		return array_values( $new_input );
	}

	/**
	 * Builds select tag containing grouped appointment options.
	 *
	 * @param mixed $input The POST data of the request on saving.
	 * @return array
	 */
	public function sanitize_rotaract_appointment_ics( mixed $input ): array {
		if ( null !== $input && ! is_array( $input ) ) {
			return $this->keep_saved( 'rotaract_appointment_ics' );
		}

		$new_input = array();
		// Re-indexing the array.
		foreach ( $input ?? array() as $feed ) {
			$feed  = $this->string_fields( $feed );
			$name  = sanitize_text_field( $feed['name'] ?? '' );
			$url   = esc_url_raw( trim( $feed['url'] ?? '' ), array( 'http', 'https' ) );
			$color = sanitize_hex_color( $feed['color'] ?? '' );
			if ( empty( $name ) || empty( $url ) || empty( $color ) ) {
				$entered = trim( ( $feed['name'] ?? '' ) . ( $feed['url'] ?? '' ) );
				if ( '' !== $entered ) {
					/* translators: %s: name or URL of the calendar feed */
					$this->warn( sprintf( __( 'Calendar feed "%s" was not saved: it needs a name, an http(s) URL and a color.', 'rotaract-appointments' ), $name ? $name : $url ) );
				}
				continue;
			}
			// Feeds are looked up by name, so names have to be unique.
			$unique = $name;
			$taken  = array_column( $new_input, 'name' );
			$i      = 1;
			while ( in_array( $unique, $taken, true ) ) {
				$unique = "$name (" . ( ++$i ) . ')';
			}
			if ( $unique !== $name ) {
				/* translators: 1: entered feed name, 2: saved feed name */
				$this->warn( sprintf( __( 'Calendar feed "%1$s" was saved as "%2$s" because names must be unique.', 'rotaract-appointments' ), $name, $unique ) );
			}
			$new_input[] = array(
				'name'  => $unique,
				'url'   => $url,
				'color' => $color,
			);
		}
		return array_values( $new_input );
	}

	/**
	 * Keeps only the string fields of a submitted row.
	 *
	 * @param mixed $row Submitted row.
	 * @return array
	 */
	private function string_fields( mixed $row ): array {
		return is_array( $row ) ? array_filter( $row, 'is_string' ) : array();
	}

	/**
	 * Saved value of an option, used when the submitted value is unusable.
	 *
	 * @param string $option Option name.
	 * @return array
	 */
	private function keep_saved( string $option ): array {
		$saved = get_option( $option );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Shows a warning on the settings page.
	 *
	 * @param string $message Plain text.
	 */
	private function warn( string $message ): void {
		add_settings_error( 'rotaract_messages', 'rotaract_message', esc_html( $message ), 'warning' );
	}

	/**
	 * Builds manual text that tells user how to add and customize the shortcode.
	 *
	 * @param array $args  The settings array, defining ...
	 */
	public function appointment_owners_shortcode_manual( array $args ): void { // phpcs:ignore

		include $this->get_partial( 'field-shortcode-manual.php' );
	}
}
