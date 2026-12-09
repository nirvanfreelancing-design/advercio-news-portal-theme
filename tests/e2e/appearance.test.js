/**
 * v1.2.0 appearance & layout customizer, end to end: Customizer panels,
 * live preview per device, presets, resets, warnings, publishing, the
 * Advercio Theme dashboard and Presets & Backup. Requires admin/admin on the
 * staging site (ANP_ADMIN_USER / ANP_ADMIN_PASS to override). Leaves the
 * site's appearance settings empty (original design) when it finishes.
 *
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/appearance.test.js
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'fs' );
const os = require( 'os' );
const path = require( 'path' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
let browser, ctx, p;

async function resetAll() {
	await p.goto( BASE + '/wp-admin/admin.php?page=advercio-np-theme' );
	const form = p.locator( '.anp-ap__reset-all' );
	if ( await form.count() ) {
		p.once( 'dialog', ( d ) => d.accept() );
		await Promise.all( [ p.waitForNavigation(), form.locator( 'button' ).click() ] );
	}
}

async function openCustomizer( panel ) {
	await p.goto( BASE + '/wp-admin/customize.php?autofocus[panel]=anp_' + panel, { waitUntil: 'networkidle' } );
	await p.waitForFunction( () => window.wp && wp.customize && wp.customize.previewer && document.querySelector( '#customize-preview iframe' ) );
	await p.waitForTimeout( 1500 );
}

function preview() {
	return p.frames().find( ( f ) => f.url().includes( 'customize_changeset_uuid' ) );
}

async function setSetting( id, value ) {
	await p.evaluate( ( [ i, v ] ) => wp.customize( i ).set( v ), [ id, value ] );
}

async function waitPreview( fn, arg ) {
	for ( let i = 0; i < 40; i++ ) {
		const f = preview();
		if ( f ) {
			try {
				if ( await f.evaluate( fn, arg ) ) {
					return true;
				}
			} catch ( e ) {}
		}
		await p.waitForTimeout( 250 );
	}
	return false;
}

async function publish() {
	await p.click( '#save' );
	await p.waitForFunction( () => 'saved' === wp.customize.state( 'saved' ).get() || true === wp.customize.state( 'saved' ).get() );
	await p.waitForTimeout( 800 );
}

before( async () => {
	browser = await chromium.launch();
	ctx = await browser.newContext( { viewport: { width: 1440, height: 1000 }, acceptDownloads: true } );
	p = await ctx.newPage();
	p.errors = [];
	p.on( 'pageerror', ( e ) => p.errors.push( e.message ) );
	await p.goto( BASE + '/wp-login.php' );
	await p.fill( '#user_login', process.env.ANP_ADMIN_USER || 'admin' );
	await p.fill( '#user_pass', process.env.ANP_ADMIN_PASS || 'admin' );
	await Promise.all( [ p.waitForNavigation(), p.click( '#wp-submit' ) ] );
	await resetAll();
} );

after( async () => {
	if ( ! process.env.ANP_KEEP ) {
		await resetAll();
	}
	await browser.close();
} );

test( 'Customizer shows the 17 Advercio panels without JS errors', async () => {
	await openCustomizer( 'colors' );
	const panels = await p.evaluate( () => {
		const out = [];
		wp.customize.panel.each( ( pn ) => {
			if ( 0 === pn.id.indexOf( 'anp_' ) ) {
				out.push( pn.id );
			}
		} );
		return out;
	} );
	assert.equal( panels.length, 17, panels.join( ',' ) );
	const controls = await p.evaluate( () => {
		let n = 0;
		wp.customize.control.each( ( c ) => {
			if ( 0 === c.id.indexOf( 'anp_' ) ) {
				n++;
			}
		} );
		return n;
	} );
	assert.ok( controls > 250, 'controls: ' + controls );
	assert.deepEqual( p.errors, [] );
} );

test( 'colour change previews live and only reaches visitors after Publish', async () => {
	await openCustomizer( 'colors' );
	await setSetting( 'advercio_np_appearance[color_nav_bg]', '#0A3D62' );
	assert.ok( await waitPreview( () => 'rgb(10, 61, 98)' === getComputedStyle( document.querySelector( '.anp-primary-nav' ) ).backgroundColor ), 'preview nav colour' );
	// Not yet published: a visitor still sees the original navy.
	const visitor = await browser.newPage();
	await visitor.goto( BASE + '/' );
	assert.equal( await visitor.evaluate( () => getComputedStyle( document.querySelector( '.anp-primary-nav' ) ).backgroundColor ), 'rgb(20, 43, 69)' );
	await publish();
	await visitor.goto( BASE + '/?after-publish=1' );
	assert.equal( await visitor.evaluate( () => getComputedStyle( document.querySelector( '.anp-primary-nav' ) ).backgroundColor ), 'rgb(10, 61, 98)' );
	await visitor.close();
} );

test( 'responsive size: phone value previews on the phone device only', async () => {
	await openCustomizer( 'typography' );
	await setSetting( 'advercio_np_appearance[section_title_size_mobile]', '25' );
	await p.evaluate( () => wp.customize.previewedDevice.set( 'mobile' ) );
	assert.ok( await waitPreview( () => '25px' === getComputedStyle( document.querySelector( '.anp-section-head__title' ) ).fontSize ), 'phone preview size' );
	// The size control highlights the previewed device.
	await p.evaluate( () => wp.customize.section( 'anp_typo_sections' ).expand() );
	await p.waitForTimeout( 400 );
	assert.equal( await p.locator( '#customize-control-anp_ctl_section_title_size .anp-size__row.is-current' ).getAttribute( 'data-device' ), 'mobile' );
	await p.evaluate( () => wp.customize.previewedDevice.set( 'desktop' ) );
	assert.ok( await waitPreview( () => '21px' === getComputedStyle( document.querySelector( '.anp-section-head__title' ) ).fontSize ), 'desktop unchanged (21px)' );
	await publish();
	const phone = await browser.newPage( { viewport: { width: 390, height: 844 } } );
	await phone.goto( BASE + '/' );
	assert.equal( await phone.evaluate( () => getComputedStyle( document.querySelector( '.anp-section-head__title' ) ).fontSize ), '25px' );
	await phone.setViewportSize( { width: 1440, height: 900 } );
	assert.equal( await phone.evaluate( () => getComputedStyle( document.querySelector( '.anp-section-head__title' ) ).fontSize ), '21px' );
	await phone.close();
} );

test( 'low contrast shows a warning but keeps the chosen colour', async () => {
	await openCustomizer( 'colors' );
	await p.evaluate( () => wp.customize.section( 'anp_colors_header' ).expand() );
	await setSetting( 'advercio_np_appearance[color_nav_text]', '#0B3A60' );
	await p.waitForTimeout( 300 );
	const note = await p.evaluate( () => {
		const c = wp.customize.control( 'anp_ctl_color_nav_text' );
		const n = c.notifications( 'anp_contrast_0' );
		return n ? n.type + ':' + n.message : '';
	} );
	assert.match( note, /^warning:.*contrast/ );
	assert.equal( ( await p.evaluate( () => wp.customize( 'advercio_np_appearance[color_nav_text]' ).get() ) ).toUpperCase(), '#0B3A60' );
	await setSetting( 'advercio_np_appearance[color_nav_text]', '' );
} );

test( 'component preset asks before replacing custom values, then applies', async () => {
	await openCustomizer( 'presets' );
	await setSetting( 'advercio_np_appearance[card_padding]', '20' );
	await p.evaluate( () => wp.customize.section( 'anp_presets_apply' ).expand() );
	await p.waitForTimeout( 400 );
	await p.selectOption( '[data-anp-preset-group="cards"]', 'minimal' );
	let asked = '';
	p.once( 'dialog', ( d ) => {
		asked = d.message();
		d.dismiss();
	} );
	await p.click( '[data-anp-preset-apply="cards"]' );
	await p.waitForTimeout( 300 );
	assert.match( asked, /Minimal/ );
	assert.equal( await p.evaluate( () => wp.customize( 'advercio_np_appearance[card_preset]' ).get() ), '', 'dismissed = nothing changed' );
	p.once( 'dialog', ( d ) => d.accept() );
	await p.click( '[data-anp-preset-apply="cards"]' );
	await p.waitForTimeout( 300 );
	const v = await p.evaluate( () => [ wp.customize( 'advercio_np_appearance[card_preset]' ).get(), wp.customize( 'advercio_np_appearance[card_border]' ).get(), wp.customize( 'advercio_np_appearance[card_padding]' ).get(), wp.customize( 'advercio_np_appearance[color_nav_bg]' ).get() ] );
	assert.deepEqual( v, [ 'minimal', 'none', '', '#0A3D62' ], 'preset applied; unrelated colour untouched' );
	assert.ok( await waitPreview( () => 'none' === getComputedStyle( document.querySelector( '.anp-card .anp-badge' ) || document.body ).display || ! document.querySelector( '.anp-card .anp-badge' ) ), 'minimal hides card badges' );
} );

test( 'section reset returns a section to the original design', async () => {
	await openCustomizer( 'colors' );
	await p.evaluate( () => wp.customize.section( 'anp_colors_header' ).expand() );
	await p.waitForTimeout( 400 );
	p.once( 'dialog', ( d ) => d.accept() );
	await p.click( '#customize-control-anp_reset_colors_header button' );
	assert.equal( await p.evaluate( () => wp.customize( 'advercio_np_appearance[color_nav_bg]' ).get() ), '' );
	assert.ok( await waitPreview( () => 'rgb(20, 43, 69)' === getComputedStyle( document.querySelector( '.anp-primary-nav' ) ).backgroundColor ), 'preview back to navy' );
} );

test( 'existing News Portal setting edited in the Customizer keeps the rest of the settings', async () => {
	await openCustomizer( 'ticker' );
	const before = await p.evaluate( () => wp.customize( 'advercio_np_bound_footer__newsletter_enabled' ).get() );
	await setSetting( 'advercio_np_bound_ticker__label', 'ANP-E2E-LABEL' );
	await p.waitForTimeout( 2500 );
	assert.ok( await waitPreview( () => document.querySelector( '.anp-ticker__label' ) && document.querySelector( '.anp-ticker__label' ).textContent.includes( 'ANP-E2E-LABEL' ) ), 'preview label' );
	await publish();
	const visitor = await browser.newPage();
	await visitor.goto( BASE + '/' );
	assert.match( await visitor.locator( '.anp-ticker__label' ).innerText(), /ANP-E2E-LABEL/ );
	await visitor.close();
	await openCustomizer( 'ticker' );
	assert.equal( await p.evaluate( () => wp.customize( 'advercio_np_bound_footer__newsletter_enabled' ).get() ), before, 'unrelated checkbox unchanged' );
	await setSetting( 'advercio_np_bound_ticker__label', 'ताजा ख़बर' );
	await publish();
} );

test( 'dashboard lists 17 panels with status, warnings and reset', async () => {
	await p.goto( BASE + '/wp-admin/admin.php?page=advercio-np-theme' );
	assert.equal( await p.locator( '.anp-ap__card' ).count(), 17 );
	assert.match( await p.locator( '.anp-ap__card[data-panel="typography"] .anp-ap__status' ).innerText(), /1 customised/ );
	const href = await p.locator( '.anp-ap__card[data-panel="header"] a.button-primary' ).getAttribute( 'href' );
	assert.match( decodeURIComponent( href ), /autofocus\[panel\]=anp_header/ );
	p.once( 'dialog', ( d ) => d.accept() );
	await Promise.all( [ p.waitForNavigation(), p.click( '.anp-ap__card[data-panel="typography"] .anp-ap__reset' ) ] );
	assert.match( await p.locator( '.notice-success' ).first().innerText(), /reset/i );
	assert.match( await p.locator( '.anp-ap__card[data-panel="typography"] .anp-ap__status' ).innerText(), /Original design/ );
} );

test( 'export, import with confirmation (cancel and confirm) and restore a backup', async () => {
	const tmp = fs.mkdtempSync( path.join( os.tmpdir(), 'anp-ap-' ) );
	await p.goto( BASE + '/wp-admin/admin.php?page=advercio-np-presets' );
	const [ dl ] = await Promise.all( [ p.waitForEvent( 'download' ), p.click( 'text=Download JSON' ) ] );
	const exported = JSON.parse( fs.readFileSync( await dl.path(), 'utf8' ) );
	assert.equal( exported.generator, 'advercio-news-portal-theme' );
	assert.equal( exported.type, 'appearance' );

	const file = path.join( tmp, 'import.json' );
	fs.writeFileSync( file, JSON.stringify( { generator: 'advercio-news-portal-theme', appearance: { color_footer_bg: '#202020', evil_key: 'x', bg_image: 'https://evil.example/a.jpg' }, custom_css: '' } ) );

	// Cancel: nothing changes.
	await p.setInputFiles( '#anp-import-file', file );
	await Promise.all( [ p.waitForNavigation(), p.click( 'text=Upload and review' ) ] );
	assert.match( await p.locator( '.anp-ap__confirm' ).innerText(), /2 unknown or invalid values were rejected/ );
	await Promise.all( [ p.waitForNavigation(), p.click( '.anp-ap__confirm button[name="cancel"]' ) ] );
	assert.match( await p.locator( '.notice' ).first().innerText(), /cancelled/ );

	// Confirm (merge).
	await p.setInputFiles( '#anp-import-file', file );
	await Promise.all( [ p.waitForNavigation(), p.click( 'text=Upload and review' ) ] );
	await p.check( 'input[name="mode"][value="merge"]' );
	await Promise.all( [ p.waitForNavigation(), p.click( '.anp-ap__confirm button[name="confirm"]' ) ] );
	assert.match( await p.locator( '.notice' ).first().innerText(), /imported/ );
	const visitor = await browser.newPage();
	await visitor.goto( BASE + '/' );
	assert.equal( await visitor.evaluate( () => getComputedStyle( document.querySelector( '.anp-footer' ) ).backgroundColor ), 'rgb(32, 32, 32)' );

	// An automatic backup was taken before the import: restore it.
	const rows = p.locator( '.anp-ap__table' ).first().locator( 'tbody tr' );
	assert.ok( await rows.count() >= 1 );
	assert.match( await rows.first().innerText(), /before import/ );
	p.once( 'dialog', ( d ) => d.accept() );
	await Promise.all( [ p.waitForNavigation(), rows.first().locator( 'button', { hasText: 'Restore' } ).click() ] );
	assert.match( await p.locator( '.notice' ).first().innerText(), /restored/i );
	await visitor.goto( BASE + '/?restored=1' );
	assert.equal( await visitor.evaluate( () => getComputedStyle( document.querySelector( '.anp-footer' ) ).backgroundColor ), 'rgb(20, 43, 69)' );
	await visitor.close();

	// Rejected: not an Advercio file.
	fs.writeFileSync( file, JSON.stringify( { foo: 1 } ) );
	await p.setInputFiles( '#anp-import-file', file );
	await Promise.all( [ p.waitForNavigation(), p.click( 'text=Upload and review' ) ] );
	assert.match( await p.locator( '.notice-error' ).first().innerText(), /not an Advercio appearance export/ );
	assert.deepEqual( p.errors, [] );
} );

test( 'Presets & Backup actions refuse requests without a valid nonce', async () => {
	const res = await p.request.post( BASE + '/wp-admin/admin-post.php', { form: { action: 'advercio_np_ap_backup', do: 'export', _wpnonce: 'bad' } } );
	assert.notEqual( res.status(), 200 );
} );

test( 'stress: every size at its maximum and every option changed — no horizontal overflow', async () => {
	await openCustomizer( 'layout' );
	const changed = await p.evaluate( () => {
		let n = 0;
		wp.customize.control.each( ( c ) => {
			if ( 0 !== c.id.indexOf( 'anp_ctl_' ) ) {
				return;
			}
			if ( 'advercio_np_size' === c.params.type ) {
				const input = c.container.find( 'input[type=number]' ).first();
				const max = input.attr( 'max' );
				Object.keys( c.settings ).forEach( ( k ) => {
					c.settings[ k ].set( String( max ) );
					n++;
				} );
			} else if ( 'select' === c.params.type ) {
				const keys = Object.keys( c.params.choices || {} ).filter( ( k ) => '' !== k && 'none' !== k && 'off' !== k && 'hide' !== k && 'text' !== k );
				if ( keys.length ) {
					c.setting.set( keys[ keys.length - 1 ] );
					n++;
				}
			}
		} );
		return n;
	} );
	assert.ok( changed > 150, 'changed ' + changed );
	await publish();
	const pages = [ '/', await p.evaluate( () => wp.customize.settings.url.home ) + '?p=' + '0' ];
	const article = await ( await p.request.get( BASE + '/wp-json/wp/v2/posts?per_page=1' ) ).json();
	pages[ 1 ] = article[ 0 ].link;
	for ( const vp of [ { width: 390, height: 844 }, { width: 820, height: 1180 }, { width: 1440, height: 900 } ] ) {
		const v = await browser.newPage( { viewport: vp } );
		for ( const url of pages ) {
			await v.goto( url.startsWith( 'http' ) ? url : BASE + url, { waitUntil: 'load' } );
			const over = await v.evaluate( () => document.documentElement.scrollWidth - window.innerWidth );
			assert.ok( over <= 1, `${ url } at ${ vp.width }px overflows by ${ over }px` );
		}
		if ( process.env.ANP_SHOTS ) {
			await v.goto( BASE + '/' );
			await v.screenshot( { path: path.join( process.env.ANP_SHOTS, 'stress-' + vp.width + '.png' ), fullPage: false } );
		}
		await v.close();
	}
	assert.deepEqual( p.errors, [] );
} );
