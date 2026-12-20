<?php
namespace BuildWeb\Audit\Core;

defined( 'ABSPATH' ) || exit;

final class FixPlan {
	public $kind;
	public $strategy   = '';
	public $params     = array();
	public $risk       = 'needs_review';
	public $reversible = false;
	public $brief      = '';

	public static function bounded( $strategy, array $params, $risk = 'safe' ) {
		// Risky work is never a bounded strategy, whatever a caller asks for.
		if ( ! in_array( $risk, array( 'safe', 'needs_review' ), true ) ) {
			return self::brief( sprintf( 'Manual change required (strategy %s).', $strategy ), $risk );
		}
		$p             = new self();
		$p->kind       = 'bounded';
		$p->strategy   = $strategy;
		$p->params     = $params;
		$p->risk       = $risk;
		$p->reversible = true;
		return $p;
	}

	public static function brief( $brief, $risk = 'needs_review', $reversible = true ) {
		$p             = new self();
		$p->kind       = 'brief';
		$p->brief      = $brief;
		$p->risk       = $risk;
		$p->reversible = $reversible;
		return $p;
	}

	public function to_array() {
		return get_object_vars( $this );
	}
}
