<?php
/**
 * Shortcodes.
 *
 * @package GitHubReleaseStats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and renders plugin shortcodes.
 */
class GRS_Shortcodes {
	/**
	 * Register shortcodes.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'github_repo_stars', array( __CLASS__, 'render_repo_stars' ) );
		add_shortcode( 'github_release_downloads', array( __CLASS__, 'render_release_downloads' ) );
		add_shortcode( 'github_project_stats', array( __CLASS__, 'render_project_stats' ) );
		add_shortcode( 'github_latest_release', array( __CLASS__, 'render_latest_release' ) );
		add_shortcode( 'github_latest_release_date', array( __CLASS__, 'render_latest_release_date' ) );
	}

	/**
	 * Render the stars shortcode.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_repo_stars( $atts ) {
		$args = self::normalize_atts( $atts );

		if ( ! self::has_required_repo_args( $args ) ) {
			return esc_html( '0' );
		}

		$stars = GRS_API::get_repo_stars( $args['owner'], $args['repo'], $args['cache'] );

		return esc_html( number_format_i18n( $stars ) );
	}

	/**
	 * Render the downloads shortcode.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_release_downloads( $atts ) {
		$args = self::normalize_atts( $atts );

		if ( ! self::has_required_repo_args( $args ) ) {
			return esc_html( '0' );
		}

		$downloads = GRS_API::get_release_downloads( $args['owner'], $args['repo'], $args['assets'], $args['cache'] );

		return esc_html( number_format_i18n( $downloads ) );
	}

	/**
	 * Render the combined project stats shortcode.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_project_stats( $atts ) {
		$args = self::normalize_atts( $atts );

		if ( ! self::has_required_repo_args( $args ) ) {
			return self::build_stats_markup( 0, 0, '0', '0' );
		}

		$downloads = GRS_API::get_release_downloads( $args['owner'], $args['repo'], $args['assets'], $args['cache'] );
		$stars     = GRS_API::get_repo_stars( $args['owner'], $args['repo'], $args['cache'] );
		$release   = GRS_API::get_latest_release_tag( $args['owner'], $args['repo'], $args['cache'] );
		$date      = self::format_release_date( GRS_API::get_latest_release_date( $args['owner'], $args['repo'], $args['cache'] ), $args['format'] );

		return self::build_stats_markup(
			$downloads,
			$stars,
			'' !== $release ? $release : '0',
			'' !== $date ? $date : '0'
		);
	}

	/**
	 * Render the latest release shortcode.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_latest_release( $atts ) {
		$args = self::normalize_atts( $atts );

		if ( ! self::has_required_repo_args( $args ) ) {
			return esc_html( '0' );
		}

		$release = GRS_API::get_latest_release_tag( $args['owner'], $args['repo'], $args['cache'] );

		return esc_html( '' !== $release ? $release : '0' );
	}

	/**
	 * Render the latest release date shortcode.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_latest_release_date( $atts ) {
		$args = self::normalize_atts( $atts );

		if ( ! self::has_required_repo_args( $args ) ) {
			return esc_html( '0' );
		}

		$date = self::format_release_date(
			GRS_API::get_latest_release_date( $args['owner'], $args['repo'], $args['cache'] ),
			$args['format']
		);

		return esc_html( '' !== $date ? $date : '0' );
	}

	/**
	 * Normalize shortcode attributes.
	 *
	 * @param array<string,mixed> $atts Raw attributes.
	 * @return array{owner:string,repo:string,assets:string,cache:int,format:string}
	 */
	private static function normalize_atts( $atts ) {
		$atts = shortcode_atts(
			array(
				'owner'  => '',
				'repo'   => '',
				'assets' => '',
				'cache'  => GRS_Cache::get_default_ttl(),
				'format' => 'relative',
			),
			$atts
		);

		return array(
			'owner'  => sanitize_text_field( (string) $atts['owner'] ),
			'repo'   => sanitize_text_field( (string) $atts['repo'] ),
			'assets' => sanitize_text_field( (string) $atts['assets'] ),
			'cache'  => GRS_Cache::normalize_ttl( $atts['cache'] ),
			'format' => sanitize_text_field( (string) $atts['format'] ),
		);
	}

	/**
	 * Check required repo args.
	 *
	 * @param array{owner:string,repo:string,assets:string,cache:int,format:string} $args Args.
	 * @return bool
	 */
	private static function has_required_repo_args( array $args ) {
		return '' !== $args['owner'] && '' !== $args['repo'];
	}

	/**
	 * Format the release date.
	 *
	 * @param string $date GitHub date string.
	 * @param string $format Desired output format.
	 * @return string
	 */
	private static function format_release_date( $date, $format ) {
		if ( '' === $date ) {
			return '';
		}

		$timestamp = strtotime( $date );

		if ( false === $timestamp ) {
			return '';
		}

		if ( 'relative' === strtolower( $format ) ) {
			return human_time_diff( $timestamp, current_time( 'timestamp', true ) ) . ' ago';
		}

		return wp_date( $format, $timestamp );
	}

	/**
	 * Build the combined stats HTML.
	 *
	 * @param int    $downloads Download count.
	 * @param int    $stars Star count.
	 * @param string $release Latest release tag.
	 * @param string $date Latest release date.
	 * @return string
	 */
	private static function build_stats_markup( $downloads, $stars, $release, $date ) {
		return sprintf(
			'<div class="grs-stats"><span class="grs-stat grs-downloads"><span class="grs-label">%1$s</span><span class="grs-value">%2$s</span></span><span class="grs-stat grs-stars"><span class="grs-label">%3$s</span><span class="grs-value">%4$s</span></span><span class="grs-stat grs-release"><span class="grs-label">%5$s</span><span class="grs-value">%6$s</span></span><span class="grs-stat grs-release-date"><span class="grs-label">%7$s</span><span class="grs-value">%8$s</span></span></div>',
			esc_html__( 'Downloads', 'github-release-stats' ),
			esc_html( number_format_i18n( $downloads ) ),
			esc_html__( 'Stars', 'github-release-stats' ),
			esc_html( number_format_i18n( $stars ) ),
			esc_html__( 'Latest Version', 'github-release-stats' ),
			esc_html( $release ),
			esc_html__( 'Updated', 'github-release-stats' ),
			esc_html( $date )
		);
	}
}
