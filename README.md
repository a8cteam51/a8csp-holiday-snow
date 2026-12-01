# Holiday Snow

A WordPress plugin that adds interactive snow to a site for the holiday season.

- **Flakes:** each flake has its own depth, size, fall speed and flutter. A breeze shifts direction and gusts now and then.
- **Pointer turbulence:** moving the pointer pushes the air along its path, so nearby flakes swirl for a couple of seconds.
- **Drift:** snow settles into a shallow drift along the bottom of the screen. If an element is fixed to the bottom of the screen, the drift sits on top of it.
- **Kicking the drift:** sweeping the pointer through the drift throws snow into the air, and it settles again.

The snow is drawn on a canvas by a script with no dependencies.

## Try it

[Open a test site in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/a8cteam51/a8csp-holiday-snow/trunk/blueprint.json&dock=full-width). It installs the plugin from `trunk`, shows the snow all year, and gives the page a dark background so the flakes show. A panel on the front end has the presets and the look and movement settings, so you can tune the snow while watching it. You are logged in, so the settings screen is there to try too.

The dark background and the panel come from `playground/test-site.php`, which only the blueprint loads. The plugin never loads it, and it is not in the release zip.

The `dock=full-width` part of the link puts Playground's own controls in a bar across the bottom, where they do not cover the drift.

## Install

Download `a8csp-holiday-snow.zip` from the [latest release](https://github.com/a8cteam51/a8csp-holiday-snow/releases/latest) and upload it under Plugins → Add New Plugin.

## When the snow shows

Activating the plugin turns the snow on for the snow season.

- **Season:** 1 December to 6 January in the northern hemisphere, and 1 June to 6 July in the southern hemisphere. The hemisphere comes from the site's timezone unless you set it, and you can set dates of your own.
- **Checked in the browser:** the date is checked in the visitor's browser, so a page served from a cache starts and stops snowing on the right day. Out of season a page loads one small script and nothing else.
- **Visitor's choice:** a button in the bottom corner lets a visitor turn the snow off. Their choice is remembered in their browser.
- **Reduced motion:** visitors who ask their system for reduced motion see no snow.
- **No JavaScript:** visitors without JavaScript see a plain CSS snowfall.
- **Jetpack's Holiday Snow:** on WordPress.com, Jetpack has its own CSS snow. While this plugin shows snow, it removes Jetpack's stylesheet, so only one snowfall shows.

## Settings

Settings → Holiday Snow has the settings, beside a live preview of the site's home page. The preview follows the look and movement settings as you change them, before you save, and it snows even out of season.

| Setting | What it does |
|---|---|
| Show the snow | During the snow season, between two dates of your own, all year, or never |
| Hemisphere | Worked out from the site timezone, or set to northern or southern |
| Pages without snow | Paths to keep clear, one per line, such as `/contact/`. A line ending in `*` covers everything under it, such as `/shop/*` |
| No snow on the WooCommerce cart and checkout | On by default. Shown when WooCommerce is active |
| On small screens | The same snow, half as much, or none, on screens narrower than 600 pixels |
| Show a button that turns the snow off | On by default. The button takes the flakes' colour |
| Presets | Seven sets of the look and movement settings to start from, such as Blizzard and Golden sparkle |
| Flake style | Soft flakes, pixels, crystals, stars, or emoji and symbols of your own (up to eight) |
| Flake colour | Any colour. Cleared, it is picked for you: white on a dark page, blue-grey on a light one |
| Flake size | How large the flakes are, 0.5 to 3 |
| Opacity | How solid the snow looks, 0.2 to 1 |
| Fall time | Seconds a flake takes to fall the height of the screen, 1 to 20 |
| Amount of snow | How many flakes fall, 0.1 to 5 |
| Wind | How strong the breeze and its gusts are, 0 to 3 |
| Drift depth | How deep the snow piles up, 0 to 4 |
| Drift build-up | How quickly the pile builds, 0 to 10 |
| Pointer turbulence | How hard the pointer stirs the air, 0 to 3 |

Flake size, opacity and the last five are multipliers, where 1 is the default. For the last four, 0 turns that part off.

"Pages without snow" matches the path WordPress resolved for the request, so it needs pretty permalinks.

## Filters

Each filter starts from the saved setting and has the last word.

| Filter | Value |
|---|---|
| `a8csp_holiday_snow_show` | Whether snow may fall on this page view |
| `a8csp_holiday_snow_season` | An array with the season's `start` and `end` days as `MM-DD`, or `null` for all year |
| `a8csp_holiday_snow_hemisphere` | `'north'` or `'south'` |
| `a8csp_holiday_snow_speed` | The fall time in seconds, 1 to 20 |
| `a8csp_holiday_snow_tuning` | An array with `flakes`, `size`, `opacity`, `wind`, `drift_depth`, `drift_speed` and `turbulence` |

Keep the snow off one kind of page:

```php
add_filter(
	'a8csp_holiday_snow_show',
	function ( $show ) {
		return is_singular( 'product' ) ? false : $show;
	}
);
```

Snow for all of December and January:

```php
add_filter(
	'a8csp_holiday_snow_season',
	function () {
		return array(
			'start' => '12-01',
			'end'   => '01-31',
		);
	}
);
```

Double the snow and turn the drift off:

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

The sources are in `src/` and are built with `@wordpress/scripts` into `build/`, minified. `build/` is committed so the plugin works straight from a checkout, so rebuild and commit it with any change to `src/`. CI fails if the committed build differs from a fresh one.

```sh
composer run-script packages-install
npm install
npm run build   # or: npm start, to rebuild on change
```

The lint and static-analysis setup comes from [a8csp-configs](https://github.com/a8cteam51/a8csp-configs), as in the A8C Special Projects plugin template.

```sh
composer lint:php   # PHPCS and PHPStan
npm run lint        # ESLint, Stylelint and package.json
composer format:php
npm run format
```

The shared PHPCS ruleset checks against PHP 8.5 and WordPress 7.1. This plugin supports PHP 7.4 and WordPress 6.6, so its composer scripts pass those floors to PHPCS, and `.phpstan.neon` sets the PHP version.

## Releases

Pushing a tag publishes a GitHub release with the plugin's zip, built fresh from the tag.

1. Set the new version in the header of `a8csp-holiday-snow.php` and in `package.json`, and merge that.
2. Tag that commit with the same version and push the tag: `git tag v1.2.0 && git push origin v1.2.0`.

The release fails if the tag and the header's version differ.

## Known limitations

- White flakes are hard to see on a white page.
- Tested in Chrome on macOS only.
- The CSS snowfall for visitors without JavaScript is always white, and goes by the server's date.
- Flakes blown sideways into the side of a fixed bar land on top of it.
- The preview needs the site's home page and its admin to be on the same origin to follow unsaved changes.

## Credits

The season logic and the CSS fallback come from the Holiday Snow feature in [Jetpack](https://github.com/Automattic/jetpack). The CSS snow is based on [a pen by Keith Clark](https://codepen.io/keithclark/pen/DjXzBw).
