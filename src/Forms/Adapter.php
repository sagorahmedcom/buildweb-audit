<?php
namespace BuildWeb\Audit\Forms;

defined( 'ABSPATH' ) || exit;

/**
 * Reads one form plugin into a common shape:
 * id, title, recipients (array), from, spam, confirmation, stores (bool|null),
 * entries (int|null, last 30 days), consent (bool|null).
 * null means "cannot tell" and is never reported as a problem.
 */
interface Adapter {
	public function slug();
	public function active();
	public function version();
	/** @return array|null null when the plugin's data is not in a shape we recognise. */
	public function forms();
}
