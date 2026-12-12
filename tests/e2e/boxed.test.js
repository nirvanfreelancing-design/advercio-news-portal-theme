/**
 * v1.2.6 boxed layout: on computers the site sits in a centred white box on a
 * light outside colour; tablets and phones keep the full width. The box
 * settings (width, outside colour, space, edge) apply, nothing overflows, and
 * the article sidebar still sticks inside the box.
 *
 * Staging only. Changes the appearance values through WP-CLI and restores them:
 *   wp eval-file tests/seed/seed-article.php        # prints the article URL
 *   ANP_WP="wp --path=/path/to/site" ANP_ARTICLE_URL=<url> ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/boxed.test.js
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { execSync } = require( 'node:child_process' );
const path = require( 'node:path' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const WP = process.env.ANP_WP;
const ARTICLE = process.env.ANP_ARTICLE_URL;
const SEED = path.join( __dirname, '..', 'seed', 'seed-appearance.php' );
let browser;

function seed( ...pairs ) {
	execSync( `${ WP } eval-file ${ SEED } ${ pairs.join( ' ' ) }`, { stdio: 'pipe' } );
}

before( async () => {
	assert.ok( WP, 'set ANP_WP to the WP-CLI command for the staging site' );
	assert.ok( ARTICLE, 'set ANP_ARTICLE_URL (tests/seed/seed-article.php prints it)' );
	browser = await chromium.launch();
} );
after( async () => {
	seed( 'off' );
	await browser.close();
} );

async function open( url, width, height = 900 ) {
	const ctx = await browser.newContext( { viewport: { width, height } } );
	const p = await ctx.newPage();
	await p.goto( url + ( url.includes( '?' ) ? '&' : '?' ) + 'anp_b=' + Date.now(), { waitUntil: 'load' } );
	await p.waitForTimeout( 150 );
	return p;
}

function layout( p ) {
	return p.evaluate( () => {
		const b = document.body.getBoundingClientRect();
		const footer = document.querySelector( '.anp-footer' ).getBoundingClientRect();
		const header = document.querySelector( '.anp-header' ).getBoundingClientRect();
		return {
			left: Math.round( b.left ),
			width: Math.round( b.width ),
			top: Math.round( b.top + window.scrollY ),
			outer: getComputedStyle( document.documentElement ).backgroundColor,
			box: getComputedStyle( document.body ).backgroundColor,
			shadow: getComputedStyle( document.body ).boxShadow,
			headerIn: Math.round( header.left ) >= Math.round( b.left ) && Math.round( header.right ) <= Math.round( b.right ),
			footerIn: Math.round( footer.left ) >= Math.round( b.left ) && Math.round( footer.right ) <= Math.round( b.right ),
			overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
			vw: document.documentElement.clientWidth,
		};
	} );
}

test( 'default stays full width', async () => {
	seed();
	const p = await open( BASE + '/', 1440 );
	const r = await layout( p );
	assert.equal( r.width, r.vw );
	assert.equal( r.outer, 'rgb(255, 255, 255)' );
	await p.context().close();
} );

test( 'boxed: centred 1220px white box on #EEF0F3 at 1440 and 1920, with header and footer inside', async () => {
	seed( 'site_layout=boxed' );
	for ( const width of [ 1440, 1920 ] ) {
		const p = await open( BASE + '/', width );
		const r = await layout( p );
		assert.equal( r.width, 1220, `${ width }: box width` );
		assert.ok( Math.abs( r.left - ( r.vw - 1220 ) / 2 ) <= 1, `${ width }: centred (${ r.left })` );
		assert.equal( r.top, 24, `${ width }: space above` );
		assert.equal( r.outer, 'rgb(238, 240, 243)', `${ width }: outside colour` );
		assert.equal( r.box, 'rgb(255, 255, 255)', `${ width }: white box` );
		assert.notEqual( r.shadow, 'none', `${ width }: soft shadow` );
		assert.ok( r.headerIn && r.footerIn, `${ width }: header and footer inside the box` );
		assert.ok( r.overflow <= 0, `${ width }: no horizontal scroll` );
		await p.context().close();
	}
} );

test( 'boxed: tablets and phones keep the full width', async () => {
	seed( 'site_layout=boxed' );
	for ( const width of [ 820, 390 ] ) {
		const p = await open( BASE + '/', width );
		const r = await layout( p );
		assert.equal( r.width, r.vw, `${ width }: full width` );
		assert.equal( r.top, 0, `${ width }: no space above` );
		assert.equal( r.outer, 'rgb(255, 255, 255)', `${ width }: white page` );
		assert.ok( r.overflow <= 0, `${ width }: no horizontal scroll` );
		await p.context().close();
	}
} );

test( 'boxed settings: width, outside colour, space, edge', async () => {
	seed( 'site_layout=boxed', 'box_width=1300', 'box_outer_bg=#E2E6EA', 'box_gap=40', 'box_edge=border' );
	let p = await open( BASE + '/', 1440 );
	let r = await layout( p );
	assert.equal( r.width, 1300 );
	assert.equal( r.top, 40 );
	assert.equal( r.outer, 'rgb(226, 230, 234)' );
	assert.match( r.shadow, /0px 0px 0px 1px/, 'thin border' );
	await p.context().close();

	seed( 'site_layout=boxed', 'box_edge=none', 'box_gap=0' );
	p = await open( BASE + '/', 1440 );
	r = await layout( p );
	assert.equal( r.shadow, 'none' );
	assert.equal( r.top, 0 );
	await p.context().close();

	// Box settings alone do nothing without the boxed layout.
	seed( 'box_width=1300', 'box_gap=40' );
	p = await open( BASE + '/', 1440 );
	r = await layout( p );
	assert.equal( r.width, r.vw );
	await p.context().close();
} );

test( 'boxed article: content, sidebar and related news inside the box; sidebar still sticks', async () => {
	seed( 'site_layout=boxed' );
	const p = await open( ARTICLE, 1440, 900 );
	const r = await layout( p );
	assert.equal( r.width, 1220 );
	assert.ok( r.overflow <= 0, 'no horizontal scroll' );
	const inBox = await p.evaluate( () => {
		const b = document.body.getBoundingClientRect();
		return [ '.anp-article', '.anp-sidebar', '.anp-related' ].every( ( s ) => {
			const e = document.querySelector( s );
			if ( ! e ) {
				return true;
			}
			const x = e.getBoundingClientRect();
			return x.left >= b.left && x.right <= b.right;
		} );
	} );
	assert.ok( inBox, 'article, sidebar and related news inside the box' );
	const stick = await p.evaluate( async () => {
		const a = document.querySelector( '.anp-sidebar' );
		const row = a.parentElement.getBoundingClientRect();
		const top = a.getBoundingClientRect().top + scrollY;
		const rowBottom = row.bottom + scrollY;
		// Scroll range in which the sidebar should hold still on screen.
		const from = a.classList.contains( 'anp-sidebar--tall' ) ? top + a.offsetHeight - innerHeight + 16 : top - 16;
		const to = rowBottom - ( a.classList.contains( 'anp-sidebar--tall' ) ? innerHeight - 16 : a.offsetHeight + 16 );
		const out = [ getComputedStyle( a ).position, Math.round( to - from ) ];
		for ( const f of [ 0.3, 0.7 ] ) {
			scrollTo( 0, from + ( to - from ) * f );
			await new Promise( ( r ) => setTimeout( r, 120 ) );
			out.push( Math.round( a.getBoundingClientRect().top ) );
		}
		return out;
	} );
	assert.equal( stick[ 0 ], 'sticky' );
	assert.ok( stick[ 1 ] > 100, `the article is longer than the sidebar (${ stick[ 1 ] }px to stick in)` );
	assert.ok( Math.abs( stick[ 2 ] - stick[ 3 ] ) <= 1, `sidebar holds still on screen while scrolling (${ stick.slice( 2 ).join( ', ' ) })` );
	await p.context().close();
} );
