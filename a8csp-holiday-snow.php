<?php
/**
 * Plugin Name: Holiday Snow
 * Description: Interactive snow for the holiday season: flakes the pointer can stir, and a drift that builds along the bottom of the screen.
 * Version: 1.2.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: WordPress Special Projects
 * Author URI: https://wpspecialprojects.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: a8csp-holiday-snow
 *
 * The season logic and the CSS fallback come from the Holiday Snow feature in Jetpack
 * (Automattic/jetpack, projects/packages/jetpack-mu-wpcom).
 *
 * @package a8csp-holiday-snow
 */

namespace A8C\SpecialProjects\HolidaySnow;

defined( 'ABSPATH' ) || exit;

// The one option the settings are saved in.
const OPTION = 'a8csp_holiday_snow';

// The plugin's main file, for building URLs to its other files.
const PLUGIN_FILE = __FILE__;

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/frontend.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
}
