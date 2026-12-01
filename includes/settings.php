<?php
/**
 * The setting, and the screen it is edited on (Settings > Holiday Snow).
 *
 * The screen is a React app in src/settings.js, which reads and saves the setting through
 * the REST API.
 *
 * @package a8csp-holiday-snow
 */

namespace A8CSP\Holiday_Snow;

defined( 'ABSPATH' ) || exit;

// The settings screen's slug.
const SETTINGS_PAGE = 'a8csp-holiday-snow';

// On init, not admin_init: the REST API needs the setting registered too.
add_action( 'init', __NAMESPACE__ . '\register_settings' );
add_action( 'admin_menu', __NAMESPACE__ . '\add_settings_page' );
add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/a8csp-holiday-snow.php' ), __NAMESPACE__ . '\add_settings_link' );

/**
 * Register the setting, with a schema so the REST API can check what is saved.
 *
 * @return void
 */
function register_settings() {
	$properties = array();
	foreach ( get_choices() as $key => $choices ) {
		$properties[ $key ] = array(
			'type' => 'string',
			'enum' => $choices,
		);
	}
	foreach ( get_limits() as $key => $limits ) {
		$properties[ $key ] = array(
			'type'    => 'speed' === $key ? 'integer' : 'number',
			'minimum' => $limits[0],
			'maximum' => $limits[1],
		);
	}

	register_setting(
		'a8csp_holiday_snow',
		OPTION,
		array(
			'type'              => 'object',
			'sanitize_callback' => __NAMESPACE__ . '\sanitize_settings',
			'default'           => get_defaults(),
			'show_in_rest'      => array(
				'schema' => array(
					'type'                 => 'object',
					'properties'           => $properties,
					'additionalProperties' => false,
				),
			),
		)
	);
}

/**
 * Clean the settings before they are saved.
 *
 * @param mixed $input The submitted settings.
 * @return array<string, mixed>
 */
function sanitize_settings( $input ) {
	$clean = get_defaults();

	if ( ! is_array( $input ) ) {
		return $clean;
	}

	foreach ( get_choices() as $key => $choices ) {
		if ( isset( $input[ $key ] ) && in_array( $input[ $key ], $choices, true ) ) {
			$clean[ $key ] = $input[ $key ];
		}
	}

	foreach ( array_keys( get_limits() ) as $key ) {
		$clean[ $key ] = clamp_number( isset( $input[ $key ] ) ? $input[ $key ] : null, $key );
	}
	$clean['speed'] = (int) round( $clean['speed'] );

	return $clean;
}

/**
 * Add the screen to the Settings menu, and load its script only there.
 *
 * @return void
 */
function add_settings_page() {
	$hook = add_options_page(
		__( 'Holiday Snow', 'a8csp-holiday-snow' ),
		__( 'Holiday Snow', 'a8csp-holiday-snow' ),
		'manage_options',
		SETTINGS_PAGE,
		__NAMESPACE__ . '\render_settings_page'
	);

	if ( $hook ) {
		add_action( 'admin_print_scripts-' . $hook, __NAMESPACE__ . '\enqueue_settings_assets' );
	}
}

/**
 * Add a Settings link to the plugin's row on the Plugins screen.
 *
 * @param string[] $links The plugin's action links.
 * @return string[]
 */
function add_settings_link( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'options-general.php?page=' . SETTINGS_PAGE ) ),
			esc_html__( 'Settings', 'a8csp-holiday-snow' )
		)
	);

	return $links;
}

/**
 * Enqueue the settings screen's script and stylesheet.
 *
 * @return void
 */
function enqueue_settings_assets() {
	$plugin_file = dirname( __DIR__ ) . '/a8csp-holiday-snow.php';
	$asset       = require dirname( __DIR__ ) . '/build/settings.asset.php';

	wp_enqueue_style(
		'a8csp-holiday-snow-settings',
		plugins_url( 'build/settings.css', $plugin_file ),
		array( 'wp-components' ),
		$asset['version']
	);
	wp_style_add_data( 'a8csp-holiday-snow-settings', 'rtl', 'replace' );

	wp_enqueue_script(
		'a8csp-holiday-snow-settings',
		plugins_url( 'build/settings.js', $plugin_file ),
		$asset['dependencies'],
		$asset['version'],
		array( 'in_footer' => true )
	);
	wp_set_script_translations( 'a8csp-holiday-snow-settings', 'a8csp-holiday-snow' );

	// The script takes the option name, defaults and limits from here, so they are set in one place.
	wp_add_inline_script(
		'a8csp-holiday-snow-settings',
		'window.a8cspHolidaySnowSettings = ' . wp_json_encode(
			array(
				'option'     => OPTION,
				'defaults'   => get_defaults(),
				'limits'     => get_limits(),
				'previewUrl' => add_query_arg( 'a8csp_holiday_snow_preview', wp_create_nonce( 'a8csp_holiday_snow_preview' ), home_url( '/' ) ),
			)
		) . ';',
		'before'
	);
}

/**
 * Print the element the settings screen is drawn in.
 *
 * @return void
 */
function render_settings_page() {
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<div id="a8csp-holiday-snow-settings"></div>
	</div>
	<?php
}
