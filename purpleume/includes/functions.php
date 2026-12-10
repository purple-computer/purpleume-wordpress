<?php
/**
 * Small helpers.
 *
 * @package PurpleumeVideoRooms
 */

declare(strict_types=1);

namespace PurpleumeVideoRooms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes a line to the PHP error log when the site logs debug output
 * (WP_DEBUG and WP_DEBUG_LOG in wp-config.php). Otherwise it does nothing.
 *
 * @param string $message One line. Never put a secret in it.
 */
function debug_log( string $message ): void {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
		error_log( 'purpleUMe: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- only with WP_DEBUG_LOG.
	}
}
