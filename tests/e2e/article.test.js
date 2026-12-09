/**
 * v1.2.2 article page: the sidebar stays in view through the whole article
 * area (content, previous/next, related news, comments) without covering the
 * footer, and the related-news grid never leaves a lone card in a row.
 *
 * Requires a long article and a sidebar:
 *   wp eval-file tests/seed/seed-article.php        # prints the URL; "off" deletes it
 *   wp eval-file tests/seed/seed-sidebar.php        # search, YouTube, links (or "full")
 *   ANP_ARTICLE_URL=<url> ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/article.test.js
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const URL = process.env.ANP_ARTICLE_URL;
let browser;

before( async () => {
	assert.ok( URL, 'set ANP_ARTICLE_URL (tests/seed/seed-article.php prints it)' );
	browser = await chromium.launch();
} );
after( async () => {
	await browser.close();
} );

async function open( width, height, login = false ) {
	const ctx = await browser.newContext( { viewport: { width, height } } );
	const p = await ctx.newPage();
	if ( login ) {
		await p.goto( BASE + '/wp-login.php' );
		await p.fill( '#user_login', process.env.ANP_ADMIN_USER || 'admin' );
		await p.fill( '#user_pass', process.env.ANP_ADMIN_PASS || 'admin' );
		await Promise.all( [ p.waitForNavigation(), p.click( '#wp-submit' ) ] );
	}
	await p.goto( URL, { waitUntil: 'load' } );
	await p.waitForTimeout( 200 );
	return p;
}

/** Sidebar position at points of the article area (viewport coordinates). */
function walk( p ) {
	return p.evaluate( async () => {
		const sb = document.querySelector( '.anp-sidebar' );
		const foot = document.querySelector( '.anp-footer' );
		const pageY = ( sel ) => document.querySelector( sel ).getBoundingClientRect().top + scrollY;
		const end = document.querySelector( '.anp-layout' ).getBoundingClientRect().bottom + scrollY;
		const bar = document.getElementById( 'wpadminbar' );
		const head = bar ? bar.offsetHeight : 0;
		const stops = {
			'post navigation': pageY( '.anp-post-nav' ) - 300,
			'related news': pageY( '.anp-related' ) - 200,
			comments: pageY( '.anp-comments, #comments, #respond' ) - 200,
			'end of the article area': end - innerHeight + 40,
		};
		const out = { head, height: sb.offsetHeight, view: innerHeight, stops: {} };
		for ( const [ name, y ] of Object.entries( stops ) ) {
			window.scrollTo( 0, y );
			await new Promise( ( r ) => requestAnimationFrame( () => setTimeout( r, 50 ) ) );
			const s = sb.getBoundingClientRect();
			const f = foot.getBoundingClientRect();
			out.stops[ name ] = { top: s.top, bottom: s.bottom, footerTop: f.top, layoutBottom: document.querySelector( '.anp-layout--sidebar' ).getBoundingClientRect().bottom - parseFloat( getComputedStyle( document.querySelector( '.anp-layout--sidebar' ) ).paddingBottom ) };
		}
		return out;
	} );
}

for ( const [ who, login ] of [ [ 'visitor', false ], [ 'logged-in admin', true ] ] ) {
	for ( const height of [ 700, 900, 1200 ] ) {
		test( `${ who }, 1440×${ height }: the sidebar stays in view through the article area`, async () => {
			const p = await open( 1440, height, login );
			assert.equal( await p.evaluate( () => getComputedStyle( document.querySelector( '.anp-sidebar' ) ).position ), 'sticky' );
			const w = await walk( p );
			const fits = w.height + w.head + 32 <= w.view;
			for ( const [ name, s ] of Object.entries( w.stops ) ) {
				assert.ok( s.bottom <= s.footerTop + 1, `${ name }: never over the footer` );
				if ( 'end of the article area' === name ) {
					continue;
				}
				if ( fits ) {
					assert.ok( Math.abs( s.top - ( w.head + 16 ) ) <= 1, `${ name }: top ${ s.top } just below the ${ w.head ? 'toolbar' : 'top' }` );
				} else {
					// No blank column: the sidebar covers the screen from just below the top down to
					// the stuck line (16px above the bottom) or the end of the article area.
					assert.ok( s.top <= w.head + 16 + 1, `${ name }: top ${ s.top } not lower than the stuck position` );
					assert.ok( s.bottom >= Math.min( w.view - 16, s.layoutBottom ) - 1, `${ name }: bottom ${ s.bottom } covers the column` );
				}
			}
			const e = w.stops[ 'end of the article area' ];
			assert.ok( e.bottom > 0, 'still visible at the end of the article area' );
			await p.context().close();
		} );
	}
}

test( 'tablet and phone: the sidebar follows the article, not sticky', async () => {
	for ( const width of [ 820, 390 ] ) {
		const p = await open( width, 900 );
		const r = await p.evaluate( () => {
			const sb = document.querySelector( '.anp-sidebar' );
			return { pos: getComputedStyle( sb ).position, below: sb.getBoundingClientRect().top >= document.querySelector( '.anp-article' ).getBoundingClientRect().bottom - 1, overflow: document.documentElement.scrollWidth - innerWidth };
		} );
		assert.deepEqual( r, { pos: 'static', below: true, overflow: 0 }, String( width ) );
		await p.context().close();
	}
} );

for ( const width of [ 1440, 1199, 820, 390 ] ) {
	test( `${ width }px: related news fills its rows evenly`, async () => {
		const p = await open( width, 900 );
		const r = await p.evaluate( () => {
			const g = document.querySelector( '.anp-related__grid' );
			const rows = {};
			[ ...g.children ].forEach( ( c ) => {
				const t = Math.round( c.getBoundingClientRect().top );
				rows[ t ] = ( rows[ t ] || 0 ) + 1;
			} );
			const gr = g.getBoundingClientRect();
			const right = Math.max( ...[ ...g.children ].map( ( c ) => c.getBoundingClientRect().right ) );
			const imgs = [ ...g.querySelectorAll( '.anp-card__media' ) ].map( ( m ) => m.getBoundingClientRect() ).map( ( b ) => b.width / b.height );
			return { perRow: Object.values( rows ), unused: gr.right - right, ratios: imgs, overflow: document.documentElement.scrollWidth - innerWidth };
		} );
		const max = Math.max( ...r.perRow );
		assert.ok( r.perRow.every( ( n, i ) => n === max || ( 0 === i && 1 === n ) ), `no lone card at the end of a row set: ${ r.perRow }` );
		assert.ok( r.unused < 2, 'the cards use the full width' );
		assert.ok( r.ratios.every( ( x ) => Math.abs( x - r.ratios[ 0 ] ) < 0.05 ), 'consistent image proportions' );
		assert.equal( r.overflow, 0 );
		await p.context().close();
	} );
}
