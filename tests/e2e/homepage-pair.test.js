/**
 * v1.2.1 Video & Vishesh row: balanced columns, aligned headings, complete
 * media, mobile stacking.
 *
 * Requires the social fixtures and the paired homepage layout:
 *   wp eval-file tests/seed/seed-social.php
 *   wp eval-file tests/seed/seed-pair.php        # undo: seed-pair.php off
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/homepage-pair.test.js
 *
 * The fixture image shapes come from tests/seed/mu-anp-test-social-images.php
 * (?anp_test_fb=landscape|square|portrait|tall|none).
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

async function home( width, query = '' ) {
	const ctx = await browser.newContext( { viewport: { width, height: 900 } } );
	const p = await ctx.newPage();
	p.errors = [];
	p.on( 'pageerror', ( e ) => p.errors.push( e.message ) );
	await p.goto( BASE + '/' + query, { waitUntil: 'load' } );
	// Load the lazy images of the row before measuring.
	await p.locator( '.anp-block--special' ).scrollIntoViewIfNeeded();
	await p.evaluate( () => Promise.all( [ ...document.querySelectorAll( '.anp-block--special img, .anp-block--video img' ) ].map( ( i ) => ( i.complete ? 0 : new Promise( ( r ) => {
		i.onload = i.onerror = r;
	} ) ) ) ) );
	return p;
}

/** Geometry of the row (page coordinates). */
function measure( p ) {
	return p.evaluate( () => {
		const box = ( el ) => {
			const r = el.getBoundingClientRect();
			return { x: r.left, y: r.top + scrollY, w: r.width, h: r.height, b: r.bottom + scrollY };
		};
		const v = document.querySelector( '.anp-block--video' );
		const s = document.querySelector( '.anp-block--special' );
		const bottom = ( el ) => Math.max( ...[ ...el.querySelectorAll( '.anp-section-head, article' ) ].map( ( c ) => box( c ).b ) );
		const fb = s.querySelector( '.anp-card--feature' );
		const media = fb && fb.querySelector( '.anp-card__media' );
		const img = media && media.querySelector( 'img:not(.anp-img--backdrop)' );
		const frame = v.querySelector( '.anp-player' );
		return {
			v: box( v ), s: box( s ),
			vHead: box( v.querySelector( '.anp-section-head' ) ), sHead: box( s.querySelector( '.anp-section-head' ) ),
			vEnd: bottom( v ), sEnd: bottom( s ),
			media: media && box( media ), img: img && box( img ),
			fit: img && getComputedStyle( img ).objectFit,
			natural: img && img.naturalWidth / img.naturalHeight,
			frame: frame && box( frame ),
			gridRight: ( () => {
				const g = s.parentElement, cs = getComputedStyle( g );
				return g.getBoundingClientRect().right - parseFloat( cs.paddingRight ) - parseFloat( cs.borderRightWidth );
			} )(),
			overflow: document.documentElement.scrollWidth - innerWidth,
		};
	} );
}

for ( const width of [ 1440, 1199, 820 ] ) {
	test( `${ width }px: Video and Vishesh are balanced side-by-side columns`, async () => {
		const p = await home( width );
		const m = await measure( p );
		assert.equal( await p.locator( '.anp-pair--video' ).count(), 1, 'video is paired' );
		assert.equal( await p.locator( '.anp-pair--special' ).count(), 1, 'Vishesh is paired' );
		assert.ok( Math.abs( m.vHead.y - m.sHead.y ) < 1, `headings aligned (${ m.vHead.y } / ${ m.sHead.y })` );
		assert.ok( m.s.x > m.v.x + m.v.w - 1, 'Vishesh is right of Video' );
		assert.ok( Math.abs( m.v.w - m.s.w ) < 2, `equal widths by default (${ m.v.w } / ${ m.s.w })` );
		// The row is filled: no empty grid columns to the right.
		assert.ok( m.gridRight - ( m.s.x + m.s.w ) < 2, `the pair fills the row (${ m.gridRight } / ${ m.s.x + m.s.w })` );
		// Content heights stay close: no large blank area under either column.
		const vH = m.vEnd - m.v.y, sH = m.sEnd - m.s.y;
		assert.ok( Math.min( vH, sH ) / Math.max( vH, sH ) > 0.8, `balanced heights (${ vH } / ${ sH })` );
		// 16:9 video frame and 16:9 Facebook image box.
		assert.ok( Math.abs( m.frame.w / m.frame.h - 16 / 9 ) < 0.02, 'video frame 16:9' );
		assert.ok( Math.abs( m.media.w / m.media.h - 16 / 9 ) < 0.02, 'Facebook image box 16:9' );
		assert.ok( Math.abs( m.media.w - m.s.w ) < 2, 'Facebook image spans the column' );
		assert.equal( m.overflow, 0 );
		assert.deepEqual( p.errors, [] );
		await p.context().close();
	} );
}

for ( const shape of [ 'landscape', 'square', 'portrait', 'tall' ] ) {
	test( `1199px: ${ shape } Facebook image is shown complete and undistorted`, async () => {
		const p = await home( 1199, `?anp_test_fb=${ shape }` );
		const m = await measure( p );
		assert.equal( m.fit, 'contain' );
		// The rendered box of a contained image: the image must fit inside the media box.
		const boxRatio = m.img.w / m.img.h;
		const shown = m.natural > boxRatio ? { w: m.img.w, h: m.img.w / m.natural } : { w: m.img.h * m.natural, h: m.img.h };
		assert.ok( shown.w <= m.media.w + 1 && shown.h <= m.media.h + 1, 'image not cropped' );
		assert.ok( shown.w >= m.media.w - 1 || shown.h >= m.media.h - 1, 'image as large as the box allows' );
		await p.context().close();
	} );
}

test( '1199px: “Facebook पर देखें” opens the post in a new tab', async () => {
	const p = await home( 1199 );
	const link = p.locator( '.anp-pair--special .anp-card__fb-link' );
	assert.equal( await link.count(), 1 );
	assert.match( await link.getAttribute( 'href' ), /^https:\/\/www\.facebook\.com\/\d+\/posts\/\d+$/ );
	assert.equal( await link.getAttribute( 'target' ), '_blank' );
	assert.match( await link.getAttribute( 'rel' ), /noopener/ );
	assert.ok( await link.isVisible() );
	await p.context().close();
} );

test( '1199px: a text-only post fills its column with the text card', async () => {
	const p = await home( 1199, '?anp_test_fb=none' );
	const m = await measure( p );
	assert.equal( await p.locator( '.anp-pair--special .anp-card--fb-textonly' ).count(), 1 );
	assert.equal( await p.locator( '.anp-pair--special .anp-card--feature img' ).count(), 0, 'no image' );
	assert.ok( Math.abs( ( m.vEnd - m.v.y ) - ( m.sEnd - m.s.y ) ) < 4, 'text card reaches the bottom of the row' );
	await p.context().close();
} );

test( '390px: the two sections stack full width without overflow', async () => {
	const p = await home( 390 );
	const m = await measure( p );
	assert.ok( m.s.y >= m.vEnd - 1, 'Vishesh below Video' );
	assert.ok( Math.abs( m.v.w - m.s.w ) < 1 && m.v.w > 360, 'full width' );
	assert.ok( Math.abs( m.media.w / m.media.h - 16 / 9 ) < 0.02, 'Facebook image box 16:9' );
	assert.ok( await p.locator( '.anp-pair--special .anp-card__fb-link' ).isVisible(), 'link visible on phones' );
	assert.equal( m.overflow, 0 );
	assert.deepEqual( p.errors, [] );
	await p.context().close();
} );
