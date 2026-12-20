<?php
namespace BuildWeb\Audit\Checks\Media;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Core\Env;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class UploadsSize extends AbstractCheck {
	const ID     = 'media.uploads_size';
	const TITLE  = 'Uploads folder size';
	const WEIGHT = 2;
	const COST   = 'medium';
	const WHY    = 'A very large or fast-growing uploads folder makes backups and migrations fail.';
	const ADVICE = 'Find large folders and stray archives or backups inside uploads.';
	public function run( Context $ctx ): CheckResult {
		list( $bytes, , $complete ) = Env::dir_size( wp_upload_dir()['basedir'] );
		$prev                       = \BuildWeb\Audit\Data\Runs::finding( 'media.uploads_size:site' );
		$old                        = (int) ( $prev['metrics']['bytes'] ?? 0 );
		$text                       = ( $complete ? '' : 'at least ' ) . size_format( $bytes, 1 ) . ( $old ? ', previously ' . size_format( $old, 1 ) : '' );
		$large                      = $bytes > Env::threshold( 'uploads_bytes', 5 * GB_IN_BYTES );
		return $large ? $this->issue( 'notice', $text, array( 'metrics' => array( 'bytes' => $bytes ) ) ) : $this->pass( $text ? $text : 'Empty.', array( 'bytes' => $bytes ) );
	}
}
