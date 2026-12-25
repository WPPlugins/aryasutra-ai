<?php
/**
 * Plugin Name:       AryaSutra AI – Chatbot, Content Studio & MCP
 * Plugin URI:        https://aryawp.in/plugins/aryasutra/
 * Description:       BYOK AI chatbot, Content Studio, Admin AI Workspace, and direct WordPress MCP server with Draft-Only safety and 1-click Undo.
 * Version:           1.0.4
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            AryaWP
 * Author URI:        https://aryawp.in/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aryasutra-ai
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'aryasutra_ai_activate' ) ) {
	/**
	 * Activation hook: cleanly deactivate legacy `aryasutra/aryasutra.php` if still active
	 * (preventing duplicate class/function collisions while preserving all saved options),
	 * and seed default options without autoloading logs.
	 */
	function aryasutra_ai_activate() {
		if ( ! function_exists( 'is_plugin_active' ) || ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( function_exists( 'is_plugin_active' ) && is_plugin_active( 'aryasutra/aryasutra.php' ) ) {
			deactivate_plugins( 'aryasutra/aryasutra.php', true );
		}

		$option_key  = defined( 'ARYASUTRA_OPTION_KEY' ) ? ARYASUTRA_OPTION_KEY : 'aryasutra_settings';
		$history_key = defined( 'ARYASUTRA_HISTORY_KEY' ) ? ARYASUTRA_HISTORY_KEY : 'aryasutra_mcp_history';
		$logs_key    = defined( 'ARYASUTRA_LOGS_KEY' ) ? ARYASUTRA_LOGS_KEY : 'aryasutra_usage_logs';

		if ( ! class_exists( 'AryaSutra_Core' ) && file_exists( plugin_dir_path( __FILE__ ) . 'includes/class-aryasutra-core.php' ) ) {
			require_once plugin_dir_path( __FILE__ ) . 'includes/class-aryasutra-core.php';
		}

		if ( false === get_option( $option_key ) && class_exists( 'AryaSutra_Core' ) ) {
			$core = new AryaSutra_Core();
			add_option( $option_key, $core->get_default_settings(), '', false );
		}
		if ( false === get_option( $history_key ) ) {
			add_option( $history_key, array(), '', false );
		}
		if ( false === get_option( $logs_key ) ) {
			add_option( $logs_key, array(), '', false );
		}
	}
}
register_activation_hook( __FILE__, 'aryasutra_ai_activate' );

// If a legacy copy (e.g., aryasutra/aryasutra.php) is already loaded in this request,
// avoid redeclaring constants, classes, or hooks; aryasutra_ai_activate() deactivates it cleanly.
if ( defined( 'ARYASUTRA_PLUGIN_FILE' ) && ARYASUTRA_PLUGIN_FILE !== __FILE__ ) {
	return;
}

if ( ! defined( 'ARYASUTRA_VERSION' ) ) {
	define( 'ARYASUTRA_VERSION', '1.0.4' );
}
if ( ! defined( 'ARYASUTRA_PLUGIN_FILE' ) ) {
	define( 'ARYASUTRA_PLUGIN_FILE', __FILE__ );
}
if ( ! defined( 'ARYASUTRA_PLUGIN_DIR' ) ) {
	define( 'ARYASUTRA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}
if ( ! defined( 'ARYASUTRA_PLUGIN_URL' ) ) {
	define( 'ARYASUTRA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}
if ( ! defined( 'ARYASUTRA_OPTION_KEY' ) ) {
	define( 'ARYASUTRA_OPTION_KEY', 'aryasutra_settings' );
}
if ( ! defined( 'ARYASUTRA_HISTORY_KEY' ) ) {
	define( 'ARYASUTRA_HISTORY_KEY', 'aryasutra_mcp_history' );
}
if ( ! defined( 'ARYASUTRA_LOGS_KEY' ) ) {
	define( 'ARYASUTRA_LOGS_KEY', 'aryasutra_usage_logs' );
}

require_once ARYASUTRA_PLUGIN_DIR . 'includes/class-aryasutra-core.php';
require_once ARYASUTRA_PLUGIN_DIR . 'includes/class-aryasutra-chatbot.php';
require_once ARYASUTRA_PLUGIN_DIR . 'includes/class-aryasutra-mcp.php';
require_once ARYASUTRA_PLUGIN_DIR . 'includes/class-aryasutra-content.php';
require_once ARYASUTRA_PLUGIN_DIR . 'admin/class-aryasutra-admin.php';

if ( ! function_exists( 'aryasutra_ai_init' ) ) {
	/**
	 * Initialize AryaSutra AI components.
	 */
	function aryasutra_ai_init() {
		$core    = new AryaSutra_Core();
		$chatbot = new AryaSutra_Chatbot( $core );
		$mcp     = new AryaSutra_MCP( $core );
		$content = new AryaSutra_Content( $core );

		$chatbot->init();
		$mcp->init();
		$content->init();

		if ( is_admin() ) {
			$admin = new AryaSutra_Admin( $core, $mcp );
			$admin->init();
		}
	}
}
add_action( 'plugins_loaded', 'aryasutra_ai_init' );
