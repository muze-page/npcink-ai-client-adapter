<?php
/**
 * Analysis-only contract for the optional Toolkit settings dependency.
 *
 * @package NpcinkOpenClawAdapter
 */

namespace Npcink_Abilities_Toolkit\Support;

final class Site_Settings {

	public const ABILITY = 'npcink-abilities-toolkit/set-site-setting';

	/**
	 * @param array<string, mixed> $input Setting and reviewed values.
	 * @return array{setting: string, label: string, before: string, after: string, page: string, kind: string}|\WP_Error
	 */
	public static function review( array $input ) {}

	public static function current( string $key ): string {}

	public static function can_review( string $key, string $section ): bool {}
}
