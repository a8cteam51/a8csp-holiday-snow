<?php
/**
 * The snow on the front end: where and when it may fall, and what the page needs to show it.
 *
 * @package a8csp-holiday-snow
 */

namespace A8C\SpecialProjects\HolidaySnow;

defined( 'ABSPATH' ) || exit;

// Priority 11: after Jetpack's own Holiday Snow has enqueued its stylesheet, so it can be removed.
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\enqueue_assets', 11 );
add_action( 'wp_footer', __NAMESPACE__ . '\print_markup' );
add_filter( 'show_admin_bar', __NAMESPACE__ . '\hide_admin_bar_in_preview' );

/**
 * Work out which hemisphere the site is in, from the setting or else its timezone.
 *
 * Only named timezones (such as "Europe/Budapest") carry a location. A UTC offset does not,
 * so those sites count as northern unless the setting or the filter says otherwise.
 *
 * @return string 'north' or 'south'.
 */
function get_hemisphere(): string {
	$hemisphere = get_saved_settings()['hemisphere'];

	if ( 'north' !== $hemisphere && 'south' !== $hemisphere ) {
		$location   = wp_timezone()->getLocation();
		$hemisphere = is_array( $location ) && isset( $location['latitude'] ) && (float) $location['latitude'] < 0 ? 'south' : 'north';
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
 * Get the first and last day of the snow season, or null when it snows all year.
 *
 * The usual season is 1 December to 6 January in the northern hemisphere and 1 June to
 * 6 July in the southern, unless the settings give other dates.
 *
 * @return array{start: string, end: string}|null Days as 'MM-DD'.
 */
function get_season(): ?array {
	$settings = get_saved_settings();

	if ( is_preview() || 'always' === $settings['show'] ) {
		return null;
	}

	if ( 'dates' === $settings['show'] ) {
		$default = array(
			'start' => $settings['season_start'],
			'end'   => $settings['season_end'],
		);
	} elseif ( 'south' === get_hemisphere() ) {
		$default = array(
			'start' => '06-01',
			'end'   => '07-06',
		);
	} else {
		$default = array(
			'start' => '12-01',
			'end'   => '01-06',
		);
	}

	/**
	 * Filter the first and last day of the snow season.
	 * A season may run over the new year. Return null for snow all year.
	 *
	 * @param array|null $season {
	 *     @type string $start The first day, as 'MM-DD'.
	 *     @type string $end   The last day, as 'MM-DD'.
	 * }
	 */
	$season = apply_filters( 'a8csp_holiday_snow_season', $default );

	if ( null === $season ) {
		return null;
	}

	if ( ! is_array( $season ) || ! isset( $season['start'], $season['end'] ) || ! is_season_day( $season['start'] ) || ! is_season_day( $season['end'] ) ) {
		return $default;
	}

	return array(
		'start' => $season['start'],
		'end'   => $season['end'],
	);
}

/**
 * Check whether today, in the site's timezone, is in the snow season.
 *
 * The visitor's browser makes this check again for itself, so a cached page cannot get it
 * wrong. This one decides what a visitor without JavaScript sees.
 *
 * @return bool
 */
function is_snow_season(): bool {
	$season = get_season();
	if ( null === $season ) {
		return true;
	}

	$today = wp_date( 'm-d' );

	// A season that runs over the new year starts later in the year than it ends.
	return $season['start'] <= $season['end']
		? $today >= $season['start'] && $today <= $season['end']
		: $today >= $season['start'] || $today <= $season['end'];
}

/**
 * Check whether this page view is the preview on the settings screen.
 *
 * @return bool
 */
function is_preview(): bool {
	static $is_preview = null;

	if ( null === $is_preview ) {
		$nonce      = isset( $_GET['a8csp_holiday_snow_preview'] ) && is_string( $_GET['a8csp_holiday_snow_preview'] ) ? sanitize_text_field( wp_unslash( $_GET['a8csp_holiday_snow_preview'] ) ) : '';
		$is_preview = '' !== $nonce && current_user_can( 'manage_options' ) && false !== wp_verify_nonce( $nonce, 'a8csp_holiday_snow_preview' );
	}

	return $is_preview;
}

/**
 * Leave the admin bar out of the preview.
 *
 * @param bool $show Whether to show the admin bar.
 * @return bool
 */
function hide_admin_bar_in_preview( $show ): bool {
	return is_preview() ? false : (bool) $show;
}

/**
 * Check whether the settings keep the snow off the page being viewed.
 *
 * @return bool
 */
function is_excluded_page(): bool {
	global $wp;

	$settings = get_saved_settings();

	if ( $settings['exclude_woocommerce'] && function_exists( 'is_cart' ) && function_exists( 'is_checkout' ) && ( is_cart() || is_checkout() ) ) {
		return true;
	}

	// The path as WordPress matched it, such as "/shop/hats/". The home page is "/".
	$request = $wp instanceof \WP && is_string( $wp->request ) ? $wp->request : '';
	$current = '/' . ( '' !== $request ? trailingslashit( $request ) : '' );

	foreach ( explode( "\n", $settings['exclude_paths'] ) as $path ) {
		// A path ending in * covers everything under it.
		if ( '*' === substr( $path, -1 ) ) {
			if ( 0 === strpos( $current, rtrim( $path, '*' ) ) ) {
				return true;
			}
		} elseif ( '' !== $path && trailingslashit( $path ) === $current ) {
			return true;
		}
	}

	return false;
}

/**
 * Check whether snow may fall on this page view. The season is checked separately.
 *
 * @return bool
 */
function should_snow(): bool {
	static $should_snow = null;

	// The preview always snows, so the settings can be tried on any page.
	if ( is_preview() ) {
		return true;
	}

	if ( null === $should_snow ) {
		$should_snow = 'never' !== get_saved_settings()['show'] && ! is_excluded_page();

		/**
		 * Filter whether snow may fall on this page view.
		 * Return false to keep a page clear of it. The season is a separate check:
		 * see the a8csp_holiday_snow_season filter.
		 *
		 * @param bool $should_snow Whether to show the snow, going by the settings.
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
function get_speed(): int {
	$saved = get_saved_settings()['speed'];

	/**
	 * Filter how many seconds a flake takes to fall the height of the screen.
	 * Lower is faster.
	 *
	 * @param int $speed Seconds, from 1 to 20. Defaults to the "Fall time" setting.
	 */
	$speed = apply_filters( 'a8csp_holiday_snow_speed', $saved );

	return (int) round( clamp_number( $speed, 'speed', (float) $saved ) );
}

/**
 * Get the tuning for the snow, as multipliers of the built-in behaviour.
 *
 * @return array<string, float>
 */
function get_tuning(): array {
	$settings = get_saved_settings();
	$saved    = array(
		'flakes'      => $settings['flakes'],
		'size'        => $settings['size'],
		'opacity'     => $settings['opacity'],
		'wind'        => $settings['wind'],
		'drift_depth' => $settings['drift_depth'],
		'drift_speed' => $settings['drift_speed'],
		'turbulence'  => $settings['turbulence'],
	);

	/**
	 * Filter how the snow behaves. The values start as the ones saved on the settings screen.
	 * Each value is a multiplier: 1 is the default and 2 is double.
	 *
	 * @param array $tuning {
	 *     @type float $flakes      How many flakes fall. 0.1 to 5.
	 *     @type float $size        How large the flakes are. 0.5 to 3.
	 *     @type float $opacity     How solid the snow looks. 0.2 to 1.
	 *     @type float $wind        How strong the breeze and its gusts are. 0 to 3.
	 *     @type float $drift_depth How deep snow piles up along the bottom of the screen. 0 to 4.
	 *     @type float $drift_speed How quickly that pile builds. 0 to 10.
	 *     @type float $turbulence  How hard the pointer stirs the air. 0 to 3.
	 * }
	 */
	$tuning = apply_filters( 'a8csp_holiday_snow_tuning', $saved );

	// A value the filter left out or got wrong goes back to the saved one.
	$clean = array();
	foreach ( $saved as $key => $value ) {
		$clean[ $key ] = clamp_number( is_array( $tuning ) && isset( $tuning[ $key ] ) ? $tuning[ $key ] : null, $key, $value );
	}

	return $clean;
}

/**
 * Get the URL of one of the built files, with its version.
 *
 * @param string $file The file's name in build/, such as "holiday-snow.js".
 * @return string
 */
function get_build_url( string $file ): string {
	$asset = require dirname( PLUGIN_FILE ) . '/build/holiday-snow.asset.php';

	return add_query_arg( 'ver', $asset['version'], plugins_url( 'build/' . $file, PLUGIN_FILE ) );
}

/**
 * Enqueue the loader, a small script that decides in the browser whether to start the snow.
 *
 * The stylesheet and the snow script are not enqueued: the loader adds them only once it
 * knows the snow will show, so a page out of season loads neither.
 *
 * @return void
 */
function enqueue_assets(): void {
	if ( ! should_snow() ) {
		return;
	}

	// On WordPress.com, Jetpack's CSS snow may be switched on too. Show one snowfall, not two.
	if ( is_snow_season() ) {
		wp_dequeue_style( 'holiday-snow' );
	}

	$asset = require dirname( PLUGIN_FILE ) . '/build/loader.asset.php';

	wp_enqueue_script(
		'a8csp-holiday-snow-loader',
		plugins_url( 'build/loader.js', PLUGIN_FILE ),
		$asset['dependencies'],
		$asset['version'],
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}

/**
 * Print the element the snow is drawn in, with what the loader needs to know.
 *
 * @return void
 */
function print_markup(): void {
	if ( ! should_snow() ) {
		return;
	}

	$settings   = get_saved_settings();
	$stylesheet = get_build_url( is_rtl() ? 'holiday-snow-rtl.css' : 'holiday-snow.css' );
	$config     = array(
		'season'       => get_season(),
		// What to do on a screen narrower than 600px: "hide" is the loader's to act on.
		'smallScreens' => $settings['small_screens'],
		'stylesheet'   => $stylesheet,
		'script'       => get_build_url( 'holiday-snow.js' ),
		// The preview has no button: it is there to show the snow.
		'toggle'       => $settings['toggle'] && ! is_preview(),
		'labels'       => array(
			'off' => __( 'Turn the snow off', 'a8csp-holiday-snow' ),
			'on'  => __( 'Turn the snow on', 'a8csp-holiday-snow' ),
		),
	);

	printf(
		'<div id="a8csp-holiday-snow" aria-hidden="true" style="--a8csp-holiday-snow-speed: %ds;" data-tuning="%s" data-color="%s" data-style="%s" data-characters="%s" data-small="%s" data-config="%s"></div>',
		absint( get_speed() ),
		esc_attr( encode_json( get_tuning() ) ),
		esc_attr( $settings['color'] ),
		esc_attr( $settings['style'] ),
		esc_attr( $settings['characters'] ),
		esc_attr( $settings['small_screens'] ),
		esc_attr( encode_json( $config ) )
	);

	// Without JavaScript nothing can check the date in the browser, so go by the server's date.
	if ( is_snow_season() ) {
		// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- An enqueued stylesheet cannot be limited to visitors without JavaScript.
		printf( '<noscript><link rel="stylesheet" href="%s" /></noscript>', esc_url( $stylesheet ) );
	}
}
