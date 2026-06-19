<?php
/**
 * GitHub API wrapper.
 *
 * @package GitHubReleaseStats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches GitHub data with caching and safe fallbacks.
 */
class GRS_API {
	/**
	 * Get the repo star count.
	 *
	 * @param string   $owner Repo owner.
	 * @param string   $repo Repo name.
	 * @param int|null $cache Cache TTL.
	 * @return int
	 */
	public static function get_repo_stars( $owner, $repo, $cache = null ) {
		$data = self::get_repo_data( $owner, $repo, $cache );

		return isset( $data['stargazers_count'] ) ? absint( $data['stargazers_count'] ) : 0;
	}

	/**
	 * Sum release asset downloads across all releases.
	 *
	 * @param string   $owner Repo owner.
	 * @param string   $repo Repo name.
	 * @param string   $assets Asset filter list.
	 * @param int|null $cache Cache TTL.
	 * @return int
	 */
	public static function get_release_downloads( $owner, $repo, $assets = '', $cache = null ) {
		$filters = self::parse_asset_filters( $assets );
		$data    = self::get_releases_data( $owner, $repo, $cache );
		$total   = 0;

		if ( ! is_array( $data ) ) {
			return 0;
		}

		foreach ( $data as $release ) {
			if ( empty( $release['assets'] ) || ! is_array( $release['assets'] ) ) {
				continue;
			}

			foreach ( $release['assets'] as $asset ) {
				if ( ! is_array( $asset ) || ! self::asset_matches_filters( $asset, $filters ) ) {
					continue;
				}

				$total += isset( $asset['download_count'] ) ? absint( $asset['download_count'] ) : 0;
			}
		}

		return $total;
	}

	/**
	 * Get the latest release tag.
	 *
	 * @param string   $owner Repo owner.
	 * @param string   $repo Repo name.
	 * @param int|null $cache Cache TTL.
	 * @return string
	 */
	public static function get_latest_release_tag( $owner, $repo, $cache = null ) {
		$data = self::get_latest_release_data( $owner, $repo, $cache );

		if ( ! empty( $data['tag_name'] ) && is_string( $data['tag_name'] ) ) {
			return sanitize_text_field( $data['tag_name'] );
		}

		if ( ! empty( $data['name'] ) && is_string( $data['name'] ) ) {
			return sanitize_text_field( $data['name'] );
		}

		return '';
	}

	/**
	 * Get the latest release date string.
	 *
	 * @param string   $owner Repo owner.
	 * @param string   $repo Repo name.
	 * @param int|null $cache Cache TTL.
	 * @return string
	 */
	public static function get_latest_release_date( $owner, $repo, $cache = null ) {
		$data = self::get_latest_release_data( $owner, $repo, $cache );

		if ( ! empty( $data['published_at'] ) && is_string( $data['published_at'] ) ) {
			return sanitize_text_field( $data['published_at'] );
		}

		if ( ! empty( $data['created_at'] ) && is_string( $data['created_at'] ) ) {
			return sanitize_text_field( $data['created_at'] );
		}

		return '';
	}

	/**
	 * Test the GitHub connection.
	 *
	 * @return bool
	 */
	public static function test_connection() {
		$response = self::request_json( 'https://api.github.com/rate_limit' );

		return ! is_wp_error( $response );
	}

	/**
	 * Get repo data with caching.
	 *
	 * @param string   $owner Repo owner.
	 * @param string   $repo Repo name.
	 * @param int|null $cache Cache TTL.
	 * @return array<string,mixed>
	 */
	private static function get_repo_data( $owner, $repo, $cache = null ) {
		$key    = GRS_Cache::build_key( 'repo', array( $owner, $repo ) );
		$cached = GRS_Cache::get( $key );

		if ( $cached['found'] && ! $cached['stale'] ) {
			return is_array( $cached['data'] ) ? $cached['data'] : array();
		}

		$url      = sprintf( 'https://api.github.com/repos/%s/%s', rawurlencode( $owner ), rawurlencode( $repo ) );
		$response = self::request_json( $url );

		if ( is_wp_error( $response ) ) {
			return $cached['found'] && is_array( $cached['data'] ) ? $cached['data'] : array();
		}

		GRS_Cache::set( $key, $response, $cache );

		return $response;
	}

	/**
	 * Get all releases with caching.
	 *
	 * @param string   $owner Repo owner.
	 * @param string   $repo Repo name.
	 * @param int|null $cache Cache TTL.
	 * @return array<int,array<string,mixed>>
	 */
	private static function get_releases_data( $owner, $repo, $cache = null ) {
		$key    = GRS_Cache::build_key( 'releases', array( $owner, $repo ) );
		$cached = GRS_Cache::get( $key );

		if ( $cached['found'] && ! $cached['stale'] ) {
			return is_array( $cached['data'] ) ? $cached['data'] : array();
		}

		$url      = sprintf( 'https://api.github.com/repos/%s/%s/releases?per_page=100', rawurlencode( $owner ), rawurlencode( $repo ) );
		$response = self::request_json( $url );

		if ( is_wp_error( $response ) ) {
			return $cached['found'] && is_array( $cached['data'] ) ? $cached['data'] : array();
		}

		GRS_Cache::set( $key, $response, $cache );

		return $response;
	}

	/**
	 * Get latest release data with caching.
	 *
	 * @param string   $owner Repo owner.
	 * @param string   $repo Repo name.
	 * @param int|null $cache Cache TTL.
	 * @return array<string,mixed>
	 */
	private static function get_latest_release_data( $owner, $repo, $cache = null ) {
		$key    = GRS_Cache::build_key( 'latest_release', array( $owner, $repo ) );
		$cached = GRS_Cache::get( $key );

		if ( $cached['found'] && ! $cached['stale'] ) {
			return is_array( $cached['data'] ) ? $cached['data'] : array();
		}

		$url      = sprintf( 'https://api.github.com/repos/%s/%s/releases/latest', rawurlencode( $owner ), rawurlencode( $repo ) );
		$response = self::request_json( $url );

		if ( is_wp_error( $response ) ) {
			$releases = self::get_releases_data( $owner, $repo, $cache );

			if ( ! empty( $releases[0] ) && is_array( $releases[0] ) ) {
				GRS_Cache::set( $key, $releases[0], $cache );
				return $releases[0];
			}

			return $cached['found'] && is_array( $cached['data'] ) ? $cached['data'] : array();
		}

		GRS_Cache::set( $key, $response, $cache );

		return $response;
	}

	/**
	 * Perform a GitHub API request.
	 *
	 * @param string $url Endpoint URL.
	 * @return array<mixed>|WP_Error
	 */
	private static function request_json( $url ) {
		$response = wp_remote_get(
			esc_url_raw( $url ),
			array(
				'timeout' => 20,
				'headers' => self::get_headers(),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		$body        = wp_remote_retrieve_body( $response );
		$data        = json_decode( $body, true );

		if ( 200 !== $status_code || ! is_array( $data ) ) {
			return new WP_Error( 'grs_api_error', 'GitHub API returned an unexpected response.' );
		}

		return $data;
	}

	/**
	 * Build headers for GitHub.
	 *
	 * @return array<string,string>
	 */
	private static function get_headers() {
		$headers = array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'GitHub-Release-Stats-WordPress-Plugin',
		);

		$token = trim( (string) get_option( GRS_OPTION_TOKEN, '' ) );

		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		return $headers;
	}

	/**
	 * Parse a comma-separated asset filter string.
	 *
	 * @param string $assets Raw filters.
	 * @return array<int,string>
	 */
	private static function parse_asset_filters( $assets ) {
		if ( '' === trim( (string) $assets ) ) {
			return array();
		}

		$parts = explode( ',', (string) $assets );
		$clean = array();

		foreach ( $parts as $part ) {
			$value = strtolower( trim( sanitize_text_field( $part ) ) );

			if ( '' !== $value ) {
				$clean[] = $value;
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Check whether an asset matches the provided filters.
	 *
	 * @param array<string,mixed> $asset Asset payload.
	 * @param array<int,string>   $filters Parsed filters.
	 * @return bool
	 */
	private static function asset_matches_filters( array $asset, array $filters ) {
		if ( empty( $asset['name'] ) || ! is_string( $asset['name'] ) ) {
			return false;
		}

		if ( empty( $filters ) ) {
			return true;
		}

		$name = strtolower( $asset['name'] );

		foreach ( $filters as $filter ) {
			if ( false !== strpos( $name, $filter ) ) {
				return true;
			}
		}

		return false;
	}
}
