<?php
/**
 * The settings screen, at Settings > Holiday Snow.
 *
 * The screen is a React app in src/settings.js, which reads and saves the setting through
 * the REST API.
 *
 * @package a8csp-holiday-snow
 */

namespace A8C\SpecialProjects\HolidaySnow;

defined( 'ABSPATH' ) || exit;

// The settings screen's slug.
const SETTINGS_PAGE = 'a8csp-holiday-snow';

add_action( 'admin_menu', __NAMESPACE__ . '\add_settings_page' );
add_filter( 'plugin_action_links_' . plugin_basename( PLUGIN_FILE ), __NAMESPACE__ . '\add_settings_link' );

/**
 * Add the screen to the Settings menu, and load its script only there.
 *
 * @return void
 */
function add_settings_page(): void {
	$hook = add_options_page(
		__( 'Holiday Snow', 'a8csp-holiday-snow' ),
		__( 'Holiday Snow', 'a8csp-holiday-snow' ),
		'manage_options',
		SETTINGS_PAGE,
		__NAMESPACE__ . '\render_settings_page'
	);

	if ( false !== $hook ) {
		add_action( 'admin_print_scripts-' . $hook, __NAMESPACE__ . '\enqueue_settings_assets' );
	}
}

/**
 * Add a Settings link to the plugin's row on the Plugins screen.
 *
 * @param string[] $links The plugin's action links.
 * @return string[]
 */
function add_settings_link( array $links ): array {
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
function enqueue_settings_assets(): void {
	$asset = require dirname( PLUGIN_FILE ) . '/build/settings.asset.php';

	wp_enqueue_style(
		'a8csp-holiday-snow-settings',
		plugins_url( 'build/settings.css', PLUGIN_FILE ),
		array( 'wp-components' ),
		$asset['version']
	);
	wp_style_add_data( 'a8csp-holiday-snow-settings', 'rtl', 'replace' );

	wp_enqueue_script(
		'a8csp-holiday-snow-settings',
		plugins_url( 'build/settings.js', PLUGIN_FILE ),
		$asset['dependencies'],
		$asset['version'],
		array( 'in_footer' => true )
	);
	wp_set_script_translations( 'a8csp-holiday-snow-settings', 'a8csp-holiday-snow' );

	// The script takes the option name, defaults and limits from here, so they are set in one place.
	wp_add_inline_script(
		'a8csp-holiday-snow-settings',
		'window.a8cspHolidaySnowSettings = ' . encode_json(
			array(
				'option'     => OPTION,
				'defaults'   => get_defaults(),
				'limits'     => get_limits(),
				'presets'    => get_presets(),
				'hasWoo'     => class_exists( 'WooCommerce' ),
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
function render_settings_page(): void {
	?>
	<div class="wrap">
		<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
		<div id="a8csp-holiday-snow-settings"></div>
	</div>
	<?php
}
