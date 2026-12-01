# Holiday Snow

A WordPress plugin that adds interactive snow to a site for the holiday season.

- **Flakes:** each flake has its own depth, size, fall speed and flutter. A breeze shifts direction and gusts now and then.
- **Pointer turbulence:** moving the pointer pushes the air along its path, so nearby flakes swirl for a couple of seconds.
- **Drift:** snow settles into a shallow drift along the bottom of the screen. If an element is fixed to the bottom of the screen, the drift sits on top of it.
- **Kicking the drift:** sweeping the pointer through the drift throws snow into the air, and it settles again.

The snow is drawn on a canvas by `assets/holiday-snow.js`, which has no dependencies.

## When the snow shows

Activating the plugin turns the snow on. There is no settings screen.

- **Season:** 1 December to 6 January in the northern hemisphere, and 1 June to 6 July in the southern hemisphere. The hemisphere comes from the site's timezone.
- **Reduced motion:** visitors who ask their system for reduced motion see no snow.
- **No JavaScript:** visitors without JavaScript see a plain CSS snowfall.
- **Jetpack's Holiday Snow:** on WordPress.com, Jetpack has its own CSS snow. While this plugin shows snow, it removes Jetpack's stylesheet, so only one snowfall shows.

## Filters

| Filter | Value | Default |
|---|---|---|
| `a8csp_holiday_snow_show` | Whether snow falls on this page view | `true` during the season |
| `a8csp_holiday_snow_hemisphere` | `'north'` or `'south'` | Worked out from the timezone |
| `a8csp_holiday_snow_speed` | Seconds a flake takes to fall the height of the screen, 1 to 20 | `9` |
| `a8csp_holiday_snow_tuning` | Multipliers for the snow's behaviour (see below) | All `1` |

Show the snow all year, for example while developing:

```php
add_filter( 'a8csp_holiday_snow_show', '__return_true' );
```

Each tuning value is a multiplier, where 1 is the default and 0 turns that part off.

| Key | Scales | Range |
|---|---|---|
| `flakes` | How many flakes fall | 0.1 to 3 |
| `drift_depth` | How deep the snow piles up | 0 to 4 |
| `drift_speed` | How quickly the pile builds | 0 to 10 |
| `turbulence` | How hard the pointer stirs the air | 0 to 3 |

```php
add_filter(
	'a8csp_holiday_snow_tuning',
	function ( $tuning ) {
		$tuning['flakes']      = 2;
		$tuning['drift_depth'] = 0;
		return $tuning;
	}
);
```

## Development

The script is loaded as it is written. Only the stylesheet has a build step, and the built `assets/holiday-snow.css` is committed so the plugin works straight from a checkout.

```sh
npm install
npm run build   # or: npm run watch
```

## Known limitations

- White flakes are hard to see on a white page.
- Tested in Chrome on macOS only.
- Flakes blown sideways into the side of a fixed bar land on top of it.

## Credits

The season logic and the CSS fallback come from the Holiday Snow feature in [Jetpack](https://github.com/Automattic/jetpack). The CSS snow is based on [a pen by Keith Clark](https://codepen.io/keithclark/pen/DjXzBw).
