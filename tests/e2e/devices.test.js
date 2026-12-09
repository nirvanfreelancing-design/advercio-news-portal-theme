/**
 * Device-emulation tests: phone and tablet profiles from Playwright's device
 * list (viewport, device pixel ratio, touch, mobile user agent), run in
 * Chromium. This approximates, but does not replace, testing on real
 * devices and in Safari/Firefox.
 *
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/devices.test.js
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { chromium, devices } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const PROFILES = [ 'iPhone SE', 'iPhone 13', 'iPhone 15 Pro Max', 'Pixel 7', 'Galaxy S9+', 'iPad Mini', 'iPad Mini landscape' ];
let browser;

before( async () => {
	browser = await chromium.launch();
} );
after( async () => {
	await browser.close();
} );

for ( const name of PROFILES ) {
	test( `device profile: ${ name }`, async () => {
		const d = { ...devices[ name ] };
		delete d.defaultBrowserType;
		const ctx = await browser.newContext( d );
		const p = await ctx.newPage();
		const errors = [];
		p.on( 'pageerror', ( e ) => errors.push( e.message ) );

		for ( const path of [ '/', '/category/rashtra/' ] ) {
			await p.goto( BASE + path, { waitUntil: 'load' } );
			const overflow = await p.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
			assert.ok( overflow <= 0, `${ path }: no horizontal overflow (got ${ overflow }px)` );
		}

		await p.goto( BASE + '/', { waitUntil: 'load' } );
		const vw = d.viewport.width;
		const bottomNav = p.locator( '.anp-bottom-nav' );
		if ( vw < 768 ) {
			assert.ok( await bottomNav.isVisible(), 'bottom navigation visible on phones' );
			// Touch: open and close the drawer with taps.
			await p.locator( '[data-anp-drawer-open]' ).first().tap();
			await p.waitForSelector( '#anp-drawer:not([hidden])' );
			await p.locator( '#anp-drawer button[data-anp-drawer-close]' ).tap();
			await p.waitForSelector( '#anp-drawer', { state: 'hidden' } );
		}
		// Every visible link and button in the header has a non-zero tap area.
		const tiny = await p.$$eval( 'header a, header button', ( els ) => els.filter( ( e ) => {
			const r = e.getBoundingClientRect();
			return r.width > 0 && r.height > 0 && ( r.width < 24 || r.height < 24 ) && getComputedStyle( e ).visibility !== 'hidden';
		} ).map( ( e ) => e.className || e.textContent.trim() ) );
		assert.deepEqual( tiny, [], 'header targets are at least 24px' );
		assert.deepEqual( errors, [], 'no JavaScript errors' );
		await ctx.close();
	} );
}
