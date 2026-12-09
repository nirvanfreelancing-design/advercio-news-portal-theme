/**
 * Browser behaviour tests (Playwright library + node:test).
 *
 * Run against a seeded staging site:
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
let browser;

before( async () => {
	browser = await chromium.launch();
} );
after( async () => {
	await browser.close();
} );

async function page( viewport, opts = {} ) {
	const ctx = await browser.newContext( { viewport, reducedMotion: opts.reducedMotion || 'no-preference' } );
	const p = await ctx.newPage();
	p.errors = [];
	p.on( 'pageerror', ( e ) => p.errors.push( e.message ) );
	p.on( 'console', ( m ) => {
		if ( 'error' === m.type() && ! /youtube|ytimg|net::ERR/i.test( m.text() ) ) {
			p.errors.push( m.text() );
		}
	} );
	await p.goto( BASE + ( opts.path || '/' ), { waitUntil: 'domcontentloaded' } );
	return p;
}

const VIEWPORTS = {
	'large-desktop': { width: 1920, height: 1080 },
	desktop: { width: 1440, height: 900 },
	laptop: { width: 1280, height: 800 },
	tablet: { width: 820, height: 1180 },
	'large-mobile': { width: 430, height: 932 },
	mobile: { width: 390, height: 844 },
	'narrow-mobile': { width: 320, height: 640 },
};

for ( const [ name, vp ] of Object.entries( VIEWPORTS ) ) {
	for ( const path of [ '/', '/category/rashtra/', '/?s=test' ] ) {
		test( `no horizontal overflow: ${ name } ${ path }`, async () => {
			const p = await page( vp, { path } );
			const overflow = await p.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
			assert.equal( overflow, 0 );
			assert.deepEqual( p.errors, [] );
			await p.context().close();
		} );
	}
}

test( 'desktop vs mobile chrome visibility', async () => {
	const d = await page( VIEWPORTS.desktop );
	assert.ok( await d.isVisible( '.anp-primary-nav' ) );
	assert.ok( await d.isVisible( '.anp-topbar' ) );
	assert.ok( ! ( await d.isVisible( '.anp-catbar' ) ) );
	assert.ok( ! ( await d.isVisible( '.anp-bottom-nav' ) ) );
	await d.context().close();

	const m = await page( VIEWPORTS.mobile );
	assert.ok( ! ( await m.isVisible( '.anp-primary-nav' ) ) );
	assert.ok( ! ( await m.isVisible( '.anp-topbar' ) ) );
	assert.ok( await m.isVisible( '.anp-catbar' ) );
	assert.ok( await m.isVisible( '.anp-bottom-nav' ) );
	assert.ok( await m.isVisible( '.anp-masthead__menu' ) );
	await m.context().close();
} );

test( 'mobile category bar scrolls inside itself', async () => {
	const p = await page( VIEWPORTS.mobile );
	const r = await p.evaluate( () => {
		const el = document.querySelector( '.anp-catbar__menu' );
		return { sw: el.scrollWidth, cw: el.clientWidth };
	} );
	assert.ok( r.sw > r.cw, 'menu wider than viewport → horizontally scrollable' );
	await p.context().close();
} );

test( 'mobile bottom nav: 5 items, ≥44px tap targets, never covers final content', async () => {
	const p = await page( VIEWPORTS.mobile );
	const links = await p.$$eval( '.anp-bottom-nav__link', ( els ) => els.map( ( e ) => e.getBoundingClientRect() ).map( ( r ) => ( { w: r.width, h: r.height } ) ) );
	assert.equal( links.length, 5 );
	links.forEach( ( l ) => assert.ok( l.w >= 44 && l.h >= 44, JSON.stringify( l ) ) );
	await p.evaluate( () => window.scrollTo( 0, document.documentElement.scrollHeight ) );
	await p.waitForTimeout( 200 );
	const r = await p.evaluate( () => {
		const nav = document.querySelector( '.anp-bottom-nav' ).getBoundingClientRect();
		const last = document.querySelector( '.anp-footer__bottom' ).getBoundingClientRect();
		return { navTop: nav.top, lastBottom: last.bottom };
	} );
	assert.ok( r.lastBottom <= r.navTop + 1, JSON.stringify( r ) );
	await p.context().close();
} );

test( 'featured slider: dot navigation and arrows', async () => {
	const p = await page( VIEWPORTS.desktop );
	await p.click( '[data-anp-slider-dot="2"]' );
	await p.waitForTimeout( 900 );
	assert.equal( await p.getAttribute( '[data-anp-slider-dot="2"]', 'aria-current' ), 'true' );
	const active = await p.evaluate( () => [ ...document.querySelectorAll( '.anp-slide' ) ].findIndex( ( s ) => s.classList.contains( 'is-active' ) ) );
	assert.equal( active, 2 );
	await p.hover( '.anp-slider' );
	await p.click( '[data-anp-slider-next]' );
	await p.waitForTimeout( 900 );
	assert.equal( await p.getAttribute( '[data-anp-slider-dot="3"]', 'aria-current' ), 'true' );
	assert.deepEqual( p.errors, [] );
	await p.context().close();
} );

test( 'ticker: rotates, pause stops rotation, next advances', async () => {
	const p = await page( VIEWPORTS.desktop );
	const activeText = () => p.$eval( '.anp-ticker__item.is-active a', ( a ) => a.textContent );
	const first = await activeText();
	await p.waitForTimeout( 5600 ); // duration 5s in fixture settings.
	const second = await activeText();
	assert.notEqual( first, second, 'auto-rotates' );
	await p.click( '[data-anp-ticker-pause]' );
	assert.equal( await p.getAttribute( '[data-anp-ticker-pause]', 'aria-pressed' ), 'true' );
	await p.mouse.move( 0, 600 ); // leave hover
	const paused = await activeText();
	await p.waitForTimeout( 5600 );
	assert.equal( await activeText(), paused, 'paused' );
	await p.click( '[data-anp-ticker-next]' );
	await p.waitForTimeout( 100 );
	assert.notEqual( await activeText(), paused, 'next works while paused' );
	const visibleLinks = await p.$$eval( '.anp-ticker__item a:not([tabindex="-1"])', ( a ) => a.length );
	assert.equal( visibleLinks, 1, 'only the visible headline is focusable' );
	await p.context().close();
} );

test( 'reduced motion: slider does not autoplay', async () => {
	const p = await page( VIEWPORTS.desktop, { reducedMotion: 'reduce' } );
	await p.waitForTimeout( 7000 );
	assert.equal( await p.getAttribute( '[data-anp-slider-dot="0"]', 'aria-current' ), 'true' );
	await p.context().close();
} );

test( 'video play button injects a real player', async () => {
	const p = await page( VIEWPORTS.desktop );
	await p.locator( '.anp-video [data-anp-play]' ).first().scrollIntoViewIfNeeded();
	await p.locator( '.anp-video [data-anp-play]' ).first().click();
	const src = await p.locator( '.anp-video .anp-player.is-playing iframe' ).first().getAttribute( 'src' );
	assert.match( src, /^https:\/\/www\.youtube-nocookie\.com\/embed\/[\w-]{11}\?autoplay=1/ );
	await p.context().close();
} );

test( 'drawer: opens, traps focus, closes on Escape and restores focus', async () => {
	const p = await page( VIEWPORTS.mobile );
	await p.click( '[data-anp-drawer-open]' );
	assert.ok( await p.isVisible( '#anp-drawer' ) );
	assert.equal( await p.getAttribute( '[data-anp-drawer-open]', 'aria-expanded' ), 'true' );
	for ( let i = 0; i < 40; i++ ) {
		await p.keyboard.press( 'Tab' );
	}
	assert.ok( await p.evaluate( () => document.getElementById( 'anp-drawer' ).contains( document.activeElement ) ), 'focus stays in drawer' );
	await p.keyboard.press( 'Escape' );
	assert.ok( ! ( await p.isVisible( '#anp-drawer' ) ) );
	assert.ok( await p.evaluate( () => document.activeElement.matches( '[data-anp-drawer-open]' ) ) );
	await p.context().close();
} );

test( 'search toggle opens panel and focuses input', async () => {
	const p = await page( VIEWPORTS.desktop );
	await p.click( '[data-anp-search-toggle]' );
	assert.ok( await p.isVisible( '#anp-search-panel' ) );
	assert.ok( await p.evaluate( () => document.activeElement.name === 's' ) );
	await p.keyboard.type( 'अयोध्या' );
	await Promise.all( [ p.waitForNavigation(), p.keyboard.press( 'Enter' ) ] );
	assert.match( decodeURIComponent( p.url() ), /\?s=अयोध्या/ );
	assert.ok( await p.isVisible( '.anp-archive__list' ) );
	await p.context().close();
} );

test( 'submenu is keyboard operable', async () => {
	const p = await page( VIEWPORTS.desktop );
	const toggle = p.locator( '.anp-menu .anp-submenu-toggle' ).first();
	await toggle.focus();
	await p.keyboard.press( 'Enter' );
	assert.equal( await toggle.getAttribute( 'aria-expanded' ), 'true' );
	const sub = p.locator( '.anp-menu li.is-open > .sub-menu' ).first();
	await sub.waitFor( { state: 'visible', timeout: 2000 } );
	await p.keyboard.press( 'Escape' );
	assert.equal( await toggle.getAttribute( 'aria-expanded' ), 'false' );
	await p.context().close();
} );

test( 'article page: single h1, images have alt attribute, no JS errors', async () => {
	const home = await page( VIEWPORTS.desktop );
	const href = await home.getAttribute( '.anp-home-grid .anp-card--lead .anp-card__title a', 'href' );
	await home.context().close();
	const p = await page( VIEWPORTS.mobile, { path: new URL( href ).pathname } );
	assert.equal( await p.locator( 'h1' ).count(), 1 );
	const missingAlt = await p.$$eval( 'img:not([alt])', ( i ) => i.length );
	assert.equal( missingAlt, 0 );
	assert.deepEqual( p.errors, [] );
	await p.context().close();
} );

test( 'top-bar date corrects itself when a cached page is viewed on a later day', async () => {
	const ctx = await browser.newContext( { viewport: { width: 1440, height: 900 } } );
	const p = await ctx.newPage();
	// Read the server-rendered date and the next day's pre-formatted entry.
	await p.goto( BASE + '/', { waitUntil: 'domcontentloaded' } );
	const time = p.locator( '.anp-topbar__date time' );
	const served = await time.getAttribute( 'datetime' );
	const offset = parseInt( await time.getAttribute( 'data-anp-offset' ), 10 );
	const upcoming = JSON.parse( await time.getAttribute( 'data-anp-upcoming' ) );
	const next = Object.keys( upcoming ).sort()[ 0 ];
	assert.ok( next > served, 'upcoming dates start after the served date' );

	// Same markup, browser clock moved to noon (site time) of the next day.
	const html = await p.content();
	await p.clock.setFixedTime( new Date( Date.parse( next + 'T12:00:00Z' ) - offset * 1000 ) );
	await p.route( BASE + '/', ( route ) => route.fulfill( { status: 200, contentType: 'text/html; charset=UTF-8', body: html } ) );
	await p.goto( BASE + '/', { waitUntil: 'load' } );
	assert.equal( await time.getAttribute( 'datetime' ), next );
	assert.equal( ( await time.textContent() ).trim(), upcoming[ next ] );
	await ctx.close();
} );
