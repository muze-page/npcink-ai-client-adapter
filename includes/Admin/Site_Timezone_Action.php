<?php
/**
 * Admin-session handoff for one site time zone change.
 *
 * @package Npcink_AI_Client_Adapter
 */

namespace Npcink\OpenClawAdapter\Admin;

use Npcink\OpenClawAdapter\Rest\Controller;
use Npcink_Abilities_Toolkit\Support\Site_Settings;

defined( 'ABSPATH' ) || exit;

final class Site_Timezone_Action {

	public const ACTION   = 'npcink_adapter_change_site_timezone';
	private const ABILITY = 'npcink-abilities-toolkit/set-site-timezone';

	public static function available(): bool {
		return class_exists( Site_Settings::class ) && Site_Settings::can_review( 'timezone_string', 'general' )
			&& function_exists( 'wp_get_ability' ) && wp_get_ability( self::ABILITY ) && class_exists( '\Npcink\GovernanceCore\Plugin' );
	}

	public static function handle(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! self::available() || ! check_ajax_referer( self::ACTION, '_ajax_nonce', false ) ) {
			wp_send_json_error( array(), 403 );
		}

		$expected = self::input( 'expected_timezone' );
		$target   = self::input( 'timezone' );
		if ( ! in_array( $target, \DateTimeZone::listIdentifiers(), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Choose a valid time zone.', 'npcink-ai-client-adapter' ) ), 400 );
		}

		$current = wp_timezone_string();
		if ( $current !== $expected || $target === $current ) {
			wp_send_json_error( array( 'message' => __( 'The site time zone changed. Review its current value before applying.', 'npcink-ai-client-adapter' ) ), 409 );
		}

		$created  = self::request(
			'/proposals',
			array(
				'ability_id' => self::ABILITY,
				'title'      => __( 'Change site time zone', 'npcink-ai-client-adapter' ),
				'summary'    => $expected . ' → ' . $target,
				'input'      => array(
					'expected_timezone' => $expected,
					'timezone'          => $target,
				),
			)
		);
		$id       = (string) ( $created['proposal_id'] ?? '' );
		$executed = '' !== $id ? self::request( '/proposals/' . rawurlencode( $id ) . '/approve-and-execute', array() ) : null;
		$actual   = wp_timezone_string();
		if ( null === $executed || $target !== $actual ) {
			wp_send_json_error( array( 'message' => __( 'The change could not be verified. Check the current setting and review record.', 'npcink-ai-client-adapter' ) ), 409 );
		}

		wp_send_json_success(
			array(
				'message'       => __( 'Site time zone updated.', 'npcink-ai-client-adapter' ),
				'timeZone'      => $target,
				'offsetMinutes' => (int) floor( wp_timezone()->getOffset( new \DateTimeImmutable( 'now' ) ) / 60 ),
			)
		);
	}

	private static function input( string $key ): string {
		$value = filter_input( INPUT_POST, $key );
		return is_string( $value ) && strlen( $value ) <= 64 ? $value : '';
	}

	/**
	 * @param array<string,mixed> $data Request body.
	 * @return array<string,mixed>|null Successful route result.
	 */
	private static function request( string $path, array $data ): ?array {
		$request = new \WP_REST_Request( 'POST', '/' . Controller::NAMESPACE . $path );
		$request->set_body_params( $data );
		$result = rest_do_request( $request );
		$body   = $result->get_data();
		return $result->get_status() < 300 && is_array( $body ) ? $body : null;
	}
}
