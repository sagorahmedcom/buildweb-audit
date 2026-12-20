<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

final class CheckResult {
	/** @var Finding[] */
	public $findings;

	public function __construct( array $findings ) {
		$this->findings = $findings;
	}
}
