/**
 * Visual reference tests.
 *
 * Checks the rendered homepage geometry against dimensions measured from the
 * design references in design-references/ (desktop at 1199px wide, mobile
 * at a ≈390px phone screen) and saves screenshots to dist/visual/ for a
 * side-by-side review (tests/visual/compare.py builds the comparison sheet).
 *
 * Requires the seeded staging site (tests/seed/seed.php), whose layout
 * settings mirror the reference composition. Tolerances are in CSS pixels.
 *
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/visual.test.js
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );
const path = require( 'node:path' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const OUT = path.join( __dirname, '..', '..', 'dist', 'visual' );
let browser;

before( async () => {
	browser = await chromium.launch();
	fs.mkdirSync( OUT, { recursive: true } );
} );
after( async () => {
	await browser.close();
} );

async function measure( viewport ) {
	const ctx = await browser.newContext( { viewport } );
	const p = await ctx.newPage();
	await p.goto( BASE + '/', { waitUntil: 'networkidle' } );
	// Load lazy images before the full-page screenshot.
	await p.evaluate( async () => {
		for ( let y = 0; y < document.body.scrollHeight; y += 600 ) {
			window.scrollTo( 0, y );
			await new Promise( ( r ) => setTimeout( r, 30 ) );
		}
		window.scrollTo( 0, 0 );
	} );
	await p.waitForTimeout( 300 );
	const boxes = await p.evaluate( () => {
		const box = ( s ) => {
			const e = document.querySelector( s );
			if ( ! e ) {
				return null;
			}
			const r = e.getBoundingClientRect();
			return { x: r.x, y: r.y + window.scrollY, w: r.width, h: r.height };
		};
		return {
			topbar: box( '.anp-topbar' ),
			masthead: box( '.anp-masthead' ),
			nav: box( '.anp-primary-nav' ),
			catbar: box( '.anp-catbar' ),
			ticker: box( '.anp-ticker__inner' ),
			slider: box( '.anp-slider' ),
			side: box( '.anp-featured__side' ),
			tile: box( '.anp-shortcut' ),
			cat: box( '.anp-col--quarter' ),
			video: box( '.anp-block--video' ),
			special: box( '.anp-block--special' ),
			banner: box( '.anp-banner' ),
			search: box( '.anp-masthead__search' ),
			menu: box( '.anp-masthead__menu' ),
			thumb: box( '.anp-card--lead-compact .anp-card__media' ),
			bottomNav: box( '.anp-bottom-nav' ),
			visibleTiles: [ ...document.querySelectorAll( '.anp-shortcuts__list > li' ) ].filter( ( li ) => li.offsetParent ).length,
		};
	} );
	await p.screenshot( { path: path.join( OUT, `home-${ viewport.width }.png` ), fullPage: true } );
	await ctx.close();
	return boxes;
}

function near( actual, expected, tol, label ) {
	assert.ok( Math.abs( actual - expected ) <= tol, `${ label }: ${ Math.round( actual ) } vs reference ${ expected } (±${ tol })` );
}

test( 'desktop 1199px matches reference geometry', async () => {
	const b = await measure( { width: 1199, height: 900 } );
	near( b.topbar.h, 32, 3, 'top bar height' );
	near( b.masthead.h, 96, 4, 'masthead height' );
	near( b.nav.y, 128, 4, 'nav top' );
	near( b.nav.h, 42, 3, 'nav height' );
	near( b.ticker.y, 184, 6, 'ticker top' );
	near( b.ticker.h, 38, 3, 'ticker height' );
	near( b.slider.x, 38, 4, 'content left edge' );
	near( b.slider.w, 695, 8, 'slider width' );
	near( b.slider.h, 370, 8, 'slider height' );
	near( b.side.w, 410, 8, 'supporting column width' );
	near( b.tile.w, 135, 6, 'shortcut tile width' );
	near( b.tile.h, 80, 6, 'shortcut tile height' );
	near( b.cat.w, 258, 6, 'category block width' );
	near( b.cat.y, 720, 12, 'category row top' );
	near( b.thumb.h / b.thumb.w, 104 / 258, 0.03, 'category lead image ratio' );
	near( b.video.w, 400, 10, 'video block width' );
	near( b.special.w, 350, 10, 'special block width' );
	near( b.banner.w, 308, 10, 'campaign box width' );
	near( b.video.y, b.special.y, 1, 'bottom row aligned (video/special)' );
	near( b.special.y, b.banner.y, 1, 'bottom row aligned (special/banner)' );
	near( b.search.w, 40, 2, 'search button size' );
} );

test( 'mobile 390px matches reference composition', async () => {
	const b = await measure( { width: 390, height: 844 } );
	assert.equal( b.topbar.w, 0, 'top bar hidden on mobile' );
	assert.equal( b.nav.w, 0, 'desktop nav hidden on mobile' );
	assert.ok( b.catbar.h > 0, 'category bar visible' );
	near( b.masthead.h, 57, 6, 'mobile header height' );
	assert.ok( b.menu.x > b.search.x, 'hamburger sits right of search (reference)' );
	near( b.slider.w / b.slider.h, 378 / 182, 0.12, 'featured slide ratio' );
	near( b.slider.x, 5, 3, 'featured side margin' );
	assert.equal( b.visibleTiles, 6, 'six shortcut tiles in one row' );
	near( b.tile.h, 50, 6, 'shortcut tile height' );
	near( b.thumb.w, 154, 8, 'row thumbnail width' );
	near( b.thumb.w / b.thumb.h, 2.5, 0.15, 'row thumbnail ratio' );
	near( b.bottomNav.y + b.bottomNav.h, 844, 1, 'bottom nav pinned to viewport bottom' );
} );
