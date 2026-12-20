<?php
namespace BuildWeb\Audit\Fixes;

defined( 'ABSPATH' ) || exit;

final class Fixes {
	const BUILT_IN = array(
		DeleteExpiredTransients::class,
		DeleteOrphanedMeta::class,
		DeleteRevisions::class,
		DeleteSpamTrash::class,
		UnscheduleDuplicateCron::class,
		UnscheduleDeadCron::class,
		DisableAutoload::class,
		SetOption::class,
		DeactivatePlugin::class,
		EnableHardening::class,
	);

	/** @return Strategy|null */
	public static function get( $id ) {
		foreach ( self::BUILT_IN as $class ) {
			if ( $class::ID === $id ) {
				return new $class();
			}
		}
		return null;
	}

	public static function undo_cap() {
		return (int) apply_filters( 'bwa_undo_cap', 8 * MB_IN_BYTES );
	}
}
