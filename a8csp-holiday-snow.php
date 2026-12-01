<?php
/**
 * Plugin Name: Holiday Snow
 * Description: Interactive snow for the holiday season: flakes the pointer can stir, and a drift that builds along the bottom of the screen.
 * Version: 1.0.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: WordPress Special Projects
 * Author URI: https://wpspecialprojects.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: a8csp-holiday-snow
 *
 * The season logic and the CSS fallback come from the Holiday Snow feature in Jetpack
 * (Automattic/jetpack, projects/packages/jetpack-mu-wpcom).
 *
 * @package a8csp-holiday-snow
 */

namespace A8CSP\Holiday_Snow;

defined( 'ABSPATH' ) || exit;

// The one option the settings are saved in.
const OPTION = 'a8csp_holiday_snow';

// Priority 11: after Jetpack's own Holiday Snow has enqueued its stylesheet, so it can be removed.
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets', 11 );
add_action( 'wp_footer', __NAMESPACE__ . '\print_markup' );
add_filter( 'show_admin_bar', __NAMESPACE__ . '\hide_admin_bar_in_preview' );

require_once __DIR__ . '/includes/settings.php';

/**
 * Get the settings a site starts with.
 *
 * @return array<string, mixed>
 */
function get_defaults() {
	return array(
		'show'        => 'season',
		'hemisphere'  => 'auto',
		'speed'       => 9,
		'flakes'      => 1.0,
		'drift_depth' => 1.0,
		'drift_speed' => 1.0,
		'turbulence'  => 1.0,
	);
}

/**
 * Get the values allowed for each setting that is picked from a list.
 *
 * @return array<string, string[]>
 */
function get_choices() {
	return array(
		'show'       => array( 'season', 'always', 'never' ),
		'hemisphere' => array( 'auto', 'north', 'south' ),
	);
}

/**
 * Get the lowest and highest value allowed for each numeric setting.
 *
 * @return array<string, array{0: float|int, 1: float|int}>
 */
function get_limits() {
	return array(
		'speed'       => array( 1, 20 ),
		'flakes'      => array( 0.1, 3 ),
		'drift_depth' => array( 0, 4 ),
		'drift_speed' => array( 0, 10 ),
		'turbulence'  => array( 0, 3 ),
	);
}

/**
 * Get the saved settings, with the defaults for anything not saved.
 *
 * @return array<string, mixed>
 */
function get_saved_settings() {
	$defaults = get_defaults();
	$saved    = get_option( OPTION, array() );

	return is_array( $saved ) ? array_merge( $defaults, array_intersect_key( $saved, $defaults ) ) : $defaults;
}

/**
 * Keep a numeric setting inside its limits. Anything that is not a number becomes the default.
 *
 * @param mixed  $value The value to check.
 * @param string $key   Which numeric setting it is.
 * @return float
 */
function clamp_number( $value, $key ) {
	$limits = get_limits()[ $key ];

	if ( ! is_numeric( $value ) ) {
		return (float) get_defaults()[ $key ];
	}

	return (float) min( $limits[1], max( $limits[0], (float) $value ) );
}

/**
 * Work out which hemisphere the site is in, from the setting or else its timezone.
 *
 * Only named timezones (such as "Europe/Budapest") carry a location. A UTC offset does not,
 * so those sites count as northern unless the setting or the filter says otherwise.
 *
 * @return string 'north' or 'south'.
 */
function get_hemisphere() {
	$hemisphere = get_saved_settings()['hemisphere'];

	if ( 'north' !== $hemisphere && 'south' !== $hemisphere ) {
		$location   = wp_timezone()->getLocation();
		$hemisphere = $location && isset( $location['latitude'] ) && (float) $location['latitude'] < 0 ? 'south' : 'north';
	}

	/**
	 * Filter the hemisphere the site is in, which decides when its snow season is.
	 *
	 * @param string $hemisphere 'north' or 'south'.
	 */
	$hemisphere = apply_filters( 'a8csp_holiday_snow_hemisphere', $hemisphere );

	return 'south' === $hemisphere ? 'south' : 'north';
}

/**
 * Check whether today is in the snow season.
 *
 * Northern hemisphere: 1 December to 6 January. Southern hemisphere: 1 June to 6 July.
 *
 * @return bool
 */
function is_snow_season() {
	$today = time();

	if ( 'south' === get_hemisphere() ) {
		return $today >= mktime( 0, 0, 0, 6, 1 ) && $today < mktime( 0, 0, 0, 7, 7 );
	}

	// The northern season runs over the new year, so either end of the year counts.
	return $today >= mktime( 0, 0, 0, 12, 1 ) || $today < mktime( 0, 0, 0, 1, 7 );
}

/**
 * Check whether this page view is the preview on the settings screen.
 *
 * @return bool
 */
function is_preview() {
	static $is_preview = null;

	if ( null === $is_preview ) {
		$nonce      = isset( $_GET['a8csp_holiday_snow_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['a8csp_holiday_snow_preview'] ) ) : '';
		$is_preview = $nonce && current_user_can( 'manage_options' ) && wp_verify_nonce( $nonce, 'a8csp_holiday_snow_preview' );
	}

	return $is_preview;
}

/**
 * Leave the admin bar out of the preview.
 *
 * @param bool $show Whether to show the admin bar.
 * @return bool
 */
function hide_admin_bar_in_preview( $show ) {
	return is_preview() ? false : $show;
}

/**
 * Check whether snow falls on this page view.
 *
 * @return bool
 */
function should_snow() {
	static $should_snow = null;

	// The preview always snows, so the settings can be tried out of season.
	if ( is_preview() ) {
		return true;
	}

	if ( null === $should_snow ) {
		$show        = get_saved_settings()['show'];
		$should_snow = 'always' === $show || ( 'never' !== $show && is_snow_season() );

		/**
		 * Filter whether snow falls on this page view.
		 * Return true to show snow whatever the setting, or false to keep a page clear of it.
		 *
		 * @param bool $should_snow Whether to show the snow, going by the "Show the snow" setting.
		 */
		$should_snow = (bool) apply_filters( 'a8csp_holiday_snow_show', $should_snow );
	}

	return $should_snow;
}

/**
 * Get how many seconds a flake takes to fall the height of the screen.
 *
 * @return int
 */
function get_speed() {
	/**
	 * Filter how many seconds a flake takes to fall the height of the screen.
	 * Lower is faster.
	 *
	 * @param int $speed Seconds, from 1 to 20. Defaults to the "Fall time" setting.
	 */
	$speed = apply_filters( 'a8csp_holiday_snow_speed', (int) get_saved_settings()['speed'] );

	return (int) round( clamp_number( $speed, 'speed' ) );
}

/**
 * Get the tuning for the snow, as multipliers of the built-in behaviour.
 *
 * @return array<string, float>
 */
function get_tuning() {
	$keys   = array( 'flakes', 'drift_depth', 'drift_speed', 'turbulence' );
	$tuning = array_intersect_key( get_saved_settings(), array_flip( $keys ) );

	/**
	 * Filter how the snow behaves. The values start as the ones saved on the settings screen.
	 * Each value is a multiplier: 1 is the default, 2 is double, and 0 turns that part off.
	 *
	 * @param array $tuning {
	 *     @type float $flakes      How many flakes fall. 0.1 to 3.
	 *     @type float $drift_depth How deep snow piles up along the bottom of the screen. 0 to 4.
	 *     @type float $drift_speed How quickly that pile builds. 0 to 10.
	 *     @type float $turbulence  How hard the pointer stirs the air. 0 to 3.
	 * }
	 */
	$tuning = apply_filters( 'a8csp_holiday_snow_tuning', $tuning );

	$clean = array();
	foreach ( $keys as $key ) {
		$clean[ $key ] = clamp_number( is_array( $tuning ) && isset( $tuning[ $key ] ) ? $tuning[ $key ] : null, $key );
	}

	return $clean;
}

/**
 * Enqueue the stylesheet and the script.
 *
 * @return void
 */
function enqueue_assets() {
	if ( ! should_snow() ) {
		return;
	}

	// On WordPress.com, Jetpack's CSS snow may be switched on too. Show one snowfall, not two.
	wp_dequeue_style( 'holiday-snow' );

	$asset = require __DIR__ . '/build/holiday-snow.asset.php';

	wp_enqueue_style(
		'a8csp-holiday-snow',
		plugins_url( 'build/holiday-snow.css', __FILE__ ),
		array(),
		$asset['version']
	);
	wp_style_add_data( 'a8csp-holiday-snow', 'rtl', 'replace' );

	wp_enqueue_script(
		'a8csp-holiday-snow',
		plugins_url( 'build/holiday-snow.js', __FILE__ ),
		$asset['dependencies'],
		$asset['version'],
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Print the element the snow is drawn in.
 *
 * @return void
 */
function print_markup() {
	if ( ! should_snow() ) {
		return;
	}

	printf(
		'<div id="a8csp-holiday-snow" style="--a8csp-holiday-snow-speed: %ds;" data-tuning="%s"></div>',
		(int) get_speed(),
		esc_attr( wp_json_encode( get_tuning() ) )
	);

	// With JavaScript, hand over to the canvas snow before the CSS snow can paint.
	wp_print_inline_script_tag( "document.getElementById('a8csp-holiday-snow').classList.add('is-interactive');" );
}
