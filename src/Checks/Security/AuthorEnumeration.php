<?php
namespace BuildWeb\Audit\Checks\Security;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class AuthorEnumeration extends AbstractCheck {
	const ID       = 'security.author_enumeration';
	const TITLE    = 'Author enumeration';
	const WEIGHT   = 3;
	const REQUIRES = array( 'page' );
	const WHY      = '?author=1 redirects reveal usernames.';
	public function run( Context $ctx ): CheckResult {
		$res      = $ctx->fetcher->get( home_url( '/?author=1' ), 0 );
		$location = $res['headers']['location'] ?? '';
		$location = is_array( $location ) ? end( $location ) : $location;
		if ( false !== strpos( (string) $location, '/author/' ) ) {
			return $this->issue( 'notice', 'Redirects to ' . wp_make_link_relative( $location ), array( 'fix' => FixPlan::bounded( 'enable_hardening', array( 'toggle' => 'author_enum_off' ) ) ) );
		}
		return $res['code'] ? $this->pass( 'Does not reveal a username.' ) : $this->skip( \BuildWeb\Audit\Core\Fetcher::reason( $res ) );
	}
}
