<?php
/**
 * The settings: their defaults, the values each may take, and the option they are saved in.
 *
 * @package a8csp-holiday-snow
 */

namespace A8C\SpecialProjects\HolidaySnow;

defined( 'ABSPATH' ) || exit;

// On init, not admin_init: the REST API needs the setting registered too.
add_action( 'init', __NAMESPACE__ . '\register_settings' );

/**
 * Get the settings a site starts with.
 *
 * @return array<string, mixed>
 *
 * @phpstan-return HolidaySnowSettings
 */
function get_defaults(): array {
	return array(
		'show'                => 'season',
		'hemisphere'          => 'auto',
		'season_start'        => '12-01',
		'season_end'          => '01-06',
		'exclude_paths'       => '',
		'exclude_woocommerce' => true,
		'small_screens'       => 'show',
		'toggle'              => true,
		'color'               => '',
		'style'               => 'soft',
		'characters'          => '❄️',
		'speed'               => 9,
		'flakes'              => 1.0,
		'size'                => 1.0,
		'opacity'             => 1.0,
		'wind'                => 1.0,
		'drift_depth'         => 1.0,
		'drift_speed'         => 1.0,
		'turbulence'          => 1.0,
	);
}

/**
 * Get the values allowed for each setting that is picked from a list.
 *
 * @return array{show: list<string>, hemisphere: list<string>, small_screens: list<string>, style: list<string>}
 */
function get_choices(): array {
	return array(
		'show'          => array( 'season', 'dates', 'always', 'never' ),
		'hemisphere'    => array( 'auto', 'north', 'south' ),
		'small_screens' => array( 'show', 'less', 'hide' ),
		'style'         => array( 'soft', 'pixel', 'crystal', 'star', 'emoji' ),
	);
}

/**
 * Get the lowest and highest value allowed for each numeric setting.
 *
 * @return array<string, array{0: float|int, 1: float|int}>
 */
function get_limits(): array {
	return array(
		'speed'       => array( 1, 20 ),
		'flakes'      => array( 0.1, 5 ),
		'size'        => array( 0.5, 3 ),
		'opacity'     => array( 0.2, 1 ),
		'wind'        => array( 0, 3 ),
		'drift_depth' => array( 0, 4 ),
		'drift_speed' => array( 0, 10 ),
		'turbulence'  => array( 0, 3 ),
	);
}

/**
 * Get the presets: named sets of the look and movement settings, to start from.
 *
 * @return array<string, array{label: string, settings: array<string, mixed>}>
 */
function get_presets(): array {
	$defaults = get_defaults();

	// Every preset sets all of these, so picking one leaves nothing over from the last.
	$base = array(
		'color'       => $defaults['color'],
		'style'       => $defaults['style'],
		'characters'  => $defaults['characters'],
		'speed'       => $defaults['speed'],
		'flakes'      => $defaults['flakes'],
		'size'        => $defaults['size'],
		'opacity'     => $defaults['opacity'],
		'wind'        => $defaults['wind'],
		'drift_depth' => $defaults['drift_depth'],
		'drift_speed' => $defaults['drift_speed'],
		'turbulence'  => $defaults['turbulence'],
	);

	$presets = array(
		'gentle'   => array(
			'label'    => __( 'Gentle snowfall', 'a8csp-holiday-snow' ),
			'settings' => array(),
		),
		'flurry'   => array(
			'label'    => __( 'Light flurry', 'a8csp-holiday-snow' ),
			'settings' => array(
				'flakes' => 0.4,
				'size'   => 0.8,
				'speed'  => 13,
				'wind'   => 0.5,
			),
		),
		'blizzard' => array(
			'label'    => __( 'Blizzard', 'a8csp-holiday-snow' ),
			'settings' => array(
				'flakes'      => 3.5,
				'speed'       => 4,
				'wind'        => 2.5,
				'drift_speed' => 2.5,
			),
		),
		'pixel'    => array(
			'label'    => __( 'Pixel snow', 'a8csp-holiday-snow' ),
			'settings' => array(
				'style' => 'pixel',
				'size'  => 1.3,
				'speed' => 10,
			),
		),
		'crystals' => array(
			'label'    => __( 'Big crystals', 'a8csp-holiday-snow' ),
			'settings' => array(
				'style'  => 'crystal',
				'flakes' => 0.7,
				'size'   => 1.4,
				'speed'  => 12,
				'wind'   => 0.6,
			),
		),
		'golden'   => array(
			'label'    => __( 'Golden sparkle', 'a8csp-holiday-snow' ),
			'settings' => array(
				'style'       => 'star',
				'color'       => '#ffd700',
				'flakes'      => 0.8,
				'speed'       => 13,
				'wind'        => 0.4,
				'drift_depth' => 0.0,
			),
		),
		'emoji'    => array(
			'label'    => __( 'Festive emoji', 'a8csp-holiday-snow' ),
			'settings' => array(
				'style'      => 'emoji',
				'characters' => '❄️🎄⭐🎁',
				'flakes'     => 0.6,
				'size'       => 1.3,
				'speed'      => 11,
			),
		),
	);

	foreach ( $presets as $key => $preset ) {
		$presets[ $key ]['settings'] = array_merge( $base, $preset['settings'] );
	}

	return $presets;
}

/**
 * Get the saved settings, cleaned, with the defaults for anything not saved.
 *
 * @return array<string, mixed>
 *
 * @phpstan-return HolidaySnowSettings
 */
function get_saved_settings(): array {
	return sanitize_settings( get_option( OPTION, array() ) );
}

/**
 * Keep a numeric setting inside its limits.
 *
 * @param mixed  $value    The value to check.
 * @param string $key      Which numeric setting it is.
 * @param float  $fallback The value to use when the one given is not a number.
 * @return float
 */
function clamp_number( $value, string $key, float $fallback ): float {
	$limits = get_limits()[ $key ];

	return (float) min( $limits[1], max( $limits[0], is_numeric( $value ) ? (float) $value : $fallback ) );
}

/**
 * Keep a setting that is picked from a list to one of its choices.
 *
 * @param mixed        $value    The value to check.
 * @param list<string> $choices  The values allowed.
 * @param string       $fallback The value to use when the one given is not allowed.
 * @return string
 */
function sanitize_choice( $value, array $choices, string $fallback ): string {
	return is_string( $value ) && in_array( $value, $choices, true ) ? $value : $fallback;
}

/**
 * Check that a value is a day of the year written as 'MM-DD'.
 *
 * @param mixed $day The value to check.
 * @return bool
 *
 * @phpstan-assert-if-true string $day
 */
function is_season_day( $day ): bool {
	return is_string( $day ) && 1 === preg_match( '/^(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])$/', $day );
}

/**
 * Tidy a list of paths, one per line: each starts with a slash and has no domain or query.
 *
 * @param string $paths The paths as typed.
 * @return string
 */
function sanitize_paths( string $paths ): string {
	$lines = preg_split( '/\R/', $paths );
	if ( false === $lines ) {
		return '';
	}

	$clean = array();
	foreach ( array_slice( $lines, 0, 100 ) as $line ) {
		$path = wp_parse_url( trim( sanitize_text_field( $line ) ), PHP_URL_PATH );
		if ( is_string( $path ) && '' !== $path ) {
			$clean[] = '/' . ltrim( $path, '/' );
		}
	}

	return implode( "\n", array_unique( $clean ) );
}

/**
 * Tidy the emoji and symbols the emoji style draws: no spaces, and not too many.
 *
 * @param string $characters The characters as typed.
 * @param string $fallback   What to use when nothing is left.
 * @return string
 */
function sanitize_characters( string $characters, string $fallback ): string {
	$characters = preg_replace( '/\s+/u', '', sanitize_text_field( $characters ) );

	return is_string( $characters ) && '' !== $characters ? mb_substr( $characters, 0, 40 ) : $fallback;
}

/**
 * Clean the settings: anything missing or not allowed becomes the default.
 *
 * @param mixed $input The settings as submitted or as saved.
 * @return array<string, mixed>
 *
 * @phpstan-return HolidaySnowSettings
 */
function sanitize_settings( $input ): array {
	$defaults   = get_defaults();
	$choices    = get_choices();
	$input      = is_array( $input ) ? $input : array();
	$start      = $input['season_start'] ?? null;
	$end        = $input['season_end'] ?? null;
	$paths      = $input['exclude_paths'] ?? null;
	$color      = $input['color'] ?? null;
	$characters = $input['characters'] ?? null;

	return array(
		'show'                => sanitize_choice( $input['show'] ?? null, $choices['show'], $defaults['show'] ),
		'hemisphere'          => sanitize_choice( $input['hemisphere'] ?? null, $choices['hemisphere'], $defaults['hemisphere'] ),
		'season_start'        => is_season_day( $start ) ? $start : $defaults['season_start'],
		'season_end'          => is_season_day( $end ) ? $end : $defaults['season_end'],
		'exclude_paths'       => is_string( $paths ) ? sanitize_paths( $paths ) : $defaults['exclude_paths'],
		'exclude_woocommerce' => isset( $input['exclude_woocommerce'] ) ? (bool) $input['exclude_woocommerce'] : $defaults['exclude_woocommerce'],
		'small_screens'       => sanitize_choice( $input['small_screens'] ?? null, $choices['small_screens'], $defaults['small_screens'] ),
		'toggle'              => isset( $input['toggle'] ) ? (bool) $input['toggle'] : $defaults['toggle'],
		// A six-digit colour, or nothing for the automatic one.
		'color'               => is_string( $color ) && 1 === preg_match( '/^#[0-9a-f]{6}$/i', $color ) ? strtolower( $color ) : $defaults['color'],
		'style'               => sanitize_choice( $input['style'] ?? null, $choices['style'], $defaults['style'] ),
		'characters'          => is_string( $characters ) ? sanitize_characters( $characters, $defaults['characters'] ) : $defaults['characters'],
		'speed'               => (int) round( clamp_number( $input['speed'] ?? null, 'speed', (float) $defaults['speed'] ) ),
		'flakes'              => clamp_number( $input['flakes'] ?? null, 'flakes', $defaults['flakes'] ),
		'size'                => clamp_number( $input['size'] ?? null, 'size', $defaults['size'] ),
		'opacity'             => clamp_number( $input['opacity'] ?? null, 'opacity', $defaults['opacity'] ),
		'wind'                => clamp_number( $input['wind'] ?? null, 'wind', $defaults['wind'] ),
		'drift_depth'         => clamp_number( $input['drift_depth'] ?? null, 'drift_depth', $defaults['drift_depth'] ),
		'drift_speed'         => clamp_number( $input['drift_speed'] ?? null, 'drift_speed', $defaults['drift_speed'] ),
		'turbulence'          => clamp_number( $input['turbulence'] ?? null, 'turbulence', $defaults['turbulence'] ),
	);
}

/**
 * Register the setting, with a schema so the REST API can check what is saved.
 *
 * @return void
 */
function register_settings(): void {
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
	foreach ( array( 'exclude_woocommerce', 'toggle' ) as $key ) {
		$properties[ $key ] = array( 'type' => 'boolean' );
	}
	foreach ( array( 'season_start', 'season_end', 'exclude_paths', 'color', 'characters' ) as $key ) {
		$properties[ $key ] = array( 'type' => 'string' );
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
 * Turn data into JSON for a page. Data that cannot be encoded becomes an empty object.
 *
 * @param array<mixed> $data The data.
 * @return string
 */
function encode_json( array $data ): string {
	$json = wp_json_encode( $data );

	return false === $json ? '{}' : $json;
}
