<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Base class. A check declares its metadata as constants and implements run().
 */
abstract class AbstractCheck implements Check {
	const ID       = '';
	const TITLE    = '';
	const WEIGHT   = 3;
	const COST     = 'cheap';
	const REQUIRES = array();
	/** Why it matters, in plain words. */
	const WHY = '';
	/** What to do about it. Becomes the fix brief when there is no bounded fix. */
	const ADVICE = '';
	const RISK   = 'needs_review';

	public static function id(): string {
		return static::ID;
	}

	public static function domain(): string {
		return (string) strstr( static::ID, '.', true );
	}

	public static function title(): string {
		// Titles are literals in each class; translate at output time.
		return translate( static::TITLE, 'buildweb-audit' ); // phpcs:ignore WordPress.WP.I18n
	}

	public static function weight(): int {
		return static::WEIGHT;
	}

	public static function cost(): string {
		return static::COST;
	}

	public static function requires(): array {
		return static::REQUIRES;
	}

	public static function is_applicable( Context $ctx ): bool {
		return true;
	}

	/**
	 * Builds one finding.
	 *
	 * @param string $status   notice|warning|critical|pass|skipped|error.
	 * @param string $evidence What was measured.
	 * @param array  $args     subject, key, title, metrics, fix, skip_reason.
	 */
	public function finding( $status, $evidence, array $args = array() ) {
		$subject = isset( $args['subject'] ) ? (string) $args['subject'] : '';
		$key     = isset( $args['key'] ) ? (string) $args['key'] : ( '' !== $subject ? $subject : 'site' );

		$f              = new Finding();
		$f->id          = static::ID . ':' . $key;
		$f->check_id    = static::ID;
		$f->domain      = static::domain();
		$f->status      = $status;
		$f->skip_reason = isset( $args['skip_reason'] ) ? $args['skip_reason'] : '';
		$f->title       = isset( $args['title'] ) ? $args['title'] : static::title();
		$f->explanation = static::WHY;
		$f->evidence    = $evidence;
		$f->metrics     = isset( $args['metrics'] ) ? $args['metrics'] : array();
		$f->subject     = $subject;
		$f->fix         = isset( $args['fix'] ) ? $args['fix'] : null;

		if ( ! $f->fix && '' !== static::ADVICE && in_array( $status, array( 'notice', 'warning', 'critical' ), true ) ) {
			$f->fix = FixPlan::brief( static::ADVICE, static::RISK );
		}
		return $f;
	}

	protected function pass( $evidence, array $metrics = array() ) {
		return new CheckResult( array( $this->finding( 'pass', $evidence, array( 'metrics' => $metrics ) ) ) );
	}

	protected function skip( $reason ) {
		return new CheckResult( array( $this->finding( 'skipped', $reason, array( 'skip_reason' => $reason ) ) ) );
	}

	protected function issue( $status, $evidence, array $args = array() ) {
		return new CheckResult( array( $this->finding( $status, $evidence, $args ) ) );
	}

	/** Returns the findings, or a single pass when there are none. */
	protected function result( array $findings, $pass_evidence, array $metrics = array() ) {
		return $findings ? new CheckResult( $findings ) : $this->pass( $pass_evidence, $metrics );
	}

	/** First few items of a list, for evidence strings. */
	protected static function sample( array $items, $max = 5 ) {
		$out = implode( ', ', array_slice( $items, 0, $max ) );
		return count( $items ) > $max ? $out . ' (+' . ( count( $items ) - $max ) . ' more)' : $out;
	}
}
