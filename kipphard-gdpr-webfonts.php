<?php
/**
 * Plugin Name:       Kipphard GDPR Web Fonts
 * Plugin URI:        https://kipphard.com/products/dsgvo-webfonts
 * Description:       Scans your rendered HTML for external requests (Google Fonts, Analytics, YouTube, Maps, Gravatar, reCAPTCHA …) that transfer personal data to third parties, and provides actionable GDPR fixes. Honest scan — no cookie-banner overlay.
 * Version:           0.4.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            André Kipphard
 * Author URI:        https://kipphard.com
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kipphard-gdpr-webfonts
 * Domain Path:       /languages
 *
 * @package Kipphard\Dsgvo_Webfonts
 */

defined( 'ABSPATH' ) || exit;

define( 'KIPPHARD_GDPR_WEBFONTS_VERSION', '0.4.0' );
define( 'KIPPHARD_GDPR_WEBFONTS_FILE', __FILE__ );
define( 'KIPPHARD_GDPR_WEBFONTS_DIR', plugin_dir_path( __FILE__ ) );
define( 'KIPPHARD_GDPR_WEBFONTS_URL', plugin_dir_url( __FILE__ ) );
define( 'KIPPHARD_GDPR_WEBFONTS_SLUG', 'kipphard-gdpr-webfonts' );

/**
 * Minimaler PSR-4-Autoloader für den Namespace Kipphard\Dsgvo_Webfonts\.
 * Kipphard\Dsgvo_Webfonts\Foo_Bar -> includes/class-foo-bar.php
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'Kipphard\\Dsgvo_Webfonts\\';
		if ( strncmp( $class, $prefix, strlen( $prefix ) ) !== 0 ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$file     = 'class-' . strtolower( str_replace( '_', '-', $relative ) ) . '.php';
		$path     = KIPPHARD_GDPR_WEBFONTS_DIR . 'includes/' . $file;
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

// Shared design system (kip-ui). Injected into the build at /shared by build-zip;
// guarded so the plugin still runs unstyled if it's absent.
$kipphard_gdpr_webfonts_shared_autoload = KIPPHARD_GDPR_WEBFONTS_DIR . 'shared/autoload.php';
if ( is_readable( $kipphard_gdpr_webfonts_shared_autoload ) ) {
	require_once $kipphard_gdpr_webfonts_shared_autoload;
}

register_activation_hook( __FILE__, array( '\Kipphard\Dsgvo_Webfonts\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\Kipphard\Dsgvo_Webfonts\Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\Kipphard\Dsgvo_Webfonts\Plugin::instance()->boot();
	}
);
