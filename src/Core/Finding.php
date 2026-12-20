<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

final class Finding {
	public $id;
	public $check_id;
	public $domain;
	public $status;
	public $skip_reason;
	public $title;
	public $explanation;
	public $evidence;
	public $metrics;
	public $subject;
	/** @var FixPlan|null */
	public $fix;
}
