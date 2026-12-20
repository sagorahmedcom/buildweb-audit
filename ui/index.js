/** @jsxRuntime classic */
/** @jsx createElement */
/** @jsxFrag Fragment */
// Classic runtime on purpose: WordPress 6.0 does not ship react-jsx-runtime.
import { createElement, Fragment, render, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';

const boot = window.bwaData;
const ISSUES = [ 'critical', 'warning', 'notice' ];
const pageUrl = ( page, extra = '' ) => `${ boot.urls.admin }?page=${ page }${ extra }`;
const statusLabel = ( s ) =>
	( {
		critical: __( 'Critical', 'buildweb-audit' ),
		warning: __( 'Warning', 'buildweb-audit' ),
		notice: __( 'Notice', 'buildweb-audit' ),
		pass: __( 'Passed', 'buildweb-audit' ),
		skipped: __( 'Skipped', 'buildweb-audit' ),
		error: __( 'Error', 'buildweb-audit' ),
	}[ s ] || s );

/** A real form post to admin-post: the server stays the only place that acts. */
function Post( { action, nonce, fields = {}, children, className = '' } ) {
	return (
		<form method="post" action={ boot.urls.post } className={ `bwa-post ${ className }` }>
			<input type="hidden" name="action" value={ `bwa_${ action }` } />
			<input type="hidden" name="_wpnonce" value={ nonce || boot.nonces[ action ] } />
			{ Object.keys( fields ).map( ( k ) => (
				<input key={ k } type="hidden" name={ k } value={ fields[ k ] } />
			) ) }
			{ children }
		</form>
	);
}

const Btn = ( { primary, ...props } ) => <button className={ `bwa-btn${ primary ? ' is-primary' : '' }` } type="submit" { ...props } />;
const Tag = ( { status } ) => <span className={ `bwa-tag is-${ status }` }>{ statusLabel( status ) }</span>;
const Empty = ( { children } ) => <div className="bwa-panel bwa-empty">{ children }</div>;

async function ajax( action, data = {} ) {
	const body = new URLSearchParams( { action, _ajax_nonce: boot.nonces.run, ...data } );
	const json = await ( await fetch( boot.urls.ajax, { method: 'POST', credentials: 'same-origin', body } ) ).json();
	if ( ! json.success ) {
		throw new Error( action );
	}
	return json.data;
}

function RunControl( { domains, onDone } ) {
	const [ profile, setProfile ] = useState( 'full' );
	const [ progress, setProgress ] = useState( null );
	const [ failed, setFailed ] = useState( false );

	const start = async () => {
		setFailed( false );
		setProgress( { done: 0, total: 0, current: '' } );
		try {
			const { run_id: id } = await ajax( 'bwa_run_start', { profile } );
			let p;
			do {
				p = await ajax( 'bwa_run_step', { run_id: id } );
				setProgress( p );
			} while ( ! p.finished );
			onDone( await ajax( 'bwa_data' ) );
		} catch ( e ) {
			setFailed( true );
		}
		setProgress( null );
	};

	return (
		<div className="bwa-run">
			<div className="bwa-row">
				<select value={ profile } onChange={ ( e ) => setProfile( e.target.value ) } aria-label={ __( 'What to audit', 'buildweb-audit' ) }>
					<option value="full">{ __( 'Full audit', 'buildweb-audit' ) }</option>
					<option value="quick">{ __( 'Quick audit', 'buildweb-audit' ) }</option>
					{ domains.map( ( d ) => (
						<option key={ d.id } value={ d.id }>{ d.label }</option>
					) ) }
				</select>
				<Btn type="button" onClick={ start } disabled={ !! progress }>{ __( 'Run audit', 'buildweb-audit' ) }</Btn>
			</div>
			<div role="status">
				{ progress && (
					<Fragment>
						<progress max={ progress.total || 1 } value={ progress.done } />
						<span>{ progress.done } / { progress.total } { progress.current }</span>
					</Fragment>
				) }
				{ failed && <span>{ __( 'The audit stopped. Reload the page and try again.', 'buildweb-audit' ) }</span> }
			</div>
		</div>
	);
}

function Overview() {
	const [ data, setData ] = useState( boot );
	const { run, domains, top = [] } = data;
	return (
		<Fragment>
			<div className="bwa-bento">
				<section className="bwa-tile bwa-hero">
					<span>{ __( 'Overall score', 'buildweb-audit' ) }</span>
					<strong>{ run && run.overall !== null ? run.overall : '–' }</strong>
					<small>
						{ run
							? /* translators: 1: date, 2: profile. */
							  sprintf( __( 'Last run %1$s UTC (%2$s)', 'buildweb-audit' ), run.finished_at, run.profile )
							: __( 'No audit yet.', 'buildweb-audit' ) }
					</small>
					<RunControl domains={ domains } onDone={ setData } />
				</section>
				{ domains.map( ( d ) => (
					<a key={ d.id } className={ `bwa-tile is-${ d.band }` } href={ pageUrl( 'bwa-report', `&domain=${ d.id }` ) }>
						<span>{ d.label }</span>
						<strong>{ d.score === null ? '–' : d.score }</strong>
						<small>{ d.delta ? ( d.delta > 0 ? '+' : '' ) + d.delta : '' }</small>
					</a>
				) ) }
			</div>
			{ data.pending > 0 && (
				<a className="bwa-panel bwa-pending" href={ pageUrl( 'bwa-approvals' ) }>
					{ sprintf( /* translators: %d: number of fixes. */ _n( '%d fix is waiting for your approval.', '%d fixes are waiting for your approval.', data.pending, 'buildweb-audit' ), data.pending ) }
				</a>
			) }
			{ top.length > 0 && (
				<section className="bwa-panel">
					<h2>{ __( 'Fix these first', 'buildweb-audit' ) }</h2>
					{ top.map( ( f ) => (
						<div key={ f.finding_id } className="bwa-line">
							<Tag status={ f.status } />
							<span className="bwa-grow">{ f.title }</span>
							{ f.fix && f.fix.kind === 'bounded' ? (
								<Post action="request" fields={ { finding_id: f.finding_id } }>
									<Btn>{ __( 'Preview fix', 'buildweb-audit' ) }</Btn>
								</Post>
							) : (
								<a className="bwa-btn" href={ pageUrl( 'bwa-report', `&domain=${ f.domain }` ) }>{ __( 'View', 'buildweb-audit' ) }</a>
							) }
						</div>
					) ) }
				</section>
			) }
		</Fragment>
	);
}

function Finding( { f } ) {
	const [ copied, setCopied ] = useState( false );
	const { fix } = f;
	return (
		<details className="bwa-panel bwa-finding">
			<summary>
				<Tag status={ f.status } /> <strong>{ f.title }</strong> <span className="bwa-muted">{ ( f.evidence || '' ).slice( 0, 120 ) }</span>
			</summary>
			<p><b>{ __( 'Measured', 'buildweb-audit' ) }:</b> { f.evidence }</p>
			<p><b>{ __( 'Why it matters', 'buildweb-audit' ) }:</b> { f.explanation }</p>
			{ fix && fix.kind === 'bounded' && (
				<Fragment>
					<p>{ sprintf( /* translators: %s: risk label. */ __( 'A reversible fix is available (risk: %s). Nothing changes until you approve it.', 'buildweb-audit' ), fix.risk ) }</p>
					<Post action="request" fields={ { finding_id: f.finding_id } }>
						<Btn primary>{ __( 'Preview fix', 'buildweb-audit' ) }</Btn>
					</Post>
				</Fragment>
			) }
			{ fix && fix.kind !== 'bounded' && (
				<Fragment>
					<p><b>{ __( 'What to do', 'buildweb-audit' ) }</b> ({ fix.risk })</p>
					<pre>{ fix.brief }</pre>
					<Btn type="button" onClick={ () => navigator.clipboard.writeText( fix.brief ).then( () => setCopied( true ) ) }>
						{ copied ? __( 'Copied', 'buildweb-audit' ) : __( 'Copy brief', 'buildweb-audit' ) }
					</Btn>
				</Fragment>
			) }
			{ ISSUES.includes( f.status ) && (
				<Post action="snooze" fields={ { finding_id: f.finding_id } } className="bwa-row bwa-snooze">
					<input type="text" name="reason" required placeholder={ __( 'Reason', 'buildweb-audit' ) } aria-label={ __( 'Reason', 'buildweb-audit' ) } />
					<input type="date" name="until" required aria-label={ __( 'Snooze until', 'buildweb-audit' ) } />
					<Btn>{ __( 'Snooze', 'buildweb-audit' ) }</Btn>
				</Post>
			) }
		</details>
	);
}

function Issues() {
	const [ domain, setDomain ] = useState( new URLSearchParams( window.location.search ).get( 'domain' ) || '' );
	const [ status, setStatus ] = useState( '' );
	const [ shown, setShown ] = useState( 50 );
	if ( ! boot.run ) {
		return <Empty>{ __( 'Run an audit first.', 'buildweb-audit' ) }</Empty>;
	}
	const list = ( boot.findings || [] ).filter(
		( f ) => ( ! domain || f.domain === domain ) && ( status ? f.status === status : ISSUES.includes( f.status ) )
	);
	return (
		<Fragment>
			<div className="bwa-row bwa-bar">
				<select value={ domain } onChange={ ( e ) => setDomain( e.target.value ) } aria-label={ __( 'Domain', 'buildweb-audit' ) }>
					<option value="">{ __( 'All domains', 'buildweb-audit' ) }</option>
					{ boot.domains.map( ( d ) => (
						<option key={ d.id } value={ d.id }>{ d.label }</option>
					) ) }
				</select>
				<select value={ status } onChange={ ( e ) => setStatus( e.target.value ) } aria-label={ __( 'Status', 'buildweb-audit' ) }>
					<option value="">{ __( 'Issues', 'buildweb-audit' ) }</option>
					{ [ ...ISSUES, 'pass', 'skipped', 'error' ].map( ( s ) => (
						<option key={ s } value={ s }>{ statusLabel( s ) }</option>
					) ) }
				</select>
				<span className="bwa-grow">{ sprintf( /* translators: %d: number of findings. */ __( '%d findings', 'buildweb-audit' ), list.length ) }</span>
				<Post action="export" fields={ { format: 'html' } }><Btn>{ __( 'Export HTML report', 'buildweb-audit' ) }</Btn></Post>
				<Post action="export" fields={ { format: 'json' } }><Btn>{ __( 'Export JSON', 'buildweb-audit' ) }</Btn></Post>
			</div>
			{ list.slice( 0, shown ).map( ( f ) => (
				<Finding key={ f.finding_id } f={ f } />
			) ) }
			{ list.length > shown && <Btn type="button" onClick={ () => setShown( shown + 50 ) }>{ __( 'Show more', 'buildweb-audit' ) }</Btn> }
		</Fragment>
	);
}

function Approvals() {
	if ( ! boot.approvals.length ) {
		return <Empty>{ __( 'Nothing is waiting.', 'buildweb-audit' ) }</Empty>;
	}
	return boot.approvals.map( ( a ) => (
		<section key={ a.approval_id } className="bwa-panel">
			<h2>{ a.title }</h2>
			<p><code>{ a.finding_id }</code> · { a.evidence }</p>
			<p><strong>{ a.preview.summary }</strong></p>
			<div className="bwa-diff">
				<div><b>{ __( 'Before', 'buildweb-audit' ) }</b><pre>{ JSON.stringify( a.preview.before, null, 2 ) }</pre></div>
				<div><b>{ __( 'After', 'buildweb-audit' ) }</b><pre>{ JSON.stringify( a.preview.after, null, 2 ) }</pre></div>
			</div>
			<p className="bwa-muted">{ sprintf( /* translators: 1: origin, 2: date. */ __( 'Requested via %1$s. Expires %2$s UTC.', 'buildweb-audit' ), a.requested_via, a.expires_at ) }</p>
			{ a.state === 'pending' ? (
				<div className="bwa-row">
					<Post action="decide" nonce={ a.nonce } fields={ { approval_id: a.approval_id, decision: 'approve' } }>
						<Btn primary>{ __( 'Approve', 'buildweb-audit' ) }</Btn>
					</Post>
					<Post action="decide" nonce={ a.nonce } fields={ { approval_id: a.approval_id, decision: 'reject' } }>
						<Btn>{ __( 'Reject', 'buildweb-audit' ) }</Btn>
					</Post>
				</div>
			) : (
				<Fragment>
					<p>{ __( 'Approved. The agent can apply it, or you can apply it now.', 'buildweb-audit' ) }</p>
					<Post action="apply" fields={ { approval_id: a.approval_id } }><Btn primary>{ __( 'Apply now', 'buildweb-audit' ) }</Btn></Post>
				</Fragment>
			) }
		</section>
	) );
}

function History() {
	return (
		<Fragment>
			<section className="bwa-panel">
				<h2>{ __( 'Audit runs', 'buildweb-audit' ) }</h2>
				<table>
					<thead>
						<tr>
							<th>#</th>
							<th>{ __( 'Started (UTC)', 'buildweb-audit' ) }</th>
							<th>{ __( 'Profile', 'buildweb-audit' ) }</th>
							<th>{ __( 'Trigger', 'buildweb-audit' ) }</th>
							<th>{ __( 'Score', 'buildweb-audit' ) }</th>
							<th />
						</tr>
					</thead>
					<tbody>
						{ boot.runs.map( ( r ) => (
							<tr key={ r.run_id }>
								<td>{ r.run_id }</td>
								<td>{ r.started }</td>
								<td>{ r.profile }</td>
								<td>{ r.trigger }</td>
								<td>{ r.score === null ? '–' : r.score }</td>
								<td><span className="bwa-meter" style={ { width: r.score || 0 } } /></td>
							</tr>
						) ) }
					</tbody>
				</table>
			</section>
			<section className="bwa-panel">
				<h2>{ __( 'Applied fixes', 'buildweb-audit' ) }</h2>
				{ ! boot.fixes.length && <p>{ __( 'No fixes applied yet.', 'buildweb-audit' ) }</p> }
				{ boot.fixes.map( ( f ) => (
					<div key={ f.id } className="bwa-line">
						<span>{ f.applied_at }</span>
						<code className="bwa-grow">{ f.finding_id }</code>
						<span className="bwa-muted">{ f.strategy } · { f.applied_via }</span>
						{ f.reverted_at ? (
							<span>{ __( 'Undone', 'buildweb-audit' ) }</span>
						) : (
							<Post action="undo" fields={ { fix_log_id: f.id } }><Btn>{ __( 'Undo', 'buildweb-audit' ) }</Btn></Post>
						) }
					</div>
				) ) }
			</section>
		</Fragment>
	);
}

function Settings() {
	const s = boot.settings;
	const input = ( name, label, type ) => (
		<label className="bwa-field">
			<span>{ label }</span>
			<input type={ type } name={ `bwa[${ name }]` } defaultValue={ s[ name ] } autoComplete="off" />
		</label>
	);
	const box = ( name, label ) => (
		<label className="bwa-check">
			<input type="checkbox" name={ `bwa[${ name }]` } value="1" defaultChecked={ !! s[ name ] } /> { label }
		</label>
	);
	return (
		<Post action="settings" className="bwa-panel bwa-settings">
			{ input( 'retention', __( 'Runs to keep', 'buildweb-audit' ), 'number' ) }
			{ input( 'url_limit', __( 'Sampled URLs', 'buildweb-audit' ), 'number' ) }
			{ input( 'crawl_limit', __( 'Crawl check URLs', 'buildweb-audit' ), 'number' ) }
			{ input( 'pagespeed_key', __( 'PageSpeed API key', 'buildweb-audit' ), 'password' ) }
			{ input( 'wpscan_key', __( 'WPScan API token', 'buildweb-audit' ), 'password' ) }
			{ box( 'dns_lookups', __( 'Look up SPF and DMARC records', 'buildweb-audit' ) ) }
			<label className="bwa-field">
				<span>{ __( 'Scheduled audit', 'buildweb-audit' ) }</span>
				<select name="bwa[schedule]" defaultValue={ s.schedule }>
					<option value="">{ __( 'Off', 'buildweb-audit' ) }</option>
					<option value="daily">{ __( 'Daily', 'buildweb-audit' ) }</option>
					<option value="weekly">{ __( 'Weekly', 'buildweb-audit' ) }</option>
				</select>
			</label>
			<label className="bwa-field">
				<span>{ __( 'Disabled checks', 'buildweb-audit' ) }</span>
				<textarea name="bwa[disabled_checks]" rows="4" placeholder="seo.broken_links" defaultValue={ s.disabled_checks.join( '\n' ) } />
			</label>
			{ box( 'keep_data', __( 'Keep my data when the plugin is deleted', 'buildweb-audit' ) ) }
			<div><Btn primary>{ __( 'Save settings', 'buildweb-audit' ) }</Btn></div>
		</Post>
	);
}

const SCREENS = {
	bwa: [ __( 'Overview', 'buildweb-audit' ), Overview ],
	'bwa-report': [ __( 'Issues', 'buildweb-audit' ), Issues ],
	'bwa-approvals': [ __( 'Approvals', 'buildweb-audit' ), Approvals ],
	'bwa-history': [ __( 'History', 'buildweb-audit' ), History ],
	'bwa-settings': [ __( 'Settings', 'buildweb-audit' ), Settings ],
};

function App() {
	const Screen = SCREENS[ boot.page ][ 1 ];
	return (
		<Fragment>
			<header className="bwa-head">
				<span className="bwa-brand">BuildWeb Audit</span>
				<nav>
					{ Object.keys( SCREENS ).map( ( p ) => (
						<a key={ p } href={ pageUrl( p ) } aria-current={ p === boot.page ? 'page' : undefined }>
							{ SCREENS[ p ][ 0 ] }
							{ p === 'bwa-approvals' && boot.pending > 0 && <b>{ boot.pending }</b> }
						</a>
					) ) }
				</nav>
			</header>
			<Screen />
		</Fragment>
	);
}

render( <App />, document.getElementById( 'bwa-app' ) );
