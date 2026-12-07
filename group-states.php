<?php
/**
 * Plugin Name: Group States
 * Description: Adds native interaction-state controls to Group blocks.
 * Version: 0.1.0
 * Author: Rob Migchels
 * Author URI: https://robmigchels.com
 * Requires at least: 7.1
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: group-states
 *
 * @package group-states
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'muplugins_loaded',
	static function () {
		if ( ! function_exists( 'iBrains\IMP\Group_States\editor_script_src' ) ) {
			require_once __DIR__ . '/group-states/group-states.php';
		}
	}
);
