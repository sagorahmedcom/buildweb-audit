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
		critical: __( 'Urgent', 'buildweb-audit' ),
		warning: __( 'Important', 'buildweb-audit' ),
		notice: __( 'Small', 'buildweb-audit' ),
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

function RunControl( { domains, onDone, simple } ) {
	const [ profile, setProfile ] = useState( 'full' );
	const [ progress, setProgress ] = useState( null );
	const [ failed, setFailed ] = useState( false );

	const start = async () => {
		setFailed( false );
		setProgress( { done: 0, total: 0, current: '' } );
		try {
			const { run_id: id } = await ajax( 'bwa_run_start', { profile: simple ? 'full' : profile } );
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
				{ ! simple && (
					<select value={ profile } onChange={ ( e ) => setProfile( e.target.value ) } aria-label={ __( 'What to audit', 'buildweb-audit' ) }>
						<option value="full">{ __( 'Full audit', 'buildweb-audit' ) }</option>
						<option value="quick">{ __( 'Quick audit', 'buildweb-audit' ) }</option>
						{ domains.map( ( d ) => (
							<option key={ d.id } value={ d.id }>{ d.label }</option>
						) ) }
					</select>
				) }
				<Btn type="button" onClick={ start } disabled={ !! progress }>{ simple ? __( 'Check my site', 'buildweb-audit' ) : __( 'Run audit', 'buildweb-audit' ) }</Btn>
			</div>
			<div role="status">
				{ progress && (
					<Fragment>
						<progress max={ progress.total || 1 } value={ progress.done } />
						<span>{ sprintf( /* translators: 1: done, 2: total. */ __( 'Checking %1$d of %2$d…', 'buildweb-audit' ), progress.done, progress.total ) }</span>
					</Fragment>
				) }
				{ failed && <span>{ __( 'The audit stopped. Reload the page and try again.', 'buildweb-audit' ) }</span> }
			</div>
		</div>
	);
}

/** One button: preview a reversible fix, or show the steps. */
function Action( { f, open, onToggle } ) {
	if ( f.fix && f.fix.kind === 'bounded' ) {
		return (
			<Post action="request" fields={ { finding_id: f.finding_id } }>
				<Btn primary>{ __( 'Fix it', 'buildweb-audit' ) }</Btn>
			</Post>
		);
	}
	return <Btn type="button" aria-expanded={ open } onClick={ onToggle }>{ open ? __( 'Hide', 'buildweb-audit' ) : __( 'Show me how', 'buildweb-audit' ) }</Btn>;
}

function Todo( { f, number } ) {
	const [ open, setOpen ] = useState( false );
	return (
		<section className="bwa-panel bwa-todo">
			<span className="bwa-num">{ number }</span>
			<div className="bwa-grow">
				<h2>{ f.plain.title }</h2>
				<p className="bwa-muted">{ f.plain.why }</p>
				{ open && <p className="bwa-how">{ f.plain.how }</p> }
			</div>
			<Action f={ f } open={ open } onToggle={ () => setOpen( ! open ) } />
		</section>
	);
}

function verdict( run, top ) {
	if ( ! run ) {
		return __( 'Let us check your site', 'buildweb-audit' );
	}
	if ( top[ 0 ] && top[ 0 ].status === 'critical' ) {
		return __( 'Something needs your attention now', 'buildweb-audit' );
	}
	if ( run.overall >= 90 ) {
		return __( 'Your site is in great shape', 'buildweb-audit' );
	}
	return run.overall >= 70 ? __( 'Your site is in good shape', 'buildweb-audit' ) : __( 'Your site needs some work', 'buildweb-audit' );
}

function Overview() {
	const [ data, setData ] = useState( boot );
	const [ areas, setAreas ] = useState( false );
	const { run, domains, top = [], issues = 0 } = data;
	return (
		<Fragment>
			<section className="bwa-tile bwa-hero">
				{ run && run.overall !== null && <strong title={ __( 'Score out of 100', 'buildweb-audit' ) }>{ run.overall }</strong> }
				<div className="bwa-grow">
					<h2>{ verdict( run, top ) }</h2>
					<span>
						{ ! run && __( 'It takes a minute or two and changes nothing.', 'buildweb-audit' ) }
						{ run && ( top.length
							? sprintf( /* translators: %d: number of things. */ _n( 'Start with this %d thing.', 'Start with these %d things.', top.length, 'buildweb-audit' ), top.length )
							: __( 'Nothing needs doing right now.', 'buildweb-audit' ) ) }
					</span>
				</div>
				<RunControl simple domains={ domains } onDone={ setData } />
			</section>
			{ data.pending > 0 && (
				<a className="bwa-panel bwa-pending" href={ pageUrl( 'bwa-approvals' ) }>
					{ sprintf( /* translators: %d: number of fixes. */ _n( '%d fix is waiting for your approval.', '%d fixes are waiting for your approval.', data.pending, 'buildweb-audit' ), data.pending ) }
				</a>
			) }
			{ top.map( ( f, i ) => (
				<Todo key={ f.finding_id } f={ f } number={ i + 1 } />
			) ) }
			<div className="bwa-row bwa-more">
				{ issues > top.length && (
					<a href={ pageUrl( 'bwa-report' ) }>{ sprintf( /* translators: %d: number of things. */ _n( 'Show %d more thing', 'Show %d more things', issues - top.length, 'buildweb-audit' ), issues - top.length ) }</a>
				) }
				<span className="bwa-grow" />
				{ run && (
					<button type="button" className="bwa-link" aria-expanded={ areas } onClick={ () => setAreas( ! areas ) }>
						{ areas ? __( 'Hide areas and scores', 'buildweb-audit' ) : __( 'Show all areas and scores', 'buildweb-audit' ) }
					</button>
				) }
			</div>
			{ areas && (
				<Fragment>
					<p className="bwa-muted">{ sprintf( /* translators: 1: date, 2: profile. */ __( 'Last run %1$s UTC (%2$s)', 'buildweb-audit' ), run.finished_at, run.profile ) }</p>
					<div className="bwa-bento">
						{ domains.map( ( d ) => (
							<a key={ d.id } className={ `bwa-tile is-${ d.band }` } href={ pageUrl( 'bwa-report', `&domain=${ d.id }` ) }>
								<span>{ d.label }</span>
								<strong>{ d.score === null ? '–' : d.score }</strong>
								<small>{ d.delta ? ( d.delta > 0 ? '+' : '' ) + d.delta : '' }</small>
							</a>
						) ) }
					</div>
					<RunControl domains={ domains } onDone={ setData } />
				</Fragment>
			) }
		</Fragment>
	);
}

function Finding( { f } ) {
	const [ copied, setCopied ] = useState( false );
	const { fix, plain } = f;
	const issue = ISSUES.includes( f.status );
	return (
		<details className="bwa-panel bwa-finding">
			<summary>
				<Tag status={ f.status } /> <strong>{ issue ? plain.title : f.title }</strong>
			</summary>
			{ issue && (
				<Fragment>
					<p>{ plain.why }</p>
					<p className="bwa-how">{ plain.how }</p>
					{ fix && fix.kind === 'bounded' && (
						<Fragment>
							<Post action="request" fields={ { finding_id: f.finding_id } }>
								<Btn primary>{ __( 'Fix it', 'buildweb-audit' ) }</Btn>
							</Post>
							<p className="bwa-muted">{ __( 'You see a preview first. Nothing changes until you approve it, and you can undo it.', 'buildweb-audit' ) }</p>
						</Fragment>
					) }
				</Fragment>
			) }
			<details className="bwa-tech">
				<summary>{ __( 'Technical details', 'buildweb-audit' ) }</summary>
				<p><b>{ f.title }</b></p>
				<p>{ f.evidence || f.skip_reason }</p>
				<p>{ f.explanation }</p>
				{ fix && fix.kind !== 'bounded' && (
					<Fragment>
						<pre>{ fix.brief }</pre>
						<Btn type="button" onClick={ () => navigator.clipboard.writeText( fix.brief ).then( () => setCopied( true ) ) }>
							{ copied ? __( 'Copied', 'buildweb-audit' ) : __( 'Copy for your developer', 'buildweb-audit' ) }
						</Btn>
					</Fragment>
				) }
				{ issue && (
					<Post action="snooze" fields={ { finding_id: f.finding_id } } className="bwa-row bwa-snooze">
						<input type="text" name="reason" required placeholder={ __( 'Reason', 'buildweb-audit' ) } aria-label={ __( 'Reason', 'buildweb-audit' ) } />
						<input type="date" name="until" required aria-label={ __( 'Hide until', 'buildweb-audit' ) } />
						<Btn>{ __( 'Hide until then', 'buildweb-audit' ) }</Btn>
					</Post>
				) }
			</details>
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
				<select value={ domain } onChange={ ( e ) => setDomain( e.target.value ) } aria-label={ __( 'Area', 'buildweb-audit' ) }>
					<option value="">{ __( 'All areas', 'buildweb-audit' ) }</option>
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
