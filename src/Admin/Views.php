<?php
namespace BuildWeb\Audit\Admin;

use BuildWeb\Audit\Core\Registry;
use BuildWeb\Audit\Core\Score;
use BuildWeb\Audit\Data\Approvals;
use BuildWeb\Audit\Data\FixLog;
use BuildWeb\Audit\Data\Runs;
use BuildWeb\Audit\Data\Settings;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification -- read-only filters.

final class Views {

	public static function domain_label( $domain ) {
		$labels = array(
			'env'      => __( 'Environment', 'buildweb-audit' ),
			'db'       => __( 'Database', 'buildweb-audit' ),
			'perf'     => __( 'Performance', 'buildweb-audit' ),
			'vitals'   => __( 'Web Vitals', 'buildweb-audit' ),
			'seo'      => __( 'Search', 'buildweb-audit' ),
			'content'  => __( 'Content', 'buildweb-audit' ),
			'media'    => __( 'Media', 'buildweb-audit' ),
			'forms'    => __( 'Forms', 'buildweb-audit' ),
			'plugins'  => __( 'Plugins and theme', 'buildweb-audit' ),
			'security' => __( 'Security', 'buildweb-audit' ),
			'a11y'     => __( 'Accessibility', 'buildweb-audit' ),
			'privacy'  => __( 'Privacy', 'buildweb-audit' ),
			'ops'      => __( 'Operations', 'buildweb-audit' ),
			'woc'      => __( 'WooCommerce', 'buildweb-audit' ),
		);
		return $labels[ $domain ] ?? $domain;
	}

	private function open( $title ) {
		echo '<div class="wrap bwa"><h1>' . esc_html( $title ) . '</h1>';
		$key    = 'bwa_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( $notice ) {
			delete_transient( $key );
			printf( '<div class="notice notice-%s"><p>%s</p></div>', esc_attr( $notice[0] ), esc_html( $notice[1] ) );
		}
	}

	/** A POST button for an admin-post action. */
	private function form( $action, $nonce, array $fields, $label, $css_class = 'button' ) {
		echo '<form method="post" class="bwa-inline" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( $nonce );
		echo '<input type="hidden" name="action" value="' . esc_attr( 'bwa_' . $action ) . '">';
		foreach ( $fields as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
		}
		echo '<button type="submit" class="' . esc_attr( $css_class ) . '">' . esc_html( $label ) . '</button></form> ';
	}

	public function dashboard() {
		$this->open( 'BuildWeb Audit' );
		$run  = Runs::latest();
		$prev = $run ? Runs::latest( $run['profile'], $run['run_id'] ) : null;

		echo '<div class="bwa-run"><select id="bwa-profile">';
		echo '<option value="full">' . esc_html__( 'Full audit', 'buildweb-audit' ) . '</option><option value="quick">' . esc_html__( 'Quick audit', 'buildweb-audit' ) . '</option>';
		foreach ( Registry::DOMAINS as $d ) {
			echo '<option value="' . esc_attr( $d ) . '">' . esc_html( self::domain_label( $d ) ) . '</option>';
		}
		echo '</select> <button type="button" class="button button-primary" id="bwa-start">' . esc_html__( 'Run audit', 'buildweb-audit' ) . '</button>';
		echo '<div id="bwa-progress" hidden><progress max="100" value="0"></progress> <span></span></div></div>';

		$pending = Approvals::count_pending();
		if ( $pending ) {
			/* translators: %d: number of approvals. */
			echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=bwa-approvals' ) ) . '">' . esc_html( sprintf( __( '%d fixes are waiting for your approval.', 'buildweb-audit' ), $pending ) ) . '</a></p>';
		}
		if ( ! $run ) {
			echo '<p>' . esc_html__( 'No audit yet.', 'buildweb-audit' ) . '</p></div>';
			return;
		}
		$overall = $run['scores']['overall'] ?? null;
		echo '<div class="bwa-overall bwa-' . esc_attr( Score::band( $overall ) ) . '"><strong>' . esc_html( null === $overall ? '–' : $overall ) . '</strong><span>' . esc_html__( 'Overall', 'buildweb-audit' ) . '</span></div>';
		/* translators: 1: date, 2: profile. */
		echo '<p>' . esc_html( sprintf( __( 'Last run %1$s UTC (%2$s).', 'buildweb-audit' ), $run['finished_at'], $run['profile'] ) ) . '</p><div class="bwa-cards">';
		foreach ( Registry::DOMAINS as $d ) {
			$score = $run['scores']['domains'][ $d ] ?? null;
			$old   = $prev['scores']['domains'][ $d ] ?? null;
			$delta = ( null !== $score && null !== $old && $score !== $old ) ? sprintf( '%+d', $score - $old ) : '';
			echo '<a class="bwa-card bwa-' . esc_attr( Score::band( $score ) ) . '" href="' . esc_url( admin_url( 'admin.php?page=bwa-report&domain=' . $d ) ) . '">';
			echo '<strong>' . esc_html( null === $score ? '–' : $score ) . '</strong><span>' . esc_html( self::domain_label( $d ) ) . '</span><em>' . esc_html( $delta ) . '</em></a>';
		}
		echo '</div></div>';
	}

	public function report() {
		$this->open( __( 'Report', 'buildweb-audit' ) );
		$run = Runs::latest();
		if ( ! $run ) {
			echo '<p>' . esc_html__( 'Run an audit first.', 'buildweb-audit' ) . '</p></div>';
			return;
		}
		$domain = isset( $_GET['domain'] ) ? sanitize_key( $_GET['domain'] ) : '';
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
		$args   = array(
			'domain'          => $domain,
			'status'          => $status,
			'min_severity'    => $status ? '' : 'notice',
			'include_snoozed' => false,
			'limit'           => 50,
			'offset'          => ( $paged - 1 ) * 50,
		);
		$data   = Runs::findings( $run['run_id'], $args );

		echo '<form method="get"><input type="hidden" name="page" value="bwa-report"><select name="domain"><option value="">' . esc_html__( 'All domains', 'buildweb-audit' ) . '</option>';
		foreach ( Registry::DOMAINS as $d ) {
			echo '<option value="' . esc_attr( $d ) . '"' . selected( $domain, $d, false ) . '>' . esc_html( self::domain_label( $d ) ) . '</option>';
		}
		echo '</select> <select name="status"><option value="">' . esc_html__( 'Issues', 'buildweb-audit' ) . '</option>';
		foreach ( array( 'critical', 'warning', 'notice', 'pass', 'skipped', 'error' ) as $s ) {
			echo '<option value="' . esc_attr( $s ) . '"' . selected( $status, $s, false ) . '>' . esc_html( ucfirst( $s ) ) . '</option>';
		}
		echo '</select> <button class="button">' . esc_html__( 'Filter', 'buildweb-audit' ) . '</button></form>';

		$this->form( 'export', 'bwa_export', array( 'format' => 'html' ), __( 'Export HTML report', 'buildweb-audit' ) );
		$this->form( 'export', 'bwa_export', array( 'format' => 'json' ), __( 'Export JSON', 'buildweb-audit' ) );

		/* translators: %d: number of findings. */
		echo '<p>' . esc_html( sprintf( __( '%d findings', 'buildweb-audit' ), $data['total'] ) ) . '</p>';
		foreach ( $data['items'] as $f ) {
			$this->finding( $f );
		}
		echo '<p>';
		echo wp_kses_post(
			(string) paginate_links(
				array(
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => (int) ceil( $data['total'] / 50 ),
				)
			)
		);
		echo '</p></div>';
	}

	private function finding( array $f ) {
		echo '<details class="bwa-finding"><summary><span class="bwa-tag bwa-s-' . esc_attr( $f['status'] ) . '">' . esc_html( $f['status'] ) . '</span> <strong>' . esc_html( $f['title'] ) . '</strong> <span class="bwa-evidence">' . esc_html( wp_html_excerpt( $f['evidence'], 120, '…' ) ) . '</span></summary>';
		echo '<p><b>' . esc_html__( 'Measured', 'buildweb-audit' ) . ':</b> ' . esc_html( $f['evidence'] ) . '</p>';
		echo '<p><b>' . esc_html__( 'Why it matters', 'buildweb-audit' ) . ':</b> ' . esc_html( $f['explanation'] ) . '</p>';
		$fix = $f['fix'];
		if ( $fix && 'bounded' === $fix['kind'] ) {
			/* translators: %s: risk label. */
			echo '<p>' . esc_html( sprintf( __( 'A reversible fix is available (risk: %s). Nothing changes until you approve it.', 'buildweb-audit' ), $fix['risk'] ) ) . '</p>';
			$this->form( 'request', 'bwa_request', array( 'finding_id' => $f['finding_id'] ), __( 'Preview fix', 'buildweb-audit' ), 'button button-primary' );
		} elseif ( $fix ) {
			echo '<p><b>' . esc_html__( 'What to do', 'buildweb-audit' ) . '</b> (' . esc_html( $fix['risk'] ) . ')</p><pre class="bwa-brief">' . esc_html( $fix['brief'] ) . '</pre><button type="button" class="button bwa-copy">' . esc_html__( 'Copy brief', 'buildweb-audit' ) . '</button>';
		}
		if ( in_array( $f['status'], array( 'notice', 'warning', 'critical' ), true ) ) {
			echo '<form method="post" class="bwa-snooze" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( 'bwa_snooze' );
			echo '<input type="hidden" name="action" value="bwa_snooze"><input type="hidden" name="finding_id" value="' . esc_attr( $f['finding_id'] ) . '">';
			echo '<input type="text" name="reason" required placeholder="' . esc_attr__( 'Reason', 'buildweb-audit' ) . '"> <input type="date" name="until" required> <button class="button">' . esc_html__( 'Snooze', 'buildweb-audit' ) . '</button></form>';
		}
		echo '</details>';
	}

	public function approvals() {
		$this->open( __( 'Approvals', 'buildweb-audit' ) );
		$rows = array_merge( Approvals::in_state( 'pending' ), Approvals::in_state( 'approved' ) );
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'Nothing is waiting.', 'buildweb-audit' ) . '</p></div>';
			return;
		}
		foreach ( $rows as $a ) {
			$finding = Runs::finding( $a['finding_id'], $a['run_id'] );
			echo '<div class="bwa-approval"><h2>' . esc_html( $finding['title'] ?? $a['finding_id'] ) . '</h2>';
			echo '<p><code>' . esc_html( $a['finding_id'] ) . '</code> · ' . esc_html( $finding['evidence'] ?? '' ) . '</p>';
			echo '<p><strong>' . esc_html( $a['preview']['summary'] ) . '</strong></p><div class="bwa-diff">';
			foreach ( array(
				'before' => __( 'Before', 'buildweb-audit' ),
				'after'  => __( 'After', 'buildweb-audit' ),
			) as $k => $label ) {
				echo '<div><b>' . esc_html( $label ) . '</b><pre>' . esc_html( wp_json_encode( $a['preview'][ $k ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) . '</pre></div>';
			}
			/* translators: 1: origin, 2: date. */
			echo '</div><p>' . esc_html( sprintf( __( 'Requested via %1$s. Expires %2$s UTC.', 'buildweb-audit' ), $a['requested_via'], $a['expires_at'] ) ) . '</p>';
			$id = $a['approval_id'];
			if ( 'pending' === $a['state'] ) {
				$this->form(
					'decide',
					'bwa_decide_' . $id,
					array(
						'approval_id' => $id,
						'decision'    => 'approve',
					),
					__( 'Approve', 'buildweb-audit' ),
					'button button-primary'
				);
				$this->form(
					'decide',
					'bwa_decide_' . $id,
					array(
						'approval_id' => $id,
						'decision'    => 'reject',
					),
					__( 'Reject', 'buildweb-audit' )
				);
			} else {
				echo '<p>' . esc_html__( 'Approved. The agent can apply it, or you can apply it now.', 'buildweb-audit' ) . '</p>';
				$this->form( 'apply', 'bwa_apply', array( 'approval_id' => $id ), __( 'Apply now', 'buildweb-audit' ), 'button button-primary' );
			}
			echo '</div>';
		}
		echo '</div>';
	}

	public function history() {
		$this->open( __( 'History', 'buildweb-audit' ) );
		echo '<h2>' . esc_html__( 'Audit runs', 'buildweb-audit' ) . '</h2><table class="widefat striped"><thead><tr><th>#</th><th>' . esc_html__( 'Started (UTC)', 'buildweb-audit' ) . '</th><th>' . esc_html__( 'Profile', 'buildweb-audit' ) . '</th><th>' . esc_html__( 'Trigger', 'buildweb-audit' ) . '</th><th>' . esc_html__( 'Score', 'buildweb-audit' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( Runs::all( 30 ) as $r ) {
			$score = $r['scores']['overall'] ?? null;
			echo '<tr><td>' . (int) $r['run_id'] . '</td><td>' . esc_html( $r['started_at'] ) . '</td><td>' . esc_html( $r['profile'] ) . '</td><td>' . esc_html( $r['trigger_type'] ) . '</td><td>' . esc_html( null === $score ? '–' : $score ) . '</td>';
			echo '<td><span class="bwa-bar" style="width:' . (int) $score . 'px"></span></td></tr>';
		}
		echo '</tbody></table><h2>' . esc_html__( 'Applied fixes', 'buildweb-audit' ) . '</h2><table class="widefat striped"><tbody>';
		foreach ( FixLog::all() as $log ) {
			echo '<tr><td>' . esc_html( $log['applied_at'] ) . '</td><td><code>' . esc_html( $log['finding_id'] ) . '</code></td><td>' . esc_html( $log['strategy'] . ' · ' . $log['applied_via'] ) . '</td><td>';
			if ( $log['reverted_at'] ) {
				echo esc_html__( 'Undone', 'buildweb-audit' );
			} else {
				$this->form( 'undo', 'bwa_undo', array( 'fix_log_id' => $log['id'] ), __( 'Undo', 'buildweb-audit' ) );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public function settings() {
		$this->open( __( 'Settings', 'buildweb-audit' ) );
		$s = Settings::all();
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'bwa_settings' );
		echo '<input type="hidden" name="action" value="bwa_settings"><table class="form-table">';
		$row  = static function ( $label, $field ) {
			echo '<tr><th>' . esc_html( $label ) . '</th><td>';
			$field();
			echo '</td></tr>';
		};
		$text = static function ( $name, $value, $type = 'text' ) {
			return static function () use ( $name, $value, $type ) {
				echo '<input class="regular-text" type="' . esc_attr( $type ) . '" name="bwa[' . esc_attr( $name ) . ']" value="' . esc_attr( $value ) . '" autocomplete="off">';
			};
		};
		$box  = static function ( $name, $value, $help ) {
			return static function () use ( $name, $value, $help ) {
				echo '<label><input type="checkbox" name="bwa[' . esc_attr( $name ) . ']" value="1"' . checked( $value, true, false ) . '> ' . esc_html( $help ) . '</label>';
			};
		};
		$row( __( 'Runs to keep', 'buildweb-audit' ), $text( 'retention', $s['retention'], 'number' ) );
		$row( __( 'Sampled URLs', 'buildweb-audit' ), $text( 'url_limit', $s['url_limit'], 'number' ) );
		$row( __( 'Crawl check URLs', 'buildweb-audit' ), $text( 'crawl_limit', $s['crawl_limit'], 'number' ) );
		$row( __( 'PageSpeed API key', 'buildweb-audit' ), $text( 'pagespeed_key', $s['pagespeed_key'], 'password' ) );
		$row( __( 'WPScan API token', 'buildweb-audit' ), $text( 'wpscan_key', $s['wpscan_key'], 'password' ) );
		$row( __( 'DNS lookups', 'buildweb-audit' ), $box( 'dns_lookups', $s['dns_lookups'], __( 'Look up SPF and DMARC records', 'buildweb-audit' ) ) );
		$row(
			__( 'Scheduled audit', 'buildweb-audit' ),
			static function () use ( $s ) {
				echo '<select name="bwa[schedule]">';
				foreach ( array(
					''       => __( 'Off', 'buildweb-audit' ),
					'daily'  => __( 'Daily', 'buildweb-audit' ),
					'weekly' => __( 'Weekly', 'buildweb-audit' ),
				) as $v => $l ) {
					echo '<option value="' . esc_attr( $v ) . '"' . selected( $s['schedule'], $v, false ) . '>' . esc_html( $l ) . '</option>';
				}
				echo '</select>';
			}
		);
		$row(
			__( 'Disabled checks', 'buildweb-audit' ),
			static function () use ( $s ) {
				echo '<textarea name="bwa[disabled_checks]" rows="4" class="large-text code" placeholder="seo.broken_links">' . esc_textarea( implode( "\n", $s['disabled_checks'] ) ) . '</textarea>';
			}
		);
		$row( __( 'Uninstall', 'buildweb-audit' ), $box( 'keep_data', $s['keep_data'], __( 'Keep my data when the plugin is deleted', 'buildweb-audit' ) ) );
		echo '</table>';
		submit_button();
		echo '</form></div>';
	}
}
