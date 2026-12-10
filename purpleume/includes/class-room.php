<?php
/**
 * The [purpleume_room] shortcode and the purpleume/room block: both render the
 * same call UI.
 *
 * @package PurpleumeVideoRooms
 */

declare(strict_types=1);

namespace PurpleumeVideoRooms;

use function PurpleumeWP\Vendor\Purpleume\isValidRoom;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders a room and decides which rooms the browser may ask a token for.
 */
final class Room {

	public const MODULE_ID = 'purpleume';
	public const SDK_ID    = '@purpleume/rtc';

	public static function register(): void {
		add_shortcode( 'purpleume_room', array( self::class, 'shortcode' ) );
		add_action( 'init', array( self::class, 'register_block_and_assets' ) );
		add_filter( 'script_module_data_' . self::MODULE_ID, array( self::class, 'module_data' ) );
	}

	public static function register_block_and_assets(): void {
		$base = plugin_dir_url( PLUGIN_FILE );
		// The browser SDK is bundled in the plugin (no CDN). WordPress puts both
		// in an import map, so room.js imports it as '@purpleume/rtc'.
		wp_register_script_module( self::SDK_ID, $base . 'assets/vendor/purpleume-rtc/index.js', array(), '0.1.0-beta.4' );
		wp_register_script_module( self::MODULE_ID, $base . 'assets/room.js', array( self::SDK_ID ), VERSION );
		wp_register_style( self::MODULE_ID, $base . 'assets/room.css', array(), VERSION );
		register_block_type( dirname( PLUGIN_FILE ) . '/block' );
	}

	/**
	 * [purpleume_room room="lobby"]
	 *
	 * @param array<string, string>|string $atts Shortcode attributes ('' when there are none).
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'room' => 'lobby' ), is_array( $atts ) ? $atts : array(), 'purpleume_room' );
		return self::render( (string) $atts['room'], 'class="purpleume-room"' );
	}

	/**
	 * The call UI for one room, or a message for those who cannot join.
	 *
	 * @param string $room    The room name from the shortcode or the block.
	 * @param string $wrapper Escaped attributes of the outer element, such as get_block_wrapper_attributes() gives.
	 */
	public static function render( string $room, string $wrapper ): string {
		$room = trim( $room );
		if ( ! isValidRoom( $room ) ) {
			// Only people who can fix the page see why the room is missing.
			return current_user_can( 'edit_posts' )
				? self::message( $wrapper, esc_html__( 'The room name must be 1 to 128 characters of letters, digits and _ . : -', 'purpleume' ) )
				: '';
		}
		if ( ! is_user_logged_in() ) {
			$login = wp_login_url( (string) get_permalink() );
			return self::message(
				$wrapper,
				sprintf(
					/* translators: %s: link to the login page */
					esc_html__( '%s to join the video room.', 'purpleume' ),
					'<a href="' . esc_url( $login ) . '">' . esc_html__( 'Log in', 'purpleume' ) . '</a>'
				)
			);
		}
		if ( '' === Settings::api_secret() ) {
			return current_user_can( 'manage_options' )
				? self::message( $wrapper, esc_html__( 'Add your API key in Settings → purpleUMe to open this room.', 'purpleume' ) )
				: self::message( $wrapper, esc_html__( 'This video room is not open yet.', 'purpleume' ) );
		}
		$access = Settings::access_for( wp_get_current_user() );
		if ( 'none' === $access ) {
			return self::message( $wrapper, esc_html__( 'Your account cannot join this video room.', 'purpleume' ) );
		}

		// Enqueued here, so only pages with a room load the SDK.
		wp_enqueue_script_module( self::MODULE_ID );
		wp_enqueue_style( self::MODULE_ID );

		ob_start();
		?>
		<div <?php echo $wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the caller. ?> data-room="<?php echo esc_attr( $room ); ?>" data-signature="<?php echo esc_attr( self::sign( $room ) ); ?>">
			<div class="purpleume-room__bar">
				<button type="button" data-action="join"><?php echo 'publish' === $access ? esc_html__( 'Join', 'purpleume' ) : esc_html__( 'Watch', 'purpleume' ); ?></button>
				<button type="button" data-action="leave" hidden><?php esc_html_e( 'Leave', 'purpleume' ); ?></button>
				<button type="button" data-action="microphone" hidden aria-pressed="false"><?php esc_html_e( 'Mute microphone', 'purpleume' ); ?></button>
				<button type="button" data-action="camera" hidden aria-pressed="false"><?php esc_html_e( 'Turn camera off', 'purpleume' ); ?></button>
				<button type="button" data-action="sound" hidden><?php esc_html_e( 'Turn on sound', 'purpleume' ); ?></button>
				<span class="purpleume-room__status" role="status"></span>
			</div>
			<div class="purpleume-room__tiles"></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Proof that this site put the room on a page. The token route mints tokens
	 * only for room names that come with it, so a signed-in user cannot ask for
	 * any room they like. It is the same for every user and every page, so
	 * pages with a room can still be cached.
	 */
	public static function sign( string $room ): string {
		return hash_hmac( 'sha256', "purpleume room\n" . $room, wp_salt( 'auth' ) );
	}

	public static function is_signed( string $room, string $signature ): bool {
		return hash_equals( self::sign( $room ), $signature );
	}

	/**
	 * Data for room.js, printed as JSON next to the module. The nonce is what
	 * lets fetch() use the login cookie with the REST API.
	 *
	 * @param array<string, mixed> $data Data from other filters.
	 * @return array<string, mixed>
	 */
	public static function module_data( array $data ): array {
		return array_merge(
			$data,
			array(
				'tokenUrl' => rest_url( 'purpleume/v1/token' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'strings'  => array(
					'connecting'      => __( 'Connecting...', 'purpleume' ),
					'reconnecting'    => __( 'Reconnecting...', 'purpleume' ),
					'inRoom'          => __( 'In the room', 'purpleume' ),
					'watching'        => __( 'Watching', 'purpleume' ),
					'left'            => __( 'You left the room', 'purpleume' ),
					'removed'         => __( 'You were removed from the room', 'purpleume' ),
					'spendingLimit'   => __( 'The room was closed: the site reached its monthly spending limit with purpleUMe', 'purpleume' ),
					'you'             => __( 'You', 'purpleume' ),
					'cameraOff'       => __( 'camera off', 'purpleume' ),
					'microphoneOff'   => __( 'muted', 'purpleume' ),
					'hidden'          => __( 'hidden by moderation', 'purpleume' ),
					'yourVideoHidden' => __( 'your video is hidden by moderation', 'purpleume' ),
					'notChecked'      => __( 'video not checked by moderation (paused)', 'purpleume' ),
					'muteMicrophone'  => __( 'Mute microphone', 'purpleume' ),
					'unmuteMicrophone' => __( 'Unmute microphone', 'purpleume' ),
					'cameraOffButton' => __( 'Turn camera off', 'purpleume' ),
					'cameraOnButton'  => __( 'Turn camera on', 'purpleume' ),
					'microphoneMutedByServer' => __( 'Microphone muted by the host', 'purpleume' ),
					'cameraMutedByServer'     => __( 'Camera turned off by the host', 'purpleume' ),
				),
			)
		);
	}

	/**
	 * A paragraph in place of the room. Both arguments must already be escaped.
	 *
	 * @param string $wrapper Escaped attributes of the outer element.
	 * @param string $html    Escaped HTML.
	 */
	private static function message( string $wrapper, string $html ): string {
		return '<div ' . $wrapper . '><p class="purpleume-room__message">' . $html . '</p></div>';
	}
}
