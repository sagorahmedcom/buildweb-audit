<?php
class BWA_Test_Broken extends \BuildWeb\Audit\Core\AbstractCheck {
	const ID    = 'env.broken';
	const TITLE = 'Broken';
	public function run( \BuildWeb\Audit\Core\Context $ctx ): \BuildWeb\Audit\Core\CheckResult {
		throw new \RuntimeException( 'boom' );
	}
}
function bwa_test_add_broken( $classes ) {
	$classes[] = 'BWA_Test_Broken';
	return $classes;
}
