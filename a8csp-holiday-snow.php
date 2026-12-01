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
 *
 * The season logic and the CSS fallback come from the Holiday Snow feature in Jetpack
 * (Automattic/jetpack, projects/packages/jetpack-mu-wpcom).
 *
 * @package a8csp-holiday-snow
 */

namespace A8CSP\Holiday_Snow;

defined( 'ABSPATH' ) || exit;

// Priority 11: after Jetpack's own Holiday Snow has enqueued its stylesheet, so it can be removed.
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets', 11 );
add_action( 'wp_footer', __NAMESPACE__ . '\print_markup' );

/**
 * Work out which hemisphere the site is in, from its timezone.
 *
 * Only named timezones (such as "Europe/Budapest") carry a location. A UTC offset does not,
 * so those sites count as northern unless the filter says otherwise.
 *
 * @return string 'north' or 'south'.
 */
function get_hemisphere() {
	$hemisphere = 'north';
	$location   = wp_timezone()->getLocation();

	if ( $location && isset( $location['latitude'] ) && (float) $location['latitude'] < 0 ) {
		$hemisphere = 'south';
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
 * Check whether snow falls on this page view.
 *
 * @return bool
 */
function should_snow() {
	static $should_snow = null;

	if ( null === $should_snow ) {
		/**
		 * Filter whether snow falls on this page view.
		 * Return true to show snow outside the season, or false to keep a page clear of it.
		 *
		 * @param bool $should_snow Whether to show the snow. True during the snow season.
		 */
		$should_snow = (bool) apply_filters( 'a8csp_holiday_snow_show', is_snow_season() );
	}

	return $should_snow;
}

/**
 * Get the tuning for the snow, as multipliers of the built-in behaviour.
 *
 * @return array<string, float>
 */
function get_tuning() {
	// Lowest and highest value allowed for each multiplier.
	$limits = array(
		'flakes'      => array( 0.1, 3 ),
		'drift_depth' => array( 0, 4 ),
		'drift_speed' => array( 0, 10 ),
		'turbulence'  => array( 0, 3 ),
	);

	/**
	 * Filter how the snow behaves.
	 * Each value is a multiplier: 1 is the default, 2 is double, and 0 turns that part off.
	 *
	 * @param array $tuning {
	 *     @type float $flakes      How many flakes fall. 0.1 to 3.
	 *     @type float $drift_depth How deep snow piles up along the bottom of the screen. 0 to 4.
	 *     @type float $drift_speed How quickly that pile builds. 0 to 10.
	 *     @type float $turbulence  How hard the pointer stirs the air. 0 to 3.
	 * }
	 */
	$tuning = apply_filters( 'a8csp_holiday_snow_tuning', array_fill_keys( array_keys( $limits ), 1.0 ) );

	$clean = array();
	foreach ( $limits as $key => $range ) {
		$value         = is_array( $tuning ) && isset( $tuning[ $key ] ) && is_numeric( $tuning[ $key ] ) ? (float) $tuning[ $key ] : 1.0;
		$clean[ $key ] = min( $range[1], max( $range[0], $value ) );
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

	// Version by modified time, so an updated file is never served from a stale cache.
	wp_enqueue_style(
		'a8csp-holiday-snow',
		plugins_url( 'assets/holiday-snow.css', __FILE__ ),
		array(),
		(string) filemtime( __DIR__ . '/assets/holiday-snow.css' )
	);

	wp_enqueue_script(
		'a8csp-holiday-snow',
		plugins_url( 'assets/holiday-snow.js', __FILE__ ),
		array(),
		(string) filemtime( __DIR__ . '/assets/holiday-snow.js' ),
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

	/**
	 * Filter how many seconds a flake takes to fall the height of the screen.
	 * Lower is faster.
	 *
	 * @param int $speed Seconds, from 1 to 20.
	 */
	$speed = (int) apply_filters( 'a8csp_holiday_snow_speed', 9 );
	$speed = min( 20, max( 1, $speed ) );

	printf(
		'<div id="a8csp-holiday-snow" style="--a8csp-holiday-snow-speed: %ds;" data-tuning="%s"></div>',
		(int) $speed,
		esc_attr( wp_json_encode( get_tuning() ) )
	);

	// With JavaScript, hand over to the canvas snow before the CSS snow can paint.
	wp_print_inline_script_tag( "document.getElementById('a8csp-holiday-snow').classList.add('is-interactive');" );
}
