<?php
namespace BuildWeb\Audit\Checks\Forms;

use BuildWeb\Audit\Core\AbstractCheck;
use BuildWeb\Audit\Core\CheckResult;
use BuildWeb\Audit\Core\Context;
use BuildWeb\Audit\Core\FixPlan;
use BuildWeb\Audit\Forms\FormCheck;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.PreparedSQL, WordPress.DB.DirectDatabaseQuery

class FromDomain extends FormCheck {
	const ID     = 'forms.from_domain';
	const TITLE  = 'Form sender domain';
	const WEIGHT = 8;
	const WHY    = 'A sender on another domain is the most common cause of form mail landing in spam.';
	const ADVICE = 'Send from an address on the site domain and put the visitor in Reply-To.';
	protected function inspect( array $form, Context $ctx ) {
		$email = self::email( $form['from'] );
		if ( ! $email ) {
			return null;
		}
		$domain = substr( strrchr( $email, '@' ), 1 );
		$host   = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		$same   = $domain === $host || substr( $host, -strlen( ".$domain" ) ) === ".$domain";
		return $same ? false : array( 'warning', "sends from @$domain but the site is $host" );
	}
}
