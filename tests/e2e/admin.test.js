/**
 * Admin settings page end-to-end test. Requires admin/admin credentials on the
 * staging site (ANP_ADMIN_USER / ANP_ADMIN_PASS to override).
 *
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/admin.test.js
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
let browser, ctx, p;

before( async () => {
	browser = await chromium.launch();
	ctx = await browser.newContext( { viewport: { width: 1440, height: 1000 } } );
	p = await ctx.newPage();
	p.errors = [];
	p.on( 'pageerror', ( e ) => p.errors.push( e.message ) );
	await p.goto( BASE + '/wp-login.php' );
	await p.fill( '#user_login', process.env.ANP_ADMIN_USER || 'admin' );
	await p.fill( '#user_pass', process.env.ANP_ADMIN_PASS || 'admin' );
	await Promise.all( [ p.waitForNavigation(), p.click( '#wp-submit' ) ] );
} );
after( async () => {
	await browser.close();
} );

async function openSettings( tab ) {
	await p.goto( BASE + '/wp-admin/themes.php?page=advercio-np-settings#anp-tab-' + tab );
	await p.waitForSelector( '.anp-panel[data-panel="' + tab + '"]:not([hidden])' );
}

async function save() {
	await Promise.all( [ p.waitForNavigation(), p.click( '.anp-form #submit' ) ] );
	assert.ok( await p.isVisible( '#setting-error-settings_updated, .notice-success, .updated' ), 'saved notice' );
}

test( 'settings page renders all tabs without JS errors', async () => {
	await openSettings( 'general' );
	const tabs = await p.$$eval( '.anp-tabs .nav-tab', ( a ) => a.length );
	assert.equal( tabs, 12 );
	assert.deepEqual( p.errors, [] );
} );

test( 'ticker label change is saved and shown on homepage', async () => {
	await openSettings( 'ticker' );
	await p.fill( 'input[name="advercio_np_settings[ticker][label]"]', 'ताज़ा अपडेट टेस्ट' );
	await save();
	const html = await ( await p.request.get( BASE + '/?r=' + Date.now() ) ).text();
	assert.ok( html.includes( 'ताज़ा अपडेट टेस्ट' ) );
	await openSettings( 'ticker' );
	await p.fill( 'input[name="advercio_np_settings[ticker][label]"]', 'ब्रेकिंग न्यूज़' );
	await save();
} );

test( 'homepage layout: add a section row, pick a category, save, appears on homepage', async () => {
	await openSettings( 'sections' );
	const before = await p.$$eval( '.anp-panel[data-panel="sections"] .anp-repeater__rows > .anp-row', ( r ) => r.length );
	await p.click( '.anp-panel[data-panel="sections"] .anp-repeater__add' );
	const row = p.locator( '.anp-panel[data-panel="sections"] .anp-repeater__rows > .anp-row' ).last();
	await row.locator( '[data-field="type"] select' ).selectOption( 'category' );
	await row.locator( '[data-field="category"] select' ).selectOption( { label: 'मीडिया' } );
	await row.locator( '[data-field="title"] input' ).fill( 'E2E मीडिया ब्लॉक' );
	await row.locator( '[data-field="width"] select' ).selectOption( 'full' );
	// Type-specific fields: video-only fields hidden for category rows.
	assert.ok( await row.locator( '[data-field="layout"]' ).isVisible() );
	await save();
	await openSettings( 'sections' );
	const after = await p.$$eval( '.anp-panel[data-panel="sections"] .anp-repeater__rows > .anp-row', ( r ) => r.length );
	assert.equal( after, before + 1 );
	const html = await ( await p.request.get( BASE + '/?r=' + Date.now() ) ).text();
	assert.ok( html.includes( 'E2E मीडिया ब्लॉक' ) );

	// Remove it again.
	p.once( 'dialog', ( d ) => d.accept() );
	await p.locator( '.anp-panel[data-panel="sections"] .anp-repeater__rows > .anp-row' ).last().locator( '.anp-row__remove' ).click();
	await save();
	const html2 = await ( await p.request.get( BASE + '/?r=' + Date.now() ) ).text();
	assert.ok( ! html2.includes( 'E2E मीडिया ब्लॉक' ) );
} );

test( 'post picker searches via REST and saves manual featured order', async () => {
	await openSettings( 'featured' );
	const picker = p.locator( '.anp-panel[data-panel="featured"] .anp-field--posts' ).first();
	await picker.locator( '.anp-posts__search' ).fill( 'काशी' );
	await picker.locator( '.anp-posts__results li[data-id]' ).first().waitFor();
	const title = ( await picker.locator( '.anp-posts__results li[data-id]' ).first().textContent() ).replace( /\s*\(#\d+\)$/, '' );
	await picker.locator( '.anp-posts__results li[data-id]' ).first().click();
	await p.selectOption( 'select[name="advercio_np_settings[featured][source]"]', 'manual' );
	await save();
	const html = await ( await p.request.get( BASE + '/?r=' + Date.now() ) ).text();
	const track = html.slice( html.indexOf( 'anp-slider__track' ) );
	const firstSlide = track.slice( 0, track.indexOf( '</article>' ) );
	assert.ok( firstSlide.includes( title ), title );
	// Restore.
	await openSettings( 'featured' );
	await p.selectOption( 'select[name="advercio_np_settings[featured][source]"]', 'flagged' );
	await p.locator( '.anp-panel[data-panel="featured"] .anp-posts__remove' ).first().click();
	await save();
} );

test( 'options.php rejects a save without a valid nonce', async () => {
	const res = await p.request.post( BASE + '/wp-admin/options.php', {
		form: { option_page: 'advercio_np_settings_group', action: 'update', _wpnonce: 'bad', 'advercio_np_settings[ticker][label]': 'HACKED' },
	} );
	const html = await ( await p.request.get( BASE + '/?r=' + Date.now() ) ).text();
	assert.ok( ! html.includes( 'HACKED' ) );
	assert.notEqual( res.status(), 302 );
} );

test( 'editor meta box present on post edit screen', async () => {
	await p.goto( BASE + '/wp-admin/post-new.php' );
	await p.waitForSelector( '#advercio-np-editorial', { timeout: 20000 } );
	assert.ok( await p.locator( '#advercio-np-editorial input[name="advercio_np_meta[_advercio_np_featured]"]' ).count() );
} );
