<?php
/**
 * Gemeinsame Hilfsmethoden: Capability-Prüfung, Dienst-Klassifikation, Einstellungen.
 *
 * @package Kipphard\Dsgvo_Webfonts
 */

namespace Kipphard\Dsgvo_Webfonts;

defined( 'ABSPATH' ) || exit;

/**
 * Statische Hilfsmethoden, die im gesamten Plugin genutzt werden.
 */
class Helpers {

	/** Berechtigung für alle Admin-Aktionen. */
	const CAP = 'manage_options';

	/** Option-Key für die Plugin-Einstellungen. */
	const OPT_SETTINGS = 'kipphard_gdpr_webfonts_settings';

	/** Option-Key für den letzten Scan-Bericht. */
	const OPT_LAST_REPORT = 'kipphard_gdpr_webfonts_last_report';

	/** Maximale Anzahl gescannter URLs in der Free-Version. */
	const MAX_FREE_URLS = 5;

	/**
	 * Sichert einen Admin-POST-Request ab: Berechtigung + Nonce. Bricht bei Fehler ab.
	 *
	 * @param string $action Nonce-Aktion.
	 * @param string $field  Name des Nonce-Feldes.
	 */
	public static function guard_post( $action, $field = '_wpnonce' ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'kipphard-gdpr-webfonts' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action, $field );
	}

	/**
	 * Standard-Einstellungen des Plugins.
	 *
	 * @return array<string,bool>
	 */
	public static function default_settings() {
		return array(
			'remove_google_fonts' => false,
			'disable_emojis'      => false,
			'disable_gravatar'    => false,
		);
	}

	/**
	 * Aktuelle Einstellungen aus der Datenbank, mit Defaults zusammengeführt.
	 *
	 * @return array<string,bool>
	 */
	public static function get_settings() {
		$saved = wp_parse_args(
			(array) get_option( self::OPT_SETTINGS, array() ),
			self::default_settings()
		);
		return array(
			'remove_google_fonts' => (bool) $saved['remove_google_fonts'],
			'disable_emojis'      => (bool) $saved['disable_emojis'],
			'disable_gravatar'    => (bool) $saved['disable_gravatar'],
		);
	}

	/**
	 * Bereinigt die Einstellungen aus dem POST-Array (Checkboxen).
	 *
	 * @param array<string,mixed> $raw Rohe $_POST-Daten.
	 * @return array<string,bool>
	 */
	public static function sanitize_settings( array $raw ) {
		return array(
			'remove_google_fonts' => ! empty( $raw['remove_google_fonts'] ),
			'disable_emojis'      => ! empty( $raw['disable_emojis'] ),
			'disable_gravatar'    => ! empty( $raw['disable_gravatar'] ),
		);
	}

	/**
	 * Bekannte externe Dienste mit Klassifikations-Metadaten.
	 * Jeder Eintrag enthält: label, category, risk, patterns (Teilstring-Matching), hint.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function known_services() {
		return array(
			'google_fonts'      => array(
				'label'    => __( 'Google Fonts', 'kipphard-gdpr-webfonts' ),
				'category' => 'fonts',
				'risk'     => 'high',
				'patterns' => array( 'fonts.googleapis.com', 'fonts.gstatic.com' ),
				'hint'     => __( 'Host fonts locally or remove them. (LG München I, Az. 3 O 17493/20)', 'kipphard-gdpr-webfonts' ),
			),
			'google_analytics'  => array(
				'label'    => __( 'Google Analytics / GA4', 'kipphard-gdpr-webfonts' ),
				'category' => 'analytics',
				'risk'     => 'high',
				'patterns' => array( 'google-analytics.com', 'analytics.google.com', 'googletagmanager.com/gtag' ),
				'hint'     => __( 'Load only after consent or use a cookie-free alternative (e.g. Matomo, Plausible)', 'kipphard-gdpr-webfonts' ),
			),
			'google_tag_manager' => array(
				'label'    => __( 'Google Tag Manager', 'kipphard-gdpr-webfonts' ),
				'category' => 'analytics',
				'risk'     => 'high',
				'patterns' => array( 'googletagmanager.com' ),
				'hint'     => __( 'Load only after consent', 'kipphard-gdpr-webfonts' ),
			),
			'google_ads'        => array(
				'label'    => __( 'Google Ads / DoubleClick', 'kipphard-gdpr-webfonts' ),
				'category' => 'analytics',
				'risk'     => 'high',
				'patterns' => array( 'googlesyndication.com', 'doubleclick.net', 'googleadservices.com' ),
				'hint'     => __( 'Load only after consent', 'kipphard-gdpr-webfonts' ),
			),
			'youtube'           => array(
				'label'    => __( 'YouTube', 'kipphard-gdpr-webfonts' ),
				'category' => 'embed',
				'risk'     => 'high',
				'patterns' => array( 'youtube.com/embed', 'youtu.be', 'i.ytimg.com', 'youtube.com' ),
				'hint'     => __( 'Use youtube-nocookie.com or a click-to-load placeholder', 'kipphard-gdpr-webfonts' ),
			),
			'vimeo'             => array(
				'label'    => __( 'Vimeo', 'kipphard-gdpr-webfonts' ),
				'category' => 'embed',
				'risk'     => 'medium',
				'patterns' => array( 'player.vimeo.com', 'vimeo.com' ),
				'hint'     => __( 'Set dnt=1 or use a placeholder', 'kipphard-gdpr-webfonts' ),
			),
			'google_maps'       => array(
				'label'    => __( 'Google Maps', 'kipphard-gdpr-webfonts' ),
				'category' => 'maps',
				'risk'     => 'high',
				'patterns' => array( 'maps.googleapis.com', 'maps.google.com', 'google.com/maps' ),
				'hint'     => __( 'Static map or placeholder with consent', 'kipphard-gdpr-webfonts' ),
			),
			'gravatar'          => array(
				'label'    => __( 'Gravatar', 'kipphard-gdpr-webfonts' ),
				'category' => 'avatar',
				'risk'     => 'medium',
				'patterns' => array( 'gravatar.com' ),
				'hint'     => __( 'Use local default avatars', 'kipphard-gdpr-webfonts' ),
			),
			'recaptcha'         => array(
				'label'    => __( 'Google reCAPTCHA', 'kipphard-gdpr-webfonts' ),
				'category' => 'captcha',
				'risk'     => 'high',
				'patterns' => array( 'google.com/recaptcha', 'recaptcha.net', 'gstatic.com/recaptcha' ),
				'hint'     => __( 'hCaptcha / Friendly Captcha or load only after consent', 'kipphard-gdpr-webfonts' ),
			),
			'facebook'          => array(
				'label'    => __( 'Facebook / Meta Pixel', 'kipphard-gdpr-webfonts' ),
				'category' => 'social',
				'risk'     => 'high',
				'patterns' => array( 'connect.facebook.net', 'facebook.com/tr' ),
				'hint'     => __( 'Load only after consent', 'kipphard-gdpr-webfonts' ),
			),
			'hotjar'            => array(
				'label'    => __( 'Hotjar', 'kipphard-gdpr-webfonts' ),
				'category' => 'analytics',
				'risk'     => 'high',
				'patterns' => array( 'hotjar.com', 'hotjar.io' ),
				'hint'     => __( 'Load only after consent', 'kipphard-gdpr-webfonts' ),
			),
			'fontawesome'       => array(
				'label'    => __( 'Font Awesome (Icon CDN)', 'kipphard-gdpr-webfonts' ),
				'category' => 'fonts',
				'risk'     => 'medium',
				'patterns' => array( 'use.fontawesome.com', 'kit.fontawesome.com' ),
				'hint'     => __( 'Host icons locally', 'kipphard-gdpr-webfonts' ),
			),
			'js_cdn'            => array(
				'label'    => __( 'JavaScript CDN (jQuery, cdnjs, jsDelivr, unpkg)', 'kipphard-gdpr-webfonts' ),
				'category' => 'cdn',
				'risk'     => 'medium',
				'patterns' => array( 'code.jquery.com', 'cdnjs.cloudflare.com', 'cdn.jsdelivr.net', 'unpkg.com' ),
				'hint'     => __( 'Serve libraries locally', 'kipphard-gdpr-webfonts' ),
			),
			'wp_emoji'          => array(
				'label'    => __( 'WordPress Emojis (s.w.org)', 'kipphard-gdpr-webfonts' ),
				'category' => 'cdn',
				'risk'     => 'low',
				'patterns' => array( 's.w.org/images/core/emoji' ),
				'hint'     => __( 'Disable WordPress emoji script', 'kipphard-gdpr-webfonts' ),
			),
		);
	}

	/**
	 * Klassifiziert eine externe URL anhand der bekannten Dienste.
	 *
	 * @param string $url Zu prüfende URL.
	 * @return string Service-Key oder 'other'.
	 */
	public static function classify_url( $url ) {
		$lower    = strtolower( $url );
		$services = self::known_services();
		foreach ( $services as $key => $service ) {
			foreach ( $service['patterns'] as $pattern ) {
				if ( false !== strpos( $lower, $pattern ) ) {
					return $key;
				}
			}
		}
		return 'other';
	}

	/**
	 * Gewichtung eines Risiko-Levels für die Sortierung.
	 *
	 * @param string $risk 'high'|'medium'|'low'.
	 * @return int
	 */
	public static function risk_weight( $risk ) {
		$weights = array(
			'high'   => 3,
			'medium' => 2,
			'low'    => 1,
		);
		return isset( $weights[ $risk ] ) ? $weights[ $risk ] : 1;
	}

	/**
	 * Übersetzte Bezeichnung eines Risiko-Levels.
	 *
	 * @param string $risk 'high'|'medium'|'low'.
	 * @return string
	 */
	public static function risk_label( $risk ) {
		$labels = array(
			'high'   => __( 'High', 'kipphard-gdpr-webfonts' ),
			'medium' => __( 'Medium', 'kipphard-gdpr-webfonts' ),
			'low'    => __( 'Low', 'kipphard-gdpr-webfonts' ),
		);
		return isset( $labels[ $risk ] ) ? $labels[ $risk ] : $risk;
	}

	/**
	 * Übersetzte Bezeichnung einer Kategorie.
	 *
	 * @param string $cat Kategorie-Key.
	 * @return string
	 */
	public static function category_label( $cat ) {
		$labels = array(
			'fonts'     => __( 'Fonts', 'kipphard-gdpr-webfonts' ),
			'analytics' => __( 'Analytics / Tracking', 'kipphard-gdpr-webfonts' ),
			'embed'     => __( 'Embed', 'kipphard-gdpr-webfonts' ),
			'maps'      => __( 'Maps', 'kipphard-gdpr-webfonts' ),
			'avatar'    => __( 'Avatar', 'kipphard-gdpr-webfonts' ),
			'captcha'   => __( 'CAPTCHA', 'kipphard-gdpr-webfonts' ),
			'social'    => __( 'Social Media', 'kipphard-gdpr-webfonts' ),
			'cdn'       => __( 'CDN / Scripts', 'kipphard-gdpr-webfonts' ),
			'other'     => __( 'Other', 'kipphard-gdpr-webfonts' ),
		);
		return isset( $labels[ $cat ] ) ? $labels[ $cat ] : $cat;
	}
}
