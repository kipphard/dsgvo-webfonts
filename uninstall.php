<?php
/**
 * Plugin-Deinstallationsroutine: entfernt alle Plugin-Optionen aus der Datenbank.
 *
 * @package Kipphard\Dsgvo_Webfonts
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'kipphard_gdpr_webfonts_settings' );
delete_option( 'kipphard_gdpr_webfonts_last_report' );
wp_clear_scheduled_hook( 'kipphard_gdpr_webfonts_scheduled_scan' );
