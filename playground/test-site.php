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
			'defaults' => A8C\SpecialProjects\HolidaySnow\get_defaults(),
			'restUrl'  => rest_url( 'wp/v2/settings' ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
		);
		// The same names as on the settings screen. The step is 1 for seconds and 0.1 for multipliers.
		$fields = array(
			'speed'       => 'Fall time',
			'flakes'      => 'Amount of snow',
			'drift_depth' => 'Drift depth',
			'drift_speed' => 'Drift build-up',
			'turbulence'  => 'Pointer turbulence',
		);
		?>
		<style>
			#a8csp-holiday-snow-panel { position: fixed; z-index: 99999; top: 120px; right: 16px; width: 260px; padding: 12px 16px; border-radius: 8px; background: rgba(9, 14, 20, 0.88); color: #e8eef4; font: 13px/1.4 -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; box-shadow: 0 4px 24px rgba(0, 0, 0, 0.4); }
			#a8csp-holiday-snow-panel summary { cursor: pointer; font-weight: 600; }
			#a8csp-holiday-snow-panel label { display: block; margin-top: 12px; }
			#a8csp-holiday-snow-panel output { float: right; font-variant-numeric: tabular-nums; }
			#a8csp-holiday-snow-panel input { display: block; width: 100%; margin: 4px 0 0; }
			#a8csp-holiday-snow-panel button { margin-top: 14px; padding: 4px 10px; border: 1px solid #5b6b7c; border-radius: 4px; background: none; color: inherit; font: inherit; cursor: pointer; }
			#a8csp-holiday-snow-panel p { margin: 10px 0 0; color: #9fb0c0; font-size: 12px; }
		</style>
		<details id="a8csp-holiday-snow-panel" open data-config="<?php echo esc_attr( A8C\SpecialProjects\HolidaySnow\encode_json( $config ) ); ?>">
			<summary>Holiday Snow settings</summary>
			<?php foreach ( $fields as $key => $label ) : ?>
				<label>
					<?php echo esc_html( $label ); ?>
					<output><?php echo esc_html( (string) (float) $settings[ $key ] ); ?></output>
					<input
						type="range"
						data-key="<?php echo esc_attr( $key ); ?>"
						min="<?php echo esc_attr( (string) $limits[ $key ][0] ); ?>"
						max="<?php echo esc_attr( (string) $limits[ $key ][1] ); ?>"
						step="<?php echo 'speed' === $key ? '1' : '0.1'; ?>"
						value="<?php echo esc_attr( (string) (float) $settings[ $key ] ); ?>"
					/>
				</label>
			<?php endforeach; ?>
			<button type="button">Reset to defaults</button>
			<p>Changes show straight away and are saved, so Settings → Holiday Snow has them too.</p>
		</details>
		<script>
			( function () {
				const panel = document.getElementById( 'a8csp-holiday-snow-panel' );
				const config = JSON.parse( panel.dataset.config );
				const inputs = [ ...panel.querySelectorAll( 'input' ) ];
				let saving;

				// Hand the values to the running snow, then save them once the sliders rest.
				function apply() {
					const detail = {};
					inputs.forEach( ( input ) => {
						const value = Number( input.value );
						detail[ input.dataset.key ] = value;
						config.settings[ input.dataset.key ] = value;
						input.previousElementSibling.textContent = value;
					} );

					const host = document.getElementById( 'a8csp-holiday-snow' );
					if ( host ) {
						host.dispatchEvent( new CustomEvent( 'a8csp-holiday-snow-tune', { detail } ) );
					}

					clearTimeout( saving );
					saving = setTimeout( () => {
						fetch( config.restUrl, {
							method: 'POST',
							headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': config.nonce },
							body: JSON.stringify( { [ config.option ]: config.settings } ),
						} );
					}, 400 );
				}

				inputs.forEach( ( input ) => input.addEventListener( 'input', apply ) );
				panel.querySelector( 'button' ).addEventListener( 'click', () => {
					inputs.forEach( ( input ) => {
						input.value = config.defaults[ input.dataset.key ];
					} );
					apply();
				} );
			} )();
		</script>
		<?php
	}
);
