<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

interface Check {
	public static function id(): string;
	public static function domain(): string;
	public static function title(): string;
	public static function weight(): int;
	public static function cost(): string;
	public static function requires(): array;
	public static function is_applicable( Context $ctx ): bool;
	public function run( Context $ctx ): CheckResult;
}
