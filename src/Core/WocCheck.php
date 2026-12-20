<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

abstract class WocCheck extends AbstractCheck {
	public static function is_applicable( Context $ctx ): bool {
		return $ctx->woocommerce;
	}
}
