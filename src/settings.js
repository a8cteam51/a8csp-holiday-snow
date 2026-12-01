/**
 * The Holiday Snow settings screen (Settings > Holiday Snow).
 *
 * Reads and saves the plugin's one option through the REST settings endpoint.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	BaseControl,
	Button,
	Card,
	CardBody,
	CardHeader,
	ColorPalette,
	Notice,
	RangeControl,
	SelectControl,
	Spinner,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { createRoot, useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import './settings.scss';

// Set by enqueue_settings_assets() in includes/settings.php.
const { option, defaults, limits, hasWoo, previewUrl } =
	window.a8cspHolidaySnowSettings;

const WHEN_FIELDS = [
	{
		key: 'show',
		label: __( 'Show the snow', 'a8csp-holiday-snow' ),
		help: __(
			'The snow season is 1 December to 6 January in the northern hemisphere, and 1 June to 6 July in the southern hemisphere.',
			'a8csp-holiday-snow'
		),
		options: [
			{
				value: 'season',
				label: __( 'During the snow season', 'a8csp-holiday-snow' ),
			},
			{ value: 'always', label: __( 'All year', 'a8csp-holiday-snow' ) },
			{ value: 'never', label: __( 'Never', 'a8csp-holiday-snow' ) },
		],
	},
	{
		key: 'hemisphere',
		label: __( 'Hemisphere', 'a8csp-holiday-snow' ),
		help: __(
			'A timezone set as a UTC offset has no location, so it counts as northern.',
			'a8csp-holiday-snow'
		),
		options: [
			{
				value: 'auto',
				label: __(
					'Work it out from the site timezone',
					'a8csp-holiday-snow'
				),
			},
			{ value: 'north', label: __( 'Northern', 'a8csp-holiday-snow' ) },
			{ value: 'south', label: __( 'Southern', 'a8csp-holiday-snow' ) },
		],
	},
];

const STYLE_OPTIONS = [
	{ value: 'soft', label: __( 'Soft flakes', 'a8csp-holiday-snow' ) },
	{ value: 'pixel', label: __( 'Pixels', 'a8csp-holiday-snow' ) },
	{ value: 'crystal', label: __( 'Crystals', 'a8csp-holiday-snow' ) },
	{ value: 'star', label: __( 'Stars', 'a8csp-holiday-snow' ) },
];

const COLORS = [
	{ name: __( 'White', 'a8csp-holiday-snow' ), color: '#ffffff' },
	{ name: __( 'Ice blue', 'a8csp-holiday-snow' ), color: '#cfe8ff' },
	{ name: __( 'Blue-grey', 'a8csp-holiday-snow' ), color: '#7e9cba' },
	{ name: __( 'Gold', 'a8csp-holiday-snow' ), color: '#ffd700' },
	{ name: __( 'Berry red', 'a8csp-holiday-snow' ), color: '#d6324a' },
];

const RANGE_FIELDS = [
	{
		key: 'speed',
		step: 1,
		label: __( 'Fall time', 'a8csp-holiday-snow' ),
		help: __(
			'Seconds a flake takes to fall the height of the screen. Lower is faster.',
			'a8csp-holiday-snow'
		),
	},
	{
		key: 'flakes',
		step: 0.1,
		label: __( 'Amount of snow', 'a8csp-holiday-snow' ),
		help: __(
			'How many flakes fall. 1 is the usual amount and 2 is double.',
			'a8csp-holiday-snow'
		),
	},
	{
		key: 'wind',
		step: 0.1,
		label: __( 'Wind', 'a8csp-holiday-snow' ),
		help: __(
			'How strong the breeze and its gusts are. 1 is the usual strength and 0 means still air.',
			'a8csp-holiday-snow'
		),
	},
	{
		key: 'drift_depth',
		step: 0.1,
		label: __( 'Drift depth', 'a8csp-holiday-snow' ),
		help: __(
			'How deep the snow piles up along the bottom of the screen. 1 is the usual depth and 0 means no drift.',
			'a8csp-holiday-snow'
		),
	},
	{
		key: 'drift_speed',
		step: 0.1,
		label: __( 'Drift build-up', 'a8csp-holiday-snow' ),
		help: __(
			'How quickly the drift builds. 1 is the usual rate and 2 is twice as fast.',
			'a8csp-holiday-snow'
		),
	},
	{
		key: 'turbulence',
		step: 0.1,
		label: __( 'Pointer turbulence', 'a8csp-holiday-snow' ),
		help: __(
			'How hard the pointer stirs the air. 1 is the usual strength and 0 means the pointer does nothing.',
			'a8csp-holiday-snow'
		),
	},
];

/**
 * The site's home page with snow falling, restyled and retuned as the settings change.
 *
 * @param {Object} props
 * @param {Object} props.settings The settings as they stand on screen, saved or not.
 */
function Preview( { settings } ) {
	const frame = useRef();

	// Tell the snow in the frame about the values on screen. See retune() in holiday-snow.js.
	const tune = () => {
		try {
			const view = frame.current.contentWindow;
			const host = view.document.getElementById( 'a8csp-holiday-snow' );
			if ( ! host ) {
				return;
			}

			const { speed, ...multipliers } = Object.fromEntries(
				RANGE_FIELDS.map( ( { key } ) => [ key, settings[ key ] ] )
			);
			const { color, style } = settings;

			// The snow script may not have started yet, and reads these when it does.
			host.style.setProperty(
				'--a8csp-holiday-snow-speed',
				`${ speed }s`
			);
			host.dataset.tuning = JSON.stringify( multipliers );
			host.dataset.color = color;
			host.dataset.style = style;

			host.dispatchEvent(
				new view.CustomEvent( 'a8csp-holiday-snow-tune', {
					detail: { speed, ...multipliers, color, style },
				} )
			);
		} catch {
			// A home page on another origin cannot be reached; it keeps showing the saved settings.
		}
	};
	useEffect( tune );

	return (
		<Card className="a8csp-holiday-snow-settings__preview">
			<CardHeader>
				<h2>{ __( 'Preview', 'a8csp-holiday-snow' ) }</h2>
			</CardHeader>
			<CardBody>
				<iframe
					ref={ frame }
					src={ previewUrl }
					title={ __(
						'Preview of the snow on your home page',
						'a8csp-holiday-snow'
					) }
					onLoad={ tune }
				/>
				<p>
					{ window.matchMedia( '(prefers-reduced-motion: reduce)' )
						.matches
						? __(
								'Your system asks for reduced motion, so no snow shows here, just as none shows for you on the site.',
								'a8csp-holiday-snow'
							)
						: __(
								'Move the pointer over the preview to stir the snow. It follows the look and movement settings as you change them, before you save.',
								'a8csp-holiday-snow'
							) }
				</p>
			</CardBody>
		</Card>
	);
}

function Settings() {
	const [ settings, setSettings ] = useState( null );
	const [ isSaving, setIsSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );

	useEffect( () => {
		apiFetch( { path: `/wp/v2/settings?_fields=${ option }` } )
			.then( ( response ) =>
				setSettings( { ...defaults, ...response[ option ] } )
			)
			.catch( ( error ) =>
				setNotice( { status: 'error', text: error.message } )
			);
	}, [] );

	const set = ( key, value ) =>
		setSettings( { ...settings, [ key ]: value } );

	const save = ( event ) => {
		event.preventDefault();
		setIsSaving( true );
		setNotice( null );

		apiFetch( {
			path: '/wp/v2/settings',
			method: 'POST',
			data: { [ option ]: settings },
		} )
			.then( ( response ) => {
				setSettings( { ...defaults, ...response[ option ] } );
				setNotice( {
					status: 'success',
					text: __( 'Settings saved.', 'a8csp-holiday-snow' ),
				} );
			} )
			.catch( ( error ) =>
				setNotice( { status: 'error', text: error.message } )
			)
			.finally( () => setIsSaving( false ) );
	};

	if ( ! settings ) {
		return notice ? (
			<Notice status={ notice.status } isDismissible={ false }>
				{ notice.text }
			</Notice>
		) : (
			<Spinner />
		);
	}

	return (
		<div className="a8csp-holiday-snow-settings">
			<form onSubmit={ save }>
				{ notice && (
					<Notice
						status={ notice.status }
						onRemove={ () => setNotice( null ) }
					>
						{ notice.text }
					</Notice>
				) }

				<Card>
					<CardHeader>
						<h2>
							{ __(
								'When and where it snows',
								'a8csp-holiday-snow'
							) }
						</h2>
					</CardHeader>
					<CardBody>
						{ WHEN_FIELDS.map(
							( { key, label, help, options } ) => (
								<SelectControl
									key={ key }
									label={ label }
									help={ help }
									options={ options }
									value={ settings[ key ] }
									onChange={ ( value ) => set( key, value ) }
								/>
							)
						) }
						<TextareaControl
							label={ __(
								'Pages without snow',
								'a8csp-holiday-snow'
							) }
							help={ __(
								'One path per line, such as /contact/. End a line with * to cover everything under it, such as /shop/*.',
								'a8csp-holiday-snow'
							) }
							rows={ 3 }
							value={ settings.exclude_paths }
							onChange={ ( value ) =>
								set( 'exclude_paths', value )
							}
						/>
						{ hasWoo && (
							<ToggleControl
								label={ __(
									'No snow on the WooCommerce cart and checkout',
									'a8csp-holiday-snow'
								) }
								checked={ settings.exclude_woocommerce }
								onChange={ ( value ) =>
									set( 'exclude_woocommerce', value )
								}
							/>
						) }
					</CardBody>
				</Card>

				<Card>
					<CardHeader>
						<h2>{ __( 'For visitors', 'a8csp-holiday-snow' ) }</h2>
					</CardHeader>
					<CardBody>
						<ToggleControl
							label={ __(
								'Show a button that turns the snow off',
								'a8csp-holiday-snow'
							) }
							help={ __(
								'It sits in the bottom corner of the screen. A visitor’s choice is remembered in their browser.',
								'a8csp-holiday-snow'
							) }
							checked={ settings.toggle }
							onChange={ ( value ) => set( 'toggle', value ) }
						/>
						<p>
							{ __(
								'Visitors who ask their system for reduced motion never see the snow.',
								'a8csp-holiday-snow'
							) }
						</p>
					</CardBody>
				</Card>

				<Card>
					<CardHeader>
						<h2>{ __( 'How it looks', 'a8csp-holiday-snow' ) }</h2>
					</CardHeader>
					<CardBody>
						<SelectControl
							label={ __( 'Flake style', 'a8csp-holiday-snow' ) }
							options={ STYLE_OPTIONS }
							value={ settings.style }
							onChange={ ( value ) => set( 'style', value ) }
						/>
						<BaseControl
							id="a8csp-holiday-snow-color"
							label={ __( 'Flake colour', 'a8csp-holiday-snow' ) }
							help={ __(
								'Clear the colour to have it picked for you: white on a dark page, blue-grey on a light one.',
								'a8csp-holiday-snow'
							) }
						>
							<ColorPalette
								colors={ COLORS }
								value={ settings.color || undefined }
								onChange={ ( value ) =>
									set( 'color', value || '' )
								}
							/>
						</BaseControl>
					</CardBody>
				</Card>

				<Card>
					<CardHeader>
						<h2>{ __( 'How it moves', 'a8csp-holiday-snow' ) }</h2>
					</CardHeader>
					<CardBody>
						{ RANGE_FIELDS.map( ( { key, label, help, step } ) => (
							<RangeControl
								key={ key }
								label={ label }
								help={ help }
								min={ limits[ key ][ 0 ] }
								max={ limits[ key ][ 1 ] }
								step={ step }
								value={ settings[ key ] }
								// Clearing the number box gives undefined; go back to the default.
								onChange={ ( value ) =>
									set( key, value ?? defaults[ key ] )
								}
							/>
						) ) }
					</CardBody>
				</Card>

				<div>
					<Button
						variant="primary"
						type="submit"
						isBusy={ isSaving }
						disabled={ isSaving }
						accessibleWhenDisabled
					>
						{ __( 'Save changes', 'a8csp-holiday-snow' ) }
					</Button>
				</div>
			</form>

			<Preview settings={ settings } />
		</div>
	);
}

createRoot( document.getElementById( 'a8csp-holiday-snow-settings' ) ).render(
	<Settings />
);
