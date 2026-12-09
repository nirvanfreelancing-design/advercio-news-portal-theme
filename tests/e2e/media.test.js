/**
 * Homepage media display modes (media cropping fix).
 *
 * Complete-media mode: the YouTube card shows the whole 16:9 video frame, the
 * embed fills a 16:9 player, and the Facebook card shows the whole image for
 * landscape, square, portrait, 9:16 and 10:3 images. Editorial thumbnails keep
 * their designed crop. No horizontal overflow at desktop, tablet or mobile.
 *
 * Staging only. Requires:
 *   wp eval-file tests/seed/seed-social.php
 *   cp tests/seed/mu-anp-test-social-images.php wp-content/mu-plugins/
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/media.test.js
 *
 * The mu-plugin swaps the fixture images for marker images
 * (tests/fixtures/social/media): green corner squares show, from the pixels
 * of a screenshot, whether every corner of the image is visible.
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const VIEWPORTS = {
	desktop: { width: 1199, height: 900 },
	tablet: { width: 820, height: 1000 },
	mobile: { width: 390, height: 844 },
};
const FB_RATIOS = { landscape: 1200 / 630, square: 1, portrait: 1080 / 1350, tall: 720 / 1280, wide: 1500 / 450 };
let browser;

before( async () => {
	browser = await chromium.launch();
} );
after( async () => {
	await browser.close();
} );

async function open( viewport, query ) {
	const ctx = await browser.newContext( { viewport, deviceScaleFactor: 1 } );
	const p = await ctx.newPage();
	p.errors = [];
	p.on( 'pageerror', ( e ) => p.errors.push( e.message ) );
	await p.goto( BASE + '/?' + query, { waitUntil: 'load' } );
	// Hide overlays drawn over the media (caption gradient, play button) so the pixels are the image's.
	await p.addStyleTag( { content: '.anp-player__caption,.anp-player__play,.anp-player__duration{visibility:hidden!important}' } );
	return p;
}

/** Wait until an <img> has loaded and decoded. */
async function loaded( locator ) {
	await locator.scrollIntoViewIfNeeded();
	await locator.evaluate( ( img ) => ( img.complete && img.naturalWidth ? null : new Promise( ( r ) => img.addEventListener( 'load', r, { once: true } ) ) ) );
	await locator.evaluate( ( img ) => img.decode().catch( () => {} ) );
}

/**
 * Where the image is drawn inside its element box (object-fit applied), in
 * viewport pixels, plus what is hidden of the natural image on each axis.
 */
async function drawn( locator ) {
	return locator.evaluate( ( img ) => {
		const r = img.getBoundingClientRect();
		const fit = getComputedStyle( img ).objectFit;
		const nw = img.naturalWidth;
		const nh = img.naturalHeight;
		let s = 1;
		if ( 'contain' === fit ) {
			s = Math.min( r.width / nw, r.height / nh );
		} else if ( 'cover' === fit ) {
			s = Math.max( r.width / nw, r.height / nh );
		}
		const w = nw * s;
		const h = nh * s;
		const box = img.parentElement.getBoundingClientRect();
		return {
			fit, nw, nh,
			el: { x: r.left, y: r.top, w: r.width, h: r.height },
			box: { x: box.left, y: box.top, w: box.width, h: box.height },
			img: { x: r.left + ( r.width - w ) / 2, y: r.top + ( r.height - h ) / 2, w, h },
			hiddenX: Math.max( 0, ( w - r.width ) / 2 / s ), // natural px hidden on each side
			hiddenY: Math.max( 0, ( h - r.height ) / 2 / s ),
		};
	} );
}

/** RGB of viewport points, read from a real screenshot. */
async function pixels( p, points ) {
	const png = await p.screenshot();
	const reader = await p.context().newPage();
	const out = await reader.evaluate( async ( { data, pts } ) => {
		const img = new Image();
		img.src = 'data:image/png;base64,' + data;
		await img.decode();
		const c = document.createElement( 'canvas' );
		c.width = img.width;
		c.height = img.height;
		const g = c.getContext( '2d' );
		g.drawImage( img, 0, 0 );
		return pts.map( ( [ x, y ] ) => Array.from( g.getImageData( Math.round( x ), Math.round( y ), 1, 1 ).data.slice( 0, 3 ) ) );
	}, { data: png.toString( 'base64' ), pts: points } );
	await reader.close();
	return out;
}

const isGreen = ( [ r, g, b ] ) => g > 170 && r < 110 && b < 110;

/** The four corners of a rectangle, `inset` px inside. */
const corners = ( r, inset ) => [
	[ r.x + inset, r.y + inset ], [ r.x + r.w - 1 - inset, r.y + inset ],
	[ r.x + inset, r.y + r.h - 1 - inset ], [ r.x + r.w - 1 - inset, r.y + r.h - 1 - inset ],
];

async function noOverflow( p ) {
	const o = await p.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
	assert.ok( o <= 0, `horizontal overflow ${ o }px` );
}

for ( const [ name, viewport ] of Object.entries( VIEWPORTS ) ) {
	test( `${ name }: YouTube thumbnail shows the full 16:9 frame; the embed fits the player`, async () => {
		const p = await open( viewport, 'anp_test_yt=hq' );
		const card = p.locator( '.anp-video [data-anp-source="youtube"]' );
		const img = card.locator( '.anp-player > img' );
		await loaded( img );
		const d = await drawn( img );
		assert.ok( Math.abs( d.box.w / d.box.h - 16 / 9 ) < 0.02, `player is 16:9 (${ d.box.w }×${ d.box.h })` );
		assert.ok( Math.abs( d.el.w - d.box.w ) < 1 && Math.abs( d.el.h - d.box.h ) < 1, 'image element fills the player' );
		assert.equal( d.hiddenX, 0, 'nothing hidden at the sides' );
		// hqdefault.jpg is 480×360 with 45px black bars: only the bars may be hidden.
		assert.ok( d.hiddenY <= 45.5, `only the letterbox bars are hidden (${ d.hiddenY.toFixed( 1 ) }px each)` );
		const px = await pixels( p, corners( d.box, 3 ) );
		assert.ok( px.every( isGreen ), 'all four corners of the video frame visible: ' + JSON.stringify( px ) );

		// Inline playback: the iframe fills the 16:9 player exactly.
		await p.addStyleTag( { content: '.anp-player__play{visibility:visible!important}' } );
		await card.locator( '[data-anp-play]' ).click();
		const frame = await card.locator( 'iframe' ).boundingBox();
		assert.ok( Math.abs( frame.width - d.box.w ) < 1 && Math.abs( frame.height - d.box.h ) < 1, 'embed fills the player' );
		assert.ok( Math.abs( frame.width / frame.height - 16 / 9 ) < 0.02, 'embed is 16:9, so YouTube shows the video uncropped' );
		await noOverflow( p );
		assert.deepEqual( p.errors, [] );
		await p.context().close();
	} );

	test( `${ name }: YouTube Short shows the whole vertical frame`, async () => {
		const p = await open( viewport, 'anp_test_yt=short' );
		const img = p.locator( '.anp-video [data-anp-source="youtube"] .anp-player > img' );
		await loaded( img );
		const d = await drawn( img );
		assert.equal( d.fit, 'contain' );
		assert.equal( d.hiddenX + d.hiddenY, 0, 'nothing hidden' );
		// The vertical frame is x 139–340 of the 480×360 file.
		const s = d.img.w / 480;
		const f = { x: d.img.x + 139 * s, y: d.img.y, w: 202 * s, h: d.img.h };
		const px = await pixels( p, corners( f, 3 ) );
		assert.ok( px.every( isGreen ), 'all four corners of the Short visible: ' + JSON.stringify( px ) );
		await p.context().close();
	} );

	const ratios = 'desktop' === name ? Object.keys( FB_RATIOS ) : [ 'landscape', 'square', 'portrait' ];
	for ( const ratio of ratios ) {
		test( `${ name }: complete Facebook ${ ratio } image in the Vishesh card`, async () => {
			const p = await open( viewport, 'anp_test_fb=' + ratio );
			const card = p.locator( '.anp-special [data-anp-source="facebook"]' );
			const img = card.locator( '.anp-card__media > img:not(.anp-img--backdrop)' );
			await loaded( img );
			const d = await drawn( img );
			assert.equal( d.fit, 'contain', 'complete-image mode' );
			assert.equal( d.hiddenX + d.hiddenY, 0, 'nothing hidden' );
			assert.ok( Math.abs( d.img.w / d.img.h - FB_RATIOS[ ratio ] ) < 0.01, 'original proportions (no stretching)' );
			assert.ok( d.img.x >= d.box.x - 0.5 && d.img.x + d.img.w <= d.box.x + d.box.w + 0.5, 'within the box horizontally' );
			assert.ok( d.img.y >= d.box.y - 0.5 && d.img.y + d.img.h <= d.box.y + d.box.h + 0.5, 'within the box vertically' );
			assert.ok( d.img.w >= d.box.w - 1 || d.img.h >= d.box.h - 1, 'as large as the box allows' );
			const inset = Math.max( 1, Math.min( d.img.w, d.img.h ) / 7 / 3 );
			const px = await pixels( p, corners( d.img, inset ) );
			assert.ok( px.every( isGreen ), 'all four image corners visible: ' + JSON.stringify( px ) );

			// Same column and thumbnail width as the WordPress posts; text never overlaps the image.
			const cards = p.locator( '.anp-special .anp-card' );
			const mb = await cards.nth( 1 ).locator( '.anp-card__media' ).boundingBox();
			assert.ok( Math.abs( d.box.w - mb.width ) < 1 && Math.abs( d.box.x - mb.x ) < 1, 'aligned with the post thumbnails' );
			const body = await card.locator( '.anp-card__body' ).boundingBox();
			const card1 = await cards.nth( 1 ).boundingBox();
			const sideBySide = body.x >= d.box.x + d.box.w - 0.5;
			assert.ok( sideBySide || body.y >= d.box.y + d.box.h - 0.5, 'text does not overlap the image' );
			assert.ok( card1.y >= Math.max( d.box.y + d.box.h, body.y + body.height ) - 0.5, 'next card starts below' );
			await noOverflow( p );
			await p.context().close();
		} );
	}

	test( `${ name }: text-only Facebook post gets a branded tile, layout intact`, async () => {
		const p = await open( viewport, 'anp_test_fb=none' );
		const card = p.locator( '.anp-special [data-anp-source="facebook"]' );
		assert.equal( await card.locator( 'img' ).count(), 0 );
		const tile = card.locator( '.anp-img--placeholder' );
		const color = await tile.evaluate( ( e ) => getComputedStyle( e ).color );
		assert.equal( color, 'rgb(24, 119, 242)', 'Facebook-blue icon' );
		const box = await card.locator( '.anp-card__media' ).boundingBox();
		assert.ok( Math.abs( box.width / box.height - 16 / 9 ) < 0.05 || 'mobile' === name, 'same box as image posts' );
		await noOverflow( p );
		await p.context().close();
	} );

	test( `${ name }: editorial thumbnails keep their designed crop; gallery tiles follow 16:9`, async () => {
		const p = await open( viewport, '' );
		const fits = await p.evaluate( () => {
			const f = ( sel ) => [ ...document.querySelectorAll( sel ) ].map( ( i ) => getComputedStyle( i ).objectFit );
			return {
				featured: f( '.anp-featured .anp-img' ),
				category: f( '.anp-block--category .anp-img, .anp-block--lead-bullets .anp-img' ),
				specialPosts: f( '.anp-special .anp-card:not([data-anp-source]) img.anp-img' ),
				gallery: f( '.anp-gallery .anp-img' ),
			};
		} );
		for ( const [ k, v ] of Object.entries( fits ) ) {
			assert.ok( v.every( ( x ) => 'cover' === x ), `${ k }: cover (${ v.join( ',' ) })` );
		}
		const tiles = await p.locator( '.anp-gallery__grid > :not(:first-child)' ).evaluateAll( ( els ) => els.map( ( e ) => e.getBoundingClientRect() ).map( ( r ) => r.width / r.height ) );
		if ( tiles.length ) {
			assert.ok( tiles.every( ( r ) => Math.abs( r - 16 / 9 ) < 0.08 ), 'gallery tiles ≈16:9: ' + tiles.map( ( r ) => r.toFixed( 2 ) ).join( ',' ) );
		}
		await noOverflow( p );
		await p.context().close();
	} );
}
