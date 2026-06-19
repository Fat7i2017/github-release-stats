<?php
/**
 * Cache helpers.
 *
 * @package GitHubReleaseStats
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles transient storage and stale fallback values.
 */
class GRS_Cache {
	/**
	 * Normalize the cache TTL.
	 *
	 * @param mixed $cache Cache TTL in seconds.
	 * @return int
	 */
	public static function normalize_ttl( $cache = null ) {
		$default = self::get_default_ttl();
		$ttl     = is_numeric( $cache ) ? absint( $cache ) : $default;

		if ( $ttl <= 0 ) {
			$ttl = $default;
		}

		return $ttl;
	}

	/**
	 * Get the default cache TTL from settings.
	 *
	 * @return int
	 */
	public static function get_default_ttl() {
		$settings = get_option( GRS_OPTION_SETTINGS, array() );
		$ttl      = isset( $settings['default_cache'] ) ? absint( $settings['default_cache'] ) : GRS_DEFAULT_CACHE;

		return $ttl > 0 ? $ttl : GRS_DEFAULT_CACHE;
	}

	/**
	 * Build a safe transient key.
	 *
	 * @param string $group Cache group.
	 * @param array  $parts Key parts.
	 * @return string
	 */
	public static function build_key( $group, array $parts ) {
		$payload = wp_json_encode(
			array(
				'group' => sanitize_key( $group ),
				'parts' => array_values( $parts ),
			)
		);

		return 'grs_' . md5( (string) $payload );
	}

	/**
	 * Get a cached payload or fallback backup.
	 *
	 * @param string $key Cache key.
	 * @return array{found:bool,data:mixed,stale:bool}
	 */
	public static function get( $key ) {
		$fresh = get_transient( $key );

		if ( false !== $fresh ) {
			return array(
				'found' => true,
				'data'  => $fresh,
				'stale' => false,
			);
		}

		$backup = get_option( GRS_OPTION_CACHE_BACKUP . $key, null );

		if ( null !== $backup ) {
			return array(
				'found' => true,
				'data'  => $backup,
				'stale' => true,
			);
		}

		return array(
			'found' => false,
			'data'  => null,
			'stale' => false,
		);
	}

	/**
	 * Persist a fresh payload and stale-safe backup.
	 *
	 * @param string $key Cache key.
	 * @param mixed  $value Cached value.
	 * @param int    $ttl Cache TTL.
	 * @return void
	 */
	public static function set( $key, $value, $ttl ) {
		set_transient( $key, $value, self::normalize_ttl( $ttl ) );
		update_option( GRS_OPTION_CACHE_BACKUP . $key, $value, false );
		self::remember_key( $key );
	}

	/**
	 * Delete one cached value and its backup.
	 *
	 * @param string $key Cache key.
	 * @return void
	 */
	public static function delete( $key ) {
		delete_transient( $key );
		delete_option( GRS_OPTION_CACHE_BACKUP . $key );
		self::forget_key( $key );
	}

	/**
	 * Clear all plugin cache entries.
	 *
	 * @return void
	 */
	public static function clear_all() {
		$keys = get_option( GRS_OPTION_CACHE_KEYS, array() );

		if ( ! is_array( $keys ) ) {
			$keys = array();
		}

		foreach ( $keys as $key ) {
			delete_transient( $key );
			delete_option( GRS_OPTION_CACHE_BACKUP . $key );
		}

		update_option( GRS_OPTION_CACHE_KEYS, array(), false );
	}

	/**
	 * Track a cache key for future invalidation.
	 *
	 * @param string $key Cache key.
	 * @return void
	 */
	private static function remember_key( $key ) {
		$keys = get_option( GRS_OPTION_CACHE_KEYS, array() );

		if ( ! is_array( $keys ) ) {
			$keys = array();
		}

		if ( ! in_array( $key, $keys, true ) ) {
			$keys[] = $key;
			update_option( GRS_OPTION_CACHE_KEYS, $keys, false );
		}
	}

	/**
	 * Remove a key from the tracked index.
	 *
	 * @param string $key Cache key.
	 * @return void
	 */
	private static function forget_key( $key ) {
		$keys = get_option( GRS_OPTION_CACHE_KEYS, array() );

		if ( ! is_array( $keys ) ) {
			return;
		}

		$keys = array_values(
			array_filter(
				$keys,
				static function ( $stored_key ) use ( $key ) {
					return $stored_key !== $key;
				}
			)
		);

		update_option( GRS_OPTION_CACHE_KEYS, $keys, false );
	}
}

