<?php
/**
 * Remove the plugin's saved settings when it is deleted.
 *
 * @package a8csp-holiday-snow
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'a8csp_holiday_snow' );
