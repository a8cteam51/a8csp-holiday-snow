<?php
/**
 * Helpers for the WordPress Playground test site.
 *
 * Only blueprint.json loads this file, through a must-use plugin it writes. The plugin never
 * loads it, and it is left out of the release zip.
 *
 * It gives the page a dark background so the white flakes show, and puts the snow's look and
 * movement settings in a panel on the front end, so they can be tried without leaving the page.
 * The settings for when and where it snows stay on the settings screen.
 *
 * @package a8csp-holiday-snow
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_footer',
	function () {
		echo '<style>:root{--wp--preset--color--base:#16202b;--wp--preset--color--contrast:#e8eef4}body{background:#16202b;color:#e8eef4}</style>';

		// The panel saves through the REST API, so it is only for someone who may change settings.
		if ( ! function_exists( 'A8C\SpecialProjects\HolidaySnow\get_saved_settings' ) || ! current_user_can( 'manage_options' ) || A8C\SpecialProjects\HolidaySnow\is_preview() ) {
			return;
		}

		$settings = A8C\SpecialProjects\HolidaySnow\get_saved_settings();
		$limits   = A8C\SpecialProjects\HolidaySnow\get_limits();
		$presets  = A8C\SpecialProjects\HolidaySnow\get_presets();
		$config   = array(
			'option'   => A8C\SpecialProjects\HolidaySnow\OPTION,
			'settings' => $settings,
			'presets'  => $presets,
			'restUrl'  => rest_url( 'wp/v2/settings' ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
		);

		// The same names as on the settings screen.
		$styles = array(
			'soft'    => 'Soft flakes',
			'pixel'   => 'Pixels',
			'crystal' => 'Crystals',
			'star'    => 'Stars',
			'emoji'   => 'Emoji or symbols',
		);
		$looks  = array(
			'size'    => 'Flake size',
			'opacity' => 'Opacity',
		);
		$moves  = array(
			'speed'       => 'Fall time',
			'flakes'      => 'Amount of snow',
			'wind'        => 'Wind',
			'drift_depth' => 'Drift depth',
			'drift_speed' => 'Drift build-up',
			'turbulence'  => 'Pointer turbulence',
		);

		/**
		 * Print one slider.
		 *
		 * @param string $key   The setting it changes.
		 * @param string $label Its name.
		 */
		$print_range = function ( string $key, string $label ) use ( $settings, $limits ) {
			// Whole seconds for the fall time, finer steps for the rest.
			$steps = array(
				'speed'   => '1',
				'opacity' => '0.05',
			);
			?>
			<label>
				<?php echo esc_html( $label ); ?>
				<output><?php echo esc_html( (string) (float) $settings[ $key ] ); ?></output>
				<input
					type="range"
					data-key="<?php echo esc_attr( $key ); ?>"
					min="<?php echo esc_attr( (string) $limits[ $key ][0] ); ?>"
					max="<?php echo esc_attr( (string) $limits[ $key ][1] ); ?>"
					step="<?php echo esc_attr( $steps[ $key ] ?? '0.1' ); ?>"
					value="<?php echo esc_attr( (string) (float) $settings[ $key ] ); ?>"
				/>
			</label>
			<?php
		};
		?>
		<style>
			#a8csp-holiday-snow-panel { position: fixed; z-index: 99999; top: 120px; right: 16px; box-sizing: border-box; width: 280px; max-height: calc(100vh - 220px); overflow-y: auto; padding: 12px 16px; border-radius: 8px; background: rgba(9, 14, 20, 0.9); color: #e8eef4; font: 13px/1.4 -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; box-shadow: 0 4px 24px rgba(0, 0, 0, 0.4); }
			#a8csp-holiday-snow-panel summary { cursor: pointer; font-weight: 600; }
			#a8csp-holiday-snow-panel h2 { margin: 16px 0 0; padding-top: 12px; border-top: 1px solid #2c3a49; color: #9fb0c0; font: inherit; font-size: 11px; letter-spacing: 0.06em; text-transform: uppercase; }
			#a8csp-holiday-snow-panel label { display: block; margin-top: 12px; }
			#a8csp-holiday-snow-panel output { float: right; font-variant-numeric: tabular-nums; }
			#a8csp-holiday-snow-panel input[type="range"],
			#a8csp-holiday-snow-panel input[type="text"],
			#a8csp-holiday-snow-panel select { display: block; box-sizing: border-box; width: 100%; margin: 4px 0 0; }
			#a8csp-holiday-snow-panel input[type="text"],
			#a8csp-holiday-snow-panel select { padding: 4px 6px; border: 1px solid #5b6b7c; border-radius: 4px; background: #111a24; color: inherit; font: inherit; }
			#a8csp-holiday-snow-panel input[type="checkbox"] { margin: 0 6px 0 0; }
			#a8csp-holiday-snow-panel input[type="color"] { display: block; width: 100%; height: 28px; margin-top: 6px; padding: 0; border: 1px solid #5b6b7c; border-radius: 4px; background: none; }
			#a8csp-holiday-snow-panel input[type="color"]:disabled { opacity: 0.35; }
			#a8csp-holiday-snow-panel [hidden] { display: none; }
			#a8csp-holiday-snow-panel p { margin: 12px 0 0; color: #9fb0c0; font-size: 12px; }
		</style>
		<details id="a8csp-holiday-snow-panel" open data-config="<?php echo esc_attr( A8C\SpecialProjects\HolidaySnow\encode_json( $config ) ); ?>">
			<summary>Holiday Snow settings</summary>

			<label>
				Preset
				<select data-preset>
					<option value="">Pick one to start from…</option>
					<?php foreach ( $presets as $key => $preset ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $preset['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<h2>How it looks</h2>
			<label>
				Flake style
				<select data-key="style">
					<?php foreach ( $styles as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings['style'], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label data-emoji-only>
				Emoji or symbols
				<input type="text" data-key="characters" value="<?php echo esc_attr( $settings['characters'] ); ?>" />
			</label>
			<label>
				Flake colour
				<input type="color" data-key="color" value="<?php echo esc_attr( '' !== $settings['color'] ? $settings['color'] : '#ffffff' ); ?>" />
			</label>
			<label>
				<input type="checkbox" data-auto-color <?php checked( $settings['color'], '' ); ?> />Pick the colour for me
			</label>
			<?php
			foreach ( $looks as $key => $label ) {
				$print_range( $key, $label );
			}
			?>

			<h2>How it moves</h2>
			<?php
			foreach ( $moves as $key => $label ) {
				$print_range( $key, $label );
			}
			?>

			<p>Changes show straight away and are saved, so Settings → Holiday Snow has them too. When and where it snows is set there.</p>
		</details>
		<script>
			( function () {
				const panel = document.getElementById( 'a8csp-holiday-snow-panel' );
				const config = JSON.parse( panel.dataset.config );
				const settings = config.settings;
				const controls = [ ...panel.querySelectorAll( '[data-key]' ) ];
				const preset = panel.querySelector( '[data-preset]' );
				const autoColor = panel.querySelector( '[data-auto-color]' );
				const colorPicker = panel.querySelector( '[data-key="color"]' );
				const emojiOnly = panel.querySelector( '[data-emoji-only]' );
				let saving;

				// Read every control into the settings.
				function read() {
					controls.forEach( ( control ) => {
						settings[ control.dataset.key ] = control.type === 'range' ? Number( control.value ) : control.value;
					} );
					// No colour means the snow script picks one.
					if ( autoColor.checked ) {
						settings.color = '';
					}
				}

				// Set every control from the settings.
				function show() {
					controls.forEach( ( control ) => {
						const value = settings[ control.dataset.key ];
						if ( control.type === 'color' ) {
							control.value = value || '#ffffff';
						} else {
							control.value = value;
						}
						if ( control.type === 'range' ) {
							control.previousElementSibling.textContent = value;
						}
					} );
					autoColor.checked = settings.color === '';
					colorPicker.disabled = autoColor.checked;
					emojiOnly.hidden = settings.style !== 'emoji';
				}

				// Hand the values to the running snow, then save them once the controls rest.
				function tune() {
					const { speed, flakes, size, opacity, wind, drift_depth, drift_speed, turbulence, color, style, characters } = settings;
					const host = document.getElementById( 'a8csp-holiday-snow' );
					if ( host ) {
						host.dispatchEvent(
							new CustomEvent( 'a8csp-holiday-snow-tune', {
								detail: { speed, flakes, size, opacity, wind, drift_depth, drift_speed, turbulence, color, style, characters },
							} )
						);
					}

					clearTimeout( saving );
					saving = setTimeout( () => {
						fetch( config.restUrl, {
							method: 'POST',
							headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': config.nonce },
							body: JSON.stringify( { [ config.option ]: settings } ),
						} );
					}, 400 );
				}

				[ ...controls, autoColor ].forEach( ( control ) => {
					control.addEventListener( control.tagName === 'SELECT' || control.type === 'checkbox' ? 'change' : 'input', () => {
						read();
						show();
						tune();
					} );
				} );

				// A preset fills in the look and movement; the controls then show what it set.
				preset.addEventListener( 'change', () => {
					if ( config.presets[ preset.value ] ) {
						Object.assign( settings, config.presets[ preset.value ].settings );
						show();
						tune();
					}
				} );

				show();
			} )();
		</script>
		<?php
	}
);
