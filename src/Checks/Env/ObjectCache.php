<?php
namespace BuildWeb\Audit\Checks\Env;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class ObjectCache extends AbstractCheck {
	const ID     = 'env.object_cache';
	const TITLE  = 'Persistent object cache';
	const WHY    = 'A persistent object cache avoids repeating the same database queries on every request.';
	const ADVICE = 'Enable Redis or Memcached object caching if the host offers it.';
	public function run( Context $ctx ): CheckResult {
		return wp_using_ext_object_cache() ? $this->pass( 'Active.' ) : $this->issue( 'notice', 'No persistent object cache.' );
	}
}
