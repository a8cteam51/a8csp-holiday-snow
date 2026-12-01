/**
 * The Holiday Snow settings screen (Settings > Holiday Snow).
 *
 * Reads and saves the plugin's one option through the REST settings endpoint.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	Card,
	CardBody,
	CardHeader,
	Notice,
	RangeControl,
	SelectControl,
	Spinner,
} from '@wordpress/components';
import { createRoot, useEffect, useRef, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import './settings.scss';

// Set by enqueue_settings_assets() in includes/settings.php.
const { option, defaults, limits, previewUrl } =
	window.a8cspHolidaySnowSettings;

const CHOICE_FIELDS = [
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
 * The site's home page with snow falling, retuned as the settings change.
 *
 * @param {Object} props
 * @param {Object} props.settings The settings as they stand on screen, saved or not.
 */
function Preview( { settings } ) {
	const frame = useRef();
	// The numeric settings are the ones the running snow can take.
	const detail = Object.fromEntries(
		RANGE_FIELDS.map( ( { key } ) => [ key, settings[ key ] ] )
	);

	// Tell the snow in the frame about the values on screen. See retune() in holiday-snow.js.
	const tune = () => {
		try {
			const view = frame.current.contentWindow;
			view.document
				.getElementById( 'a8csp-holiday-snow' )
				?.dispatchEvent(
					new view.CustomEvent( 'a8csp-holiday-snow-tune', {
						detail,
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
								'Move the pointer over the preview to stir the snow. It follows the settings as you change them, before you save.',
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
						<h2>{ __( 'When it snows', 'a8csp-holiday-snow' ) }</h2>
					</CardHeader>
					<CardBody>
						{ CHOICE_FIELDS.map(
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
						<h2>{ __( 'How it snows', 'a8csp-holiday-snow' ) }</h2>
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
