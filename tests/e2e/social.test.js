/**
 * v1.1.0 social media feeds: homepage cards (desktop + mobile) and the
 * "Advercio Social Media Feeds" admin screen.
 *
 * Requires the fixture data from tests/seed/seed-social.php:
 *   wp eval-file tests/seed/seed-social.php
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/social.test.js
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const TOKEN = 'EAATESTSEEDTOKEN0000000000000000';
let browser;

before( async () => {
	browser = await chromium.launch();
} );
after( async () => {
	await browser.close();
} );

async function home( viewport ) {
	const ctx = await browser.newContext( { viewport } );
	const p = await ctx.newPage();
	p.errors = [];
	p.on( 'pageerror', ( e ) => p.errors.push( e.message ) );
	await p.goto( BASE + '/', { waitUntil: 'load' } );
	return p;
}

for ( const [ name, viewport ] of [ [ 'desktop', { width: 1199, height: 900 } ], [ 'mobile', { width: 390, height: 844 } ] ] ) {
	test( `${ name }: YouTube video in the existing Video section plays inline`, async () => {
		const p = await home( viewport );
		assert.equal( await p.locator( '.anp-video' ).count(), 1, 'one Video section' );
		const card = p.locator( '.anp-video [data-anp-source="youtube"]' );
		assert.equal( await card.count(), 1 );
		assert.match( await card.locator( '.anp-card__title' ).innerText(), /new upload after sync/ );
		// The media box keeps the v1.0.0 card size: the image fills it.
		const media = await card.locator( '.anp-card__media' ).boundingBox();
		const img = await card.locator( 'img' ).boundingBox();
		assert.ok( media.height > 100 && Math.abs( media.width - img.width ) < 1 && Math.abs( media.height - img.height ) < 1, 'image fills the media box' );
		await card.locator( '[data-anp-play]' ).click();
		const src = await card.locator( 'iframe' ).getAttribute( 'src' );
		assert.ok( src.startsWith( 'https://www.youtube-nocookie.com/embed/TESTvid0003' ), src );
		assert.deepEqual( p.errors, [] );
		await p.context().close();
	} );

	test( `${ name }: Facebook post first in the Vishesh section, links to the original`, async () => {
		const p = await home( viewport );
		assert.equal( await p.locator( '.anp-special' ).count(), 1, 'one Vishesh section' );
		const cards = p.locator( '.anp-special .anp-card' );
		const first = cards.first();
		assert.equal( await first.getAttribute( 'data-anp-source' ), 'facebook' );
		assert.equal( await first.locator( '.anp-card__title a' ).getAttribute( 'href' ), 'https://www.facebook.com/102938475610293/posts/900000000000004' );
		// Same row-card geometry as the WordPress post below it.
		const a = await first.boundingBox();
		const b = await cards.nth( 1 ).boundingBox();
		assert.ok( Math.abs( a.width - b.width ) < 1 && Math.abs( a.x - b.x ) < 1, 'same column' );
		// Same thumbnail width; the Facebook box is 16:9 so the complete image fits (see media.test.js).
		const ma = await first.locator( '.anp-card__media' ).boundingBox();
		const mb = await cards.nth( 1 ).locator( '.anp-card__media' ).boundingBox();
		assert.ok( Math.abs( ma.width - mb.width ) < 1, 'same thumbnail width' );
		assert.ok( Math.abs( ma.width / ma.height - 16 / 9 ) < 0.05, 'Facebook thumbnail is 16:9' );
		const overflow = await p.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
		assert.ok( overflow <= 0, 'no horizontal overflow' );
		const html = await p.content();
		assert.ok( ! html.includes( TOKEN ) && ! html.includes( 'access_token' ), 'no token in the page' );
		await p.context().close();
	} );
}

test( 'admin: Advercio Social Media Feeds screen', async () => {
	const ctx = await browser.newContext( { viewport: { width: 1440, height: 1000 } } );
	const p = await ctx.newPage();
	const errors = [];
	p.on( 'pageerror', ( e ) => errors.push( e.message ) );
	await p.goto( BASE + '/wp-login.php' );
	await p.fill( '#user_login', process.env.ANP_ADMIN_USER || 'admin' );
	await p.fill( '#user_pass', process.env.ANP_ADMIN_PASS || 'admin' );
	await Promise.all( [ p.waitForNavigation(), p.click( '#wp-submit' ) ] );

	// Menu entry and YouTube tab.
	await p.goto( BASE + '/wp-admin/themes.php?page=advercio-np-social' );
	assert.match( await p.locator( 'h1' ).innerText(), /Advercio Social Media Feeds/ );
	assert.equal( await p.locator( '#menu-appearance a[href="themes.php?page=advercio-np-social"]' ).count(), 1, 'menu entry under Appearance' );
	assert.equal( await p.locator( '#toplevel_page_advercio-np-theme a[href="themes.php?page=advercio-np-social"]' ).count(), 1, 'also linked from Advercio Theme (v1.2.0)' );
	assert.equal( await p.locator( '.nav-tab' ).count(), 3 );
	assert.match( await p.locator( '.anp-social-badge' ).first().innerText(), /Connected/ );
	assert.match( await p.locator( '.anp-social-item' ).innerText(), /new upload after sync/ );
	for ( const label of [ 'Last successful sync', 'Next automatic sync', 'Last error', 'Channel' ] ) {
		assert.equal( await p.locator( '.anp-social-table th', { hasText: label } ).count() >= 1, true, label );
	}
	assert.equal( await p.locator( 'input[type=submit][value="Refresh now"]' ).count(), 1 );
	assert.equal( await p.locator( 'input[type=submit][value="Test connection"]' ).count(), 1 );

	// Invalid channel URL is reported; restoring the valid one works.
	const url = p.locator( '#anp-yt-url' );
	const original = await url.inputValue();
	await url.fill( 'https://example.com/not-youtube' );
	await Promise.all( [ p.waitForNavigation(), p.click( '.anp-social-form #submit' ) ] );
	assert.match( await p.locator( '.notice-error, .error' ).first().innerText(), /not recognised/ );
	await p.locator( '#anp-yt-url' ).fill( original );
	await Promise.all( [ p.waitForNavigation(), p.click( '.anp-social-form #submit' ) ] );
	assert.equal( await p.locator( '#anp-yt-url' ).inputValue(), original );

	// Test connection posts with a nonce and shows the result (this staging
	// server cannot reach YouTube, so an error notice is the expected result).
	await Promise.all( [ p.waitForNavigation(), p.click( 'input[type=submit][value="Test connection"]' ) ] );
	assert.equal( await p.locator( '.notice-success, .notice-error' ).count() >= 1, true );

	// Facebook tab: write-only token field, setup guide.
	await p.goto( BASE + '/wp-admin/themes.php?page=advercio-np-social&tab=facebook' );
	const token = p.locator( '#anp-fb-token' );
	assert.equal( await token.getAttribute( 'type' ), 'password' );
	assert.equal( await token.inputValue(), '' );
	assert.match( await token.getAttribute( 'placeholder' ), /Saved/ );
	assert.ok( ! ( await p.content() ).includes( TOKEN ), 'token never printed' );
	assert.equal( await p.locator( '.anp-social-guide li' ).count(), 7 );
	assert.match( await p.locator( '.anp-social-item' ).innerText(), /newest image post/ );

	// Log tab.
	await p.goto( BASE + '/wp-admin/themes.php?page=advercio-np-social&tab=log' );
	assert.ok( await p.locator( '.anp-social-log tbody tr' ).count() >= 1 );
	assert.ok( ! ( await p.content() ).includes( TOKEN ) );

	// Action endpoint without a nonce is refused.
	const res = await p.request.post( BASE + '/wp-admin/admin-post.php', { form: { action: 'advercio_np_social_action', source: 'youtube', do: 'refresh' } } );
	assert.equal( res.status(), 403 );

	assert.deepEqual( errors, [] );
	await ctx.close();
} );
