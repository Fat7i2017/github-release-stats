<?php
/**
 * Admin UI.
 *
 * @package GitHubReleaseStats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings page and admin actions.
 */
class GRS_Admin {
	/**
	 * Hook admin actions.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_settings_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_grs_clear_cache', array( __CLASS__, 'handle_clear_cache' ) );
		add_action( 'admin_post_grs_test_connection', array( __CLASS__, 'handle_test_connection' ) );
	}

	/**
	 * Add the settings page.
	 *
	 * @return void
	 */
	public static function add_settings_page() {
		add_options_page(
			__( 'GitHub Release Stats', 'github-release-stats' ),
			__( 'GitHub Release Stats', 'github-release-stats' ),
			'manage_options',
			GRS_MENU_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Register plugin settings.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'grs_settings_group',
			GRS_OPTION_TOKEN,
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			)
		);

		register_setting(
			'grs_settings_group',
			GRS_OPTION_SETTINGS,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array(
					'default_cache' => GRS_DEFAULT_CACHE,
				),
			)
		);
	}

	/**
	 * Sanitize settings input.
	 *
	 * @param array<string,mixed> $input Raw settings.
	 * @return array<string,int>
	 */
	public static function sanitize_settings( $input ) {
		$cache = isset( $input['default_cache'] ) ? absint( $input['default_cache'] ) : GRS_DEFAULT_CACHE;

		if ( $cache <= 0 ) {
			$cache = GRS_DEFAULT_CACHE;
		}

		return array(
			'default_cache' => $cache,
		);
	}

	/**
	 * Enqueue admin styles.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_' . GRS_MENU_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'grs-material-symbols',
			'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined&display=block',
			array(),
			null
		);

		wp_enqueue_style(
			'grs-admin',
			GRS_PLUGIN_URL . 'assets/admin.css',
			array( 'grs-material-symbols' ),
			GRS_VERSION
		);
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings      = get_option( GRS_OPTION_SETTINGS, array() );
		$default_cache = isset( $settings['default_cache'] ) ? absint( $settings['default_cache'] ) : GRS_DEFAULT_CACHE;
		$token         = (string) get_option( GRS_OPTION_TOKEN, '' );
		?>
		<div class="wrap grs-admin">
			<div class="grs-admin-hero">
				<div>
					<h1><?php echo esc_html__( 'GitHub Release Stats', 'github-release-stats' ); ?></h1>
					<p><?php echo esc_html__( 'Lightweight GitHub stats for WordPress shortcodes, built for real project pages and reusable across any public repository.', 'github-release-stats' ); ?></p>
				</div>
				<div class="grs-admin-meta">
					<span class="grs-chip"><span class="material-symbols-outlined" aria-hidden="true">star</span><?php echo esc_html__( 'Version 0.1.0', 'github-release-stats' ); ?></span>
					<span class="grs-chip"><span class="material-symbols-outlined" aria-hidden="true">code</span><?php echo esc_html__( 'Built by Abdallah Aboelmagd', 'github-release-stats' ); ?></span>
				</div>
			</div>

			<?php self::render_notice(); ?>

			<div class="grs-admin-grid">
				<div class="grs-card">
					<h2><?php echo esc_html__( 'Settings', 'github-release-stats' ); ?></h2>
					<form method="post" action="options.php" class="grs-settings-form">
						<?php settings_fields( 'grs_settings_group' ); ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row">
									<label for="grs-github-token"><?php echo esc_html__( 'GitHub API Token', 'github-release-stats' ); ?></label>
								</th>
								<td>
									<input
										type="password"
										id="grs-github-token"
										name="<?php echo esc_attr( GRS_OPTION_TOKEN ); ?>"
										value="<?php echo esc_attr( $token ); ?>"
										class="regular-text"
										autocomplete="new-password"
									/>
									<p class="description"><?php echo esc_html__( 'Optional. Helps avoid rate limits. The token is stored server-side and never exposed publicly.', 'github-release-stats' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="grs-default-cache"><?php echo esc_html__( 'Default Cache Duration (seconds)', 'github-release-stats' ); ?></label>
								</th>
								<td>
									<input
										type="number"
										min="1"
										step="1"
										id="grs-default-cache"
										name="<?php echo esc_attr( GRS_OPTION_SETTINGS ); ?>[default_cache]"
										value="<?php echo esc_attr( $default_cache ); ?>"
										class="small-text"
									/>
									<p class="description"><?php echo esc_html__( 'Default is 1800 seconds, or 30 minutes. You can override it in any shortcode with cache="1800".', 'github-release-stats' ); ?></p>
								</td>
							</tr>
						</table>
						<?php submit_button( __( 'Save Settings', 'github-release-stats' ) ); ?>
					</form>
				</div>

				<div class="grs-card">
					<h2><?php echo esc_html__( 'Actions', 'github-release-stats' ); ?></h2>
					<div class="grs-admin-actions">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="grs_clear_cache" />
							<?php wp_nonce_field( 'grs_clear_cache_action', 'grs_clear_cache_nonce' ); ?>
							<?php submit_button( __( 'Clear All Cache', 'github-release-stats' ), 'secondary', 'submit', false ); ?>
						</form>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="grs_test_connection" />
							<?php wp_nonce_field( 'grs_test_connection_action', 'grs_test_connection_nonce' ); ?>
							<?php submit_button( __( 'Test GitHub Connection', 'github-release-stats' ), 'secondary', 'submit', false ); ?>
						</form>
					</div>
				</div>

				<div class="grs-card">
					<h2><?php echo esc_html__( 'Support', 'github-release-stats' ); ?></h2>
					<ul class="grs-link-list">
						<li><span class="material-symbols-outlined" aria-hidden="true">mail</span><a href="mailto:<?php echo esc_attr( GRS_SUPPORT_EMAIL ); ?>"><?php echo esc_html( GRS_SUPPORT_EMAIL ); ?></a></li>
						<li><span class="material-symbols-outlined" aria-hidden="true">bug_report</span><a href="<?php echo esc_url( GRS_GITHUB_ISSUES_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Open a GitHub issue', 'github-release-stats' ); ?></a></li>
					</ul>
					<p><?php echo esc_html__( 'For bugs, feature requests, or support, open an issue on GitHub or send an email.', 'github-release-stats' ); ?></p>
				</div>

				<div class="grs-card">
					<h2><?php echo esc_html__( 'About', 'github-release-stats' ); ?></h2>
					<p><?php echo esc_html__( 'Built by Abdallah Aboelmagd.', 'github-release-stats' ); ?></p>
					<ul class="grs-link-list">
						<li><span class="material-symbols-outlined" aria-hidden="true">public</span><a href="<?php echo esc_url( GRS_WEBSITE_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Website', 'github-release-stats' ); ?></a></li>
						<li><span class="material-symbols-outlined" aria-hidden="true">code</span><a href="<?php echo esc_url( GRS_GITHUB_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'GitHub', 'github-release-stats' ); ?></a></li>
						<li><span class="material-symbols-outlined" aria-hidden="true">favorite</span><a href="<?php echo esc_url( GRS_SUPPORT_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Support link placeholder', 'github-release-stats' ); ?></a></li>
					</ul>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Clear plugin caches.
	 *
	 * @return void
	 */
	public static function handle_clear_cache() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'github-release-stats' ) );
		}

		check_admin_referer( 'grs_clear_cache_action', 'grs_clear_cache_nonce' );
		GRS_Cache::clear_all();
		self::redirect_with_notice( 'cache-cleared' );
	}

	/**
	 * Test API connectivity.
	 *
	 * @return void
	 */
	public static function handle_test_connection() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'github-release-stats' ) );
		}

		check_admin_referer( 'grs_test_connection_action', 'grs_test_connection_nonce' );
		self::redirect_with_notice( GRS_API::test_connection() ? 'connection-success' : 'connection-failed' );
	}

	/**
	 * Redirect back to the settings page with a result code.
	 *
	 * @param string $notice Notice slug.
	 * @return void
	 */
	private static function redirect_with_notice( $notice ) {
		$url = add_query_arg(
			array(
				'page'       => GRS_MENU_SLUG,
				'grs_notice' => sanitize_key( $notice ),
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Render admin notices based on query args.
	 *
	 * @return void
	 */
	private static function render_notice() {
		if ( empty( $_GET['grs_notice'] ) ) {
			return;
		}

		$notice = sanitize_key( wp_unslash( $_GET['grs_notice'] ) );
		$class  = 'notice-info';
		$text   = '';

		switch ( $notice ) {
			case 'cache-cleared':
				$class = 'notice-success';
				$text  = __( 'GitHub stats cache cleared.', 'github-release-stats' );
				break;
			case 'connection-success':
				$class = 'notice-success';
				$text  = __( 'GitHub connection test succeeded.', 'github-release-stats' );
				break;
			case 'connection-failed':
				$class = 'notice-error';
				$text  = __( 'GitHub connection test failed. Check outbound access, your token, or GitHub rate limits.', 'github-release-stats' );
				break;
		}

		if ( '' === $text ) {
			return;
		}
		?>
		<div class="notice <?php echo esc_attr( $class ); ?> is-dismissible">
			<p><?php echo esc_html( $text ); ?></p>
		</div>
		<?php
	}
}
