<?php
/**
 * WordPress-Admin-UI: Menüs, Seiten und POST-Handler.
 *
 * @package Kipphard\Dsgvo_Webfonts
 */

namespace Kipphard\Dsgvo_Webfonts;

defined( 'ABSPATH' ) || exit;

/**
 * Registriert Admin-Menüs und verarbeitet Formular-Übermittlungen.
 */
class Admin {

	/**
	 * Alle WordPress-Hooks für den Admin-Bereich registrieren.
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_kipphard_gdpr_webfonts_run_scan', array( $this, 'handle_run_scan' ) );
		add_action( 'admin_post_kipphard_gdpr_webfonts_save_settings', array( $this, 'handle_save_settings' ) );
	}

	/**
	 * Hauptmenü und Untermenüs registrieren.
	 */
	public function register_menus() {
		add_menu_page(
			__( 'GDPR Webfonts', 'kipphard-gdpr-webfonts' ),
			__( 'GDPR Webfonts', 'kipphard-gdpr-webfonts' ),
			Helpers::CAP,
			KIPPHARD_GDPR_WEBFONTS_SLUG,
			array( $this, 'render_dashboard' ),
			'dashicons-shield',
			80
		);

		add_submenu_page(
			KIPPHARD_GDPR_WEBFONTS_SLUG,
			__( 'Dashboard', 'kipphard-gdpr-webfonts' ),
			__( 'Dashboard', 'kipphard-gdpr-webfonts' ),
			Helpers::CAP,
			KIPPHARD_GDPR_WEBFONTS_SLUG,
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			KIPPHARD_GDPR_WEBFONTS_SLUG,
			__( 'Settings', 'kipphard-gdpr-webfonts' ),
			__( 'Settings', 'kipphard-gdpr-webfonts' ),
			Helpers::CAP,
			'kipphard-gdpr-webfonts-settings',
			array( $this, 'render_settings' )
		);
	}

	/**
	 * CSS und JS nur auf Plugin-Admin-Seiten einbinden.
	 *
	 * @param string $hook Aktueller Admin-Seiten-Hook-Suffix.
	 */
	public function enqueue_assets( $hook ) {
		$plugin_hooks = array(
			'toplevel_page_' . KIPPHARD_GDPR_WEBFONTS_SLUG,
			KIPPHARD_GDPR_WEBFONTS_SLUG . '_page_kipphard-gdpr-webfonts-settings',
		);
		if ( ! in_array( $hook, $plugin_hooks, true ) ) {
			return;
		}
		wp_enqueue_style(
			'dwf-admin',
			KIPPHARD_GDPR_WEBFONTS_URL . 'assets/admin.css',
			array(),
			KIPPHARD_GDPR_WEBFONTS_VERSION
		);
		if ( is_readable( KIPPHARD_GDPR_WEBFONTS_DIR . 'shared/kip-admin.css' ) ) {
			wp_enqueue_style( 'kip-admin', KIPPHARD_GDPR_WEBFONTS_URL . 'shared/kip-admin.css', array(), KIPPHARD_GDPR_WEBFONTS_VERSION );
		}
		wp_enqueue_script(
			'dwf-admin',
			KIPPHARD_GDPR_WEBFONTS_URL . 'assets/admin.js',
			array(),
			KIPPHARD_GDPR_WEBFONTS_VERSION,
			true
		);
	}

	// -------------------------------------------------------------------------
	// POST-Handler
	// -------------------------------------------------------------------------

	/**
	 * Verarbeitet die "Scan starten"-Formularübermittlung. Scannt die gesamte
	 * Website (Startseite + alle veröffentlichten Seiten/Beiträge, gedeckelt bei
	 * 200 URLs als Performance-Schutzgrenze) — gleicher Umfang für alle Nutzer.
	 */
	public function handle_run_scan() {
		Helpers::guard_post( 'kipphard_gdpr_webfonts_run_scan' );

		$report = ( new Scanner() )->scan( Scanner::urls() );
		update_option( Helpers::OPT_LAST_REPORT, $report );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => KIPPHARD_GDPR_WEBFONTS_SLUG,
					'notice' => 'scan_done',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Speichert die Plugin-Einstellungen.
	 */
	public function handle_save_settings() {
		Helpers::guard_post( 'kipphard_gdpr_webfonts_save_settings' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified in Helpers::guard_post() above.
		update_option( Helpers::OPT_SETTINGS, Helpers::sanitize_settings( $_POST ) );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'   => 'kipphard-gdpr-webfonts-settings',
					'notice' => 'saved',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	// -------------------------------------------------------------------------
	// Seiten-Renderer
	// -------------------------------------------------------------------------

	/**
	 * Rendert die Dashboard-Seite.
	 */
	public function render_dashboard() {
		if ( ! current_user_can( Helpers::CAP ) ) {
			return;
		}

		$report = get_option( Helpers::OPT_LAST_REPORT );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display value, no state change.
		$notice = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : '';
		?>
		<div class="wrap kip-admin dwf-wrap">
			<h1><?php esc_html_e( 'GDPR Webfonts & External Requests', 'kipphard-gdpr-webfonts' ); ?><span class="kip-admin__suite">Kipphard</span></h1>

			<?php if ( 'scan_done' === $notice ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Scan complete. Results are shown below.', 'kipphard-gdpr-webfonts' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="dwf-scan-box">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="dwf-scan-form">
					<input type="hidden" name="action" value="kipphard_gdpr_webfonts_run_scan">
					<?php wp_nonce_field( 'kipphard_gdpr_webfonts_run_scan' ); ?>
					<button type="submit" class="button button-primary dwf-scan-btn">
						<?php esc_html_e( 'Start scan', 'kipphard-gdpr-webfonts' ); ?>
					</button>
					<span class="dwf-scan-running" style="display:none;">
						<?php esc_html_e( 'Scanning …', 'kipphard-gdpr-webfonts' ); ?>
					</span>
					<p class="description">
						<?php esc_html_e( 'Scans your home page and all your published pages and posts (up to 200 URLs).', 'kipphard-gdpr-webfonts' ); ?>
						<?php if ( ! class_exists( __NAMESPACE__ . '\\Pro' ) ) : ?>
							<a href="https://kipphard.com/products/dsgvo-webfonts" target="_blank" rel="noopener noreferrer">
								<?php esc_html_e( 'Get automatic scheduled scans with Pro →', 'kipphard-gdpr-webfonts' ); ?>
							</a>
						<?php endif; ?>
					</p>
				</form>
			</div>

			<?php if ( empty( $report ) ) : ?>
				<div class="dwf-empty-state">
					<span class="dashicons dashicons-shield dwf-empty-icon"></span>
					<h2><?php esc_html_e( 'No scan performed yet', 'kipphard-gdpr-webfonts' ); ?></h2>
					<p>
						<?php esc_html_e( 'Click "Start scan" to check the rendered HTML of your pages for external requests. The plugin detects services such as Google Fonts, Analytics, YouTube, Gravatar, and others that transmit personal data to third parties.', 'kipphard-gdpr-webfonts' ); ?>
					</p>
					<p class="dwf-disclaimer">
						<strong><?php esc_html_e( 'Note:', 'kipphard-gdpr-webfonts' ); ?></strong>
						<?php esc_html_e( 'Static scan of the delivered HTML – requests loaded dynamically via JavaScript may not be detected. Not a substitute for legal advice.', 'kipphard-gdpr-webfonts' ); ?>
					</p>
				</div>
			<?php else : ?>
				<?php $this->render_report( $report ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Rendert den Scan-Bericht.
	 *
	 * @param array<string,mixed> $report Bericht-Array aus dem Scanner.
	 */
	private function render_report( array $report ) {
		$findings       = isset( $report['findings'] ) ? (array) $report['findings'] : array();
		$counts         = isset( $report['counts'] ) ? (array) $report['counts'] : array( 'high' => 0, 'medium' => 0, 'low' => 0 );
		$total_services = isset( $report['total_services'] ) ? (int) $report['total_services'] : 0;
		$total_requests = isset( $report['total_requests'] ) ? (int) $report['total_requests'] : 0;
		$scanned_at     = isset( $report['scanned_at'] ) ? (int) $report['scanned_at'] : 0;

		// Höchstes Risiko-Level ermitteln.
		$overall_risk = 'low';
		if ( ! empty( $counts['high'] ) ) {
			$overall_risk = 'high';
		} elseif ( ! empty( $counts['medium'] ) ) {
			$overall_risk = 'medium';
		}
		?>
		<div class="dwf-report">

			<div class="dwf-summary-row">
				<span class="dwf-badge dwf-badge-<?php echo esc_attr( $overall_risk ); ?>">
					<?php
					printf(
						/* translators: %s: Risiko-Level (Hoch/Mittel/Niedrig) */
						esc_html__( 'Overall risk: %s', 'kipphard-gdpr-webfonts' ),
						esc_html( Helpers::risk_label( $overall_risk ) )
					);
					?>
				</span>
				<span class="dwf-summary-stat">
					<?php
					printf(
						/* translators: %d: Anzahl erkannter Dienste */
						esc_html__( '%d external service(s)', 'kipphard-gdpr-webfonts' ),
						(int) $total_services
					);
					?>
				</span>
				<span class="dwf-summary-stat">
					<?php
					printf(
						/* translators: %d: Gesamtanzahl externer Anfragen */
						esc_html__( '%d external request(s)', 'kipphard-gdpr-webfonts' ),
						(int) $total_requests
					);
					?>
				</span>
				<?php if ( $scanned_at > 0 ) : ?>
					<span class="dwf-summary-stat">
						<?php
						printf(
							/* translators: %s: Datum und Uhrzeit des Scans */
							esc_html__( 'Scanned on: %s', 'kipphard-gdpr-webfonts' ),
							esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $scanned_at ) )
						);
						?>
					</span>
				<?php endif; ?>
			</div>

			<p class="dwf-disclaimer">
				<strong><?php esc_html_e( 'Note:', 'kipphard-gdpr-webfonts' ); ?></strong>
				<?php esc_html_e( 'Static scan of the delivered HTML – requests loaded dynamically via JavaScript may not be detected. Not a substitute for legal advice.', 'kipphard-gdpr-webfonts' ); ?>
			</p>

			<?php if ( empty( $findings ) ) : ?>
				<div class="dwf-no-findings">
					<p><?php esc_html_e( 'No external requests detected. Please still check manually for JavaScript-based requests.', 'kipphard-gdpr-webfonts' ); ?></p>
				</div>
			<?php else : ?>
				<h2><?php esc_html_e( 'Detected external services', 'kipphard-gdpr-webfonts' ); ?></h2>
				<div class="dwf-finding-list">
					<?php foreach ( $findings as $finding ) : ?>
						<?php
						$risk     = isset( $finding['risk'] ) ? sanitize_key( $finding['risk'] ) : 'medium';
						$category = isset( $finding['category'] ) ? sanitize_key( $finding['category'] ) : 'other';
						$label    = isset( $finding['label'] ) ? $finding['label'] : '';
						$hint     = isset( $finding['hint'] ) ? $finding['hint'] : '';
						$count    = isset( $finding['count'] ) ? (int) $finding['count'] : 0;
						$samples  = isset( $finding['samples'] ) ? (array) $finding['samples'] : array();
						?>
						<div class="dwf-finding-card dwf-card-<?php echo esc_attr( $risk ); ?>">
							<div class="dwf-finding-header">
								<span class="dwf-badge dwf-badge-<?php echo esc_attr( $risk ); ?>">
									<?php echo esc_html( Helpers::risk_label( $risk ) ); ?>
								</span>
								<span class="dwf-category-chip">
									<?php echo esc_html( Helpers::category_label( $category ) ); ?>
								</span>
								<strong class="dwf-finding-label"><?php echo esc_html( $label ); ?></strong>
								<span class="dwf-finding-count">
									<?php
									printf(
										/* translators: %d: Anzahl Anfragen */
										esc_html__( '%d request(s)', 'kipphard-gdpr-webfonts' ),
										$count
									);
									?>
								</span>
							</div>
							<div class="dwf-finding-body">
								<?php if ( '' !== $hint ) : ?>
									<p class="dwf-finding-hint">
										<strong><?php esc_html_e( 'Recommendation:', 'kipphard-gdpr-webfonts' ); ?></strong>
										<?php echo esc_html( $hint ); ?>
									</p>
								<?php endif; ?>
								<?php if ( ! empty( $samples ) ) : ?>
									<details class="dwf-samples-wrap">
										<summary><?php esc_html_e( 'Show example URLs', 'kipphard-gdpr-webfonts' ); ?></summary>
										<ul class="dwf-sample-list">
											<?php foreach ( $samples as $sample_url ) : ?>
												<li>
													<a href="<?php echo esc_url( $sample_url ); ?>" target="_blank" rel="noopener noreferrer nofollow">
														<?php echo esc_html( $sample_url ); ?>
													</a>
												</li>
											<?php endforeach; ?>
										</ul>
									</details>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<div class="dwf-quick-actions card">
				<h2><?php esc_html_e( 'Quick actions', 'kipphard-gdpr-webfonts' ); ?></h2>
				<p>
					<?php esc_html_e( 'Some common requests can be disabled or replaced locally directly via the plugin settings.', 'kipphard-gdpr-webfonts' ); ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=kipphard-gdpr-webfonts-settings' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'Go to settings', 'kipphard-gdpr-webfonts' ); ?>
					</a>
				</p>
			</div>

		</div>
		<?php
	}

	/**
	 * Rendert die Einstellungsseite.
	 */
	public function render_settings() {
		if ( ! current_user_can( Helpers::CAP ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display value, no state change.
		$notice   = isset( $_GET['notice'] ) ? sanitize_key( $_GET['notice'] ) : '';
		$settings = Helpers::get_settings();
		?>
		<div class="wrap kip-admin dwf-wrap">
			<h1><?php esc_html_e( 'Settings', 'kipphard-gdpr-webfonts' ); ?><span class="kip-admin__suite">Kipphard</span></h1>

			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Settings saved.', 'kipphard-gdpr-webfonts' ); ?></p>
				</div>
			<?php endif; ?>

			<div class="dwf-settings-info card">
				<h2><?php esc_html_e( 'Free version', 'kipphard-gdpr-webfonts' ); ?></h2>
				<p>
					<?php esc_html_e( 'The free version scans your entire site (home page plus all published pages and posts, up to 200 URLs) and provides basic quick actions for common GDPR issues.', 'kipphard-gdpr-webfonts' ); ?>
				</p>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="kipphard_gdpr_webfonts_save_settings">
				<?php wp_nonce_field( 'kipphard_gdpr_webfonts_save_settings' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<?php esc_html_e( 'Remove Google Fonts', 'kipphard-gdpr-webfonts' ); ?>
						</th>
						<td>
							<label>
								<input type="checkbox" name="remove_google_fonts" value="1"
									<?php checked( $settings['remove_google_fonts'] ); ?>>
								<?php esc_html_e( 'Remove Google Fonts (external → no request to Google)', 'kipphard-gdpr-webfonts' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Removes all external Google Fonts requests from the HTML (<link> tags, @import). Make sure you host the fonts locally or use alternative fonts.', 'kipphard-gdpr-webfonts' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php esc_html_e( 'Disable WordPress emojis', 'kipphard-gdpr-webfonts' ); ?>
						</th>
						<td>
							<label>
								<input type="checkbox" name="disable_emojis" value="1"
									<?php checked( $settings['disable_emojis'] ); ?>>
								<?php esc_html_e( 'Disable WordPress emojis (removes s.w.org request)', 'kipphard-gdpr-webfonts' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'WordPress loads emoji scripts from s.w.org by default. This option disables that behavior entirely.', 'kipphard-gdpr-webfonts' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php esc_html_e( 'Replace Gravatar locally', 'kipphard-gdpr-webfonts' ); ?>
						</th>
						<td>
							<label>
								<input type="checkbox" name="disable_gravatar" value="1"
									<?php checked( $settings['disable_gravatar'] ); ?>>
								<?php esc_html_e( 'Replace Gravatar locally (no request to gravatar.com)', 'kipphard-gdpr-webfonts' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'Replaces all Gravatar requests with a local SVG placeholder avatar. No external request to gravatar.com.', 'kipphard-gdpr-webfonts' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save settings', 'kipphard-gdpr-webfonts' ) ); ?>
			</form>

			<?php if ( ! class_exists( __NAMESPACE__ . '\\Pro' ) ) : ?>
				<div class="dwf-pro-teaser card">
					<h2><?php esc_html_e( 'Kipphard GDPR Web Fonts Pro', 'kipphard-gdpr-webfonts' ); ?></h2>
					<ul class="dwf-pro-features">
						<li>
							<span class="dashicons dashicons-media-text"></span>
							<?php esc_html_e( 'Automatically host Google Fonts locally (fonts are preserved)', 'kipphard-gdpr-webfonts' ); ?>
						</li>
						<li>
							<span class="dashicons dashicons-video-alt3"></span>
							<?php esc_html_e( 'Localize external embeds: YouTube (nocookie), Google Maps & Vimeo as click-to-load placeholder', 'kipphard-gdpr-webfonts' ); ?>
						</li>
						<li>
							<span class="dashicons dashicons-clock"></span>
							<?php esc_html_e( 'Scheduled automatic re-scan + email report', 'kipphard-gdpr-webfonts' ); ?>
						</li>
						<li>
							<span class="dashicons dashicons-networking"></span>
							<?php esc_html_e( 'Multisite support', 'kipphard-gdpr-webfonts' ); ?>
						</li>
						<li>
							<span class="dashicons dashicons-pdf"></span>
							<?php esc_html_e( 'PDF compliance report', 'kipphard-gdpr-webfonts' ); ?>
						</li>
					</ul>
					<p>
						<a href="https://kipphard.com/products/dsgvo-webfonts" target="_blank" rel="noopener noreferrer" class="button button-secondary">
							<?php esc_html_e( 'Upgrade now', 'kipphard-gdpr-webfonts' ); ?>
						</a>
					</p>
				</div>
			<?php endif; ?>

		</div>
		<?php
	}
}
