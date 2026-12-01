<?php
/**
 * Helpers for the WordPress Playground test site.
 *
 * Only blueprint.json loads this file, through a must-use plugin it writes. The plugin never
 * loads it, and it is left out of the release zip.
 *
 * It gives the page a dark background so the white flakes show, and puts the snow's settings
 * in a panel on the front end, so they can be tried without leaving the page.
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
		$config   = array(
			'option'   => A8C\SpecialProjects\HolidaySnow\OPTION,
			'settings' => $settings,
			// "Reset" goes back to how the test site starts: the defaults, snowing all year.
			'defaults' => array_merge( A8C\SpecialProjects\HolidaySnow\get_defaults(), array( 'show' => 'always' ) ),
			'restUrl'  => rest_url( 'wp/v2/settings' ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
		);

		// The same names as on the settings screen.
		$selects = array(
			'show'       => array(
				'label'   => 'Show the snow',
				'live'    => false,
				'choices' => array(
					'season' => 'During the snow season',
					'always' => 'All year',
					'never'  => 'Never',
				),
			),
			'hemisphere' => array(
				'label'   => 'Hemisphere',
				'live'    => false,
				'choices' => array(
					'auto'  => 'Work it out from the site timezone',
					'north' => 'Northern',
					'south' => 'Southern',
				),
			),
			'style'      => array(
				'label'   => 'Flake style',
				'live'    => true,
				'choices' => array(
					'soft'    => 'Soft flakes',
					'pixel'   => 'Pixels',
					'crystal' => 'Crystals',
					'star'    => 'Stars',
				),
			),
		);
		$toggles = array(
			'toggle' => 'Show a button that turns the snow off',
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$toggles['exclude_woocommerce'] = 'No snow on the WooCommerce cart and checkout';
		}
		// The step is 1 for seconds and 0.1 for multipliers.
		$ranges = array(
			'speed'       => 'Fall time',
			'flakes'      => 'Amount of snow',
			'wind'        => 'Wind',
			'drift_depth' => 'Drift depth',
			'drift_speed' => 'Drift build-up',
			'turbulence'  => 'Pointer turbulence',
		);

		/**
		 * Print one drop-down list.
		 *
		 * @param string $key The setting it changes.
		 */
		$print_select = function ( string $key ) use ( $selects, $settings ) {
			$select = $selects[ $key ];
			?>
			<label>
				<?php echo esc_html( $select['label'] ); ?>
				<select data-key="<?php echo esc_attr( $key ); ?>" <?php echo $select['live'] ? 'data-live' : ''; ?>>
					<?php foreach ( $select['choices'] as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $settings[ $key ], $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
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
			#a8csp-holiday-snow-panel select,
			#a8csp-holiday-snow-panel textarea { display: block; box-sizing: border-box; width: 100%; margin: 4px 0 0; }
			#a8csp-holiday-snow-panel select,
			#a8csp-holiday-snow-panel textarea { padding: 4px 6px; border: 1px solid #5b6b7c; border-radius: 4px; background: #111a24; color: inherit; font: inherit; }
			#a8csp-holiday-snow-panel input[type="checkbox"] { margin: 0 6px 0 0; }
			#a8csp-holiday-snow-panel input[type="color"] { display: block; width: 100%; height: 28px; margin-top: 6px; padding: 0; border: 1px solid #5b6b7c; border-radius: 4px; background: none; }
			#a8csp-holiday-snow-panel input[type="color"]:disabled { opacity: 0.35; }
			#a8csp-holiday-snow-panel button { margin-top: 16px; padding: 4px 10px; border: 1px solid #5b6b7c; border-radius: 4px; background: none; color: inherit; font: inherit; cursor: pointer; }
			#a8csp-holiday-snow-panel p { margin: 10px 0 0; color: #9fb0c0; font-size: 12px; }
		</style>
		<details id="a8csp-holiday-snow-panel" open data-config="<?php echo esc_attr( A8C\SpecialProjects\HolidaySnow\encode_json( $config ) ); ?>">
			<summary>Holiday Snow settings</summary>

			<h2>How it looks</h2>
			<?php $print_select( 'style' ); ?>
			<label>
				Flake colour
				<input type="color" data-key="color" data-live value="<?php echo esc_attr( '' !== $settings['color'] ? $settings['color'] : '#ffffff' ); ?>" <?php disabled( $settings['color'], '' ); ?> />
			</label>
			<label>
				<input type="checkbox" data-auto-color <?php checked( $settings['color'], '' ); ?> />Pick the colour for me
			</label>

			<h2>How it moves</h2>
			<?php foreach ( $ranges as $key => $label ) : ?>
				<label>
					<?php echo esc_html( $label ); ?>
					<output><?php echo esc_html( (string) (float) $settings[ $key ] ); ?></output>
					<input
						type="range"
						data-key="<?php echo esc_attr( $key ); ?>"
						data-live
						min="<?php echo esc_attr( (string) $limits[ $key ][0] ); ?>"
						max="<?php echo esc_attr( (string) $limits[ $key ][1] ); ?>"
						step="<?php echo 'speed' === $key ? '1' : '0.1'; ?>"
						value="<?php echo esc_attr( (string) (float) $settings[ $key ] ); ?>"
					/>
				</label>
			<?php endforeach; ?>

			<h2>When and where it snows</h2>
			<?php
			$print_select( 'show' );
			$print_select( 'hemisphere' );
			?>
			<label>
				Pages without snow
				<textarea data-key="exclude_paths" rows="2" placeholder="/sample-page/"><?php echo esc_textarea( $settings['exclude_paths'] ); ?></textarea>
			</label>
			<?php foreach ( $toggles as $key => $label ) : ?>
				<label>
					<input type="checkbox" data-key="<?php echo esc_attr( $key ); ?>" <?php checked( $settings[ $key ] ); ?> /><?php echo esc_html( $label ); ?>
				</label>
			<?php endforeach; ?>

			<button type="button">Reset to defaults</button>
			<p>The look and movement change straight away. The page reloads for the rest. Everything is saved, so Settings → Holiday Snow has it too.</p>
		</details>
		<script>
			( function () {
				const panel = document.getElementById( 'a8csp-holiday-snow-panel' );
				const config = JSON.parse( panel.dataset.config );
				const settings = config.settings;
				const controls = [ ...panel.querySelectorAll( '[data-key]' ) ];
				const autoColor = panel.querySelector( '[data-auto-color]' );
				const colorPicker = panel.querySelector( '[data-key="color"]' );
				let saving;

				// Read every control into the settings.
				function read() {
					controls.forEach( ( control ) => {
						const key = control.dataset.key;
						if ( control.type === 'checkbox' ) {
							settings[ key ] = control.checked;
						} else if ( control.type === 'range' ) {
							settings[ key ] = Number( control.value );
							control.previousElementSibling.textContent = control.value;
						} else {
							settings[ key ] = control.value;
						}
					} );
					// No colour means the snow script picks one.
					colorPicker.disabled = autoColor.checked;
					if ( autoColor.checked ) {
						settings.color = '';
					}
				}

				// Set every control from the settings.
				function show() {
					controls.forEach( ( control ) => {
						const value = settings[ control.dataset.key ];
						if ( control.type === 'checkbox' ) {
							control.checked = value;
						} else if ( control.type === 'color' ) {
							control.value = value || '#ffffff';
						} else {
							control.value = value;
						}
					} );
					autoColor.checked = settings.color === '';
				}

				function save() {
					return fetch( config.restUrl, {
						method: 'POST',
						headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': config.nonce },
						body: JSON.stringify( { [ config.option ]: settings } ),
					} );
				}

				// Hand the look and movement to the running snow, then save once the controls rest.
				function tune() {
					const { speed, flakes, wind, drift_depth, drift_speed, turbulence, color, style } = settings;
					const host = document.getElementById( 'a8csp-holiday-snow' );
					if ( host ) {
						host.dispatchEvent(
							new CustomEvent( 'a8csp-holiday-snow-tune', {
								detail: { speed, flakes, wind, drift_depth, drift_speed, turbulence, color, style },
							} )
						);
					}
					clearTimeout( saving );
					saving = setTimeout( save, 400 );
				}

				// The other settings are applied when the page is built, so save and load it again.
				function reload() {
					clearTimeout( saving );
					save().then( () => window.location.reload() );
				}

				[ ...controls, autoColor ].forEach( ( control ) => {
					const live = control === autoColor || control.hasAttribute( 'data-live' );
					const event = control.type === 'range' || control.type === 'color' ? 'input' : 'change';
					control.addEventListener( event, () => {
						read();
						if ( live ) {
							tune();
						} else {
							reload();
						}
					} );
				} );

				panel.querySelector( 'button' ).addEventListener( 'click', () => {
					Object.assign( settings, config.defaults );
					show();
					read();
					reload();
				} );
			} )();
		</script>
		<?php
	}
);
