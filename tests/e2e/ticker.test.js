/**
 * v1.2.4 breaking-ticker animations: every "Animation" choice plays (sampled
 * mid-transition) and ends with the headline fully in place; continuous
 * scroll moves, loops, pauses and stays accessible; the label effects run;
 * reduced motion switches instantly.
 *
 * Staging only. Changes the appearance values through WP-CLI and restores them:
 *   ANP_WP="wp --path=/path/to/site" ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/ticker.test.js
 * (run from the theme folder; ANP_WP is the WP-CLI command for the staging site).
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { execSync } = require( 'node:child_process' );
const path = require( 'node:path' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const WP = process.env.ANP_WP;
const SEED = path.join( __dirname, '..', 'seed', 'seed-ticker.php' );
let browser;

function seed( ...args ) {
	execSync( `${ WP } eval-file ${ SEED } ${ args.join( ' ' ) }`, { stdio: 'pipe' } );
}

before( async () => {
	assert.ok( WP, 'set ANP_WP to the WP-CLI command for the staging site' );
	browser = await chromium.launch();
} );
after( async () => {
	seed( 'off' );
	await browser.close();
} );

async function home( opts = {} ) {
	const ctx = await browser.newContext( { viewport: opts.viewport || { width: 1440, height: 900 }, reducedMotion: opts.reduce ? 'reduce' : 'no-preference' } );
	const p = await ctx.newPage();
	await p.goto( BASE + '/?anp_t=' + Date.now(), { waitUntil: 'load' } );
	assert.ok( ( await p.locator( '.anp-ticker__item' ).count() ) >= 2, 'ticker with at least two headlines' );
	return p;
}

/** Click "next" and read the incoming headline two frames later and after the transition. */
async function step( p ) {
	return p.evaluate( async () => {
		const read = ( el ) => {
			const s = getComputedStyle( el );
			return { transform: s.transform, opacity: +s.opacity, filter: s.filter, clip: s.clipPath, active: el.classList.contains( 'is-active' ) };
		};
		const items = [ ...document.querySelectorAll( '.anp-ticker__item' ) ];
		const from = items.findIndex( ( el ) => el.classList.contains( 'is-active' ) );
		document.querySelector( '[data-anp-ticker-next]' ).click();
		const cur = items[ ( from + 1 ) % items.length ];
		const prev = items[ from ];
		await new Promise( ( r ) => requestAnimationFrame( () => requestAnimationFrame( r ) ) );
		await new Promise( ( r ) => setTimeout( r, 60 ) );
		const mid = read( cur );
		const prevMid = { ...read( prev ), leaving: prev.classList.contains( 'is-leaving' ) };
		await new Promise( ( r ) => setTimeout( r, 1200 ) );
		return { mid, prevMid, end: read( cur ), prevEnd: { ...read( prev ), leaving: prev.classList.contains( 'is-leaving' ) } };
	} );
}

const settled = ( end, at ) => {
	assert.ok( end.active, `${ at }: new headline active` );
	assert.equal( end.opacity, 1, `${ at }: fully visible` );
	assert.match( end.transform, /^(none|matrix\(1, 0, 0, 1, 0, 0\))$/, `${ at }: no transform left` );
	assert.match( end.filter, /^none$/, `${ at }: no filter left` );
	assert.match( end.clip, /^(none|inset\(0px\))$/, `${ at }: not clipped` );
};

// What each animation looks like two frames in.
const MID = {
	default: ( m ) => /matrix\(1, 0, 0, 1, 0, [1-9]/.test( m.transform ), // from below
	down: ( m ) => /matrix\(1, 0, 0, 1, 0, -/.test( m.transform ), // from above
	left: ( m ) => /matrix\(1, 0, 0, 1, [1-9]/.test( m.transform ),
	right: ( m ) => /matrix\(1, 0, 0, 1, -/.test( m.transform ),
	fade: ( m ) => m.opacity < 1 && /^(none|matrix\(1, 0, 0, 1, 0, 0\))$/.test( m.transform ),
	zoom: ( m ) => /^matrix\(0\.[0-9]+, 0, 0, 0\.[0-9]+, 0, 0\)$/.test( m.transform ),
	flip: ( m ) => /^matrix3d\(/.test( m.transform ),
	blur: ( m ) => /blur\([1-9]/.test( m.filter ) || /blur\(0\.[0-9]*[1-9]/.test( m.filter ),
	bounce: ( m ) => /matrix\(1, 0, 0, 1, 0, -/.test( m.transform ),
	wipe: ( m ) => /^inset\(0px [1-9][0-9.]*% 0px 0px\)$/.test( m.clip ) || /^inset\(0px [0-9.]+px 0px 0px\)$/.test( m.clip ),
};

for ( const mode of Object.keys( MID ) ) {
	test( `animation "${ mode }" plays and settles`, async () => {
		seed( mode );
		const p = await home();
		const r = await step( p );
		assert.ok( MID[ mode ]( r.mid ), `${ mode }: mid-transition state ${ JSON.stringify( r.mid ) }` );
		assert.ok( r.prevMid.leaving, `${ mode }: previous headline is leaving` );
		settled( r.end, mode );
		assert.ok( ! r.prevEnd.leaving && ! r.prevEnd.active, `${ mode }: previous headline cleared` );
		assert.equal( r.prevEnd.opacity, 0, `${ mode }: previous headline hidden` );
		await p.context().close();
	} );
}

test( 'animation "none" switches instantly', async () => {
	seed( 'none' );
	const p = await home();
	const r = await step( p );
	settled( r.mid, 'none (two frames in)' );
	await p.context().close();
} );

test( 'reduced motion: every choice switches instantly, no continuous scroll', async () => {
	for ( const mode of [ 'zoom', 'wipe', 'marquee' ] ) {
		seed( mode, 'dot' );
		const p = await home( { reduce: true } );
		assert.equal( await p.locator( '.anp-ticker--marquee' ).count(), 0, `${ mode }: no continuous scroll` );
		const r = await step( p );
		settled( r.mid, `${ mode } reduced (two frames in)` );
		await p.context().close();
	}
} );

for ( const view of [ { width: 1440, height: 900 }, { width: 390, height: 844 } ] ) {
	test( `continuous scroll at ${ view.width }px: moves, loops, pauses, stays accessible`, async () => {
		seed( 'marquee', 'none', 120 );
		const p = await home( { viewport: view } );
		const info = await p.evaluate( () => {
			const t = document.querySelector( '.anp-ticker' );
			const items = [ ...t.querySelectorAll( '.anp-ticker__item' ) ];
			const copies = items.filter( ( i ) => i.getAttribute( 'aria-hidden' ) === 'true' );
			const shown = items.filter( ( i ) => i.getAttribute( 'aria-hidden' ) !== 'true' );
			return {
				marquee: t.classList.contains( 'anp-ticker--marquee' ),
				total: items.length,
				copies: copies.length,
				copiesUnfocusable: copies.every( ( i ) => i.querySelector( 'a' ).getAttribute( 'tabindex' ) === '-1' ),
				shownFocusable: shown.every( ( i ) => ! i.querySelector( 'a' ).hasAttribute( 'tabindex' ) ),
				prevHidden: getComputedStyle( t.querySelector( '[data-anp-ticker-prev]' ) ).display === 'none',
				pauseShown: getComputedStyle( t.querySelector( '[data-anp-ticker-pause]' ) ).display !== 'none',
				duration: parseFloat( t.style.getPropertyValue( '--anp-marquee-duration' ) ),
				half: t.querySelector( '.anp-ticker__list' ).scrollWidth / 2,
				overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
			};
		} );
		assert.ok( info.marquee, 'continuous scroll on' );
		assert.equal( info.copies * 2, info.total, 'one hidden copy of each headline' );
		assert.ok( info.copiesUnfocusable && info.shownFocusable, 'copies hidden from keyboards and screen readers' );
		assert.ok( info.prevHidden && info.pauseShown, 'previous/next hidden, pause shown' );
		assert.ok( Math.abs( info.duration - info.half / 120 ) < 0.5, `duration follows the speed: ${ info.duration }s for ${ info.half }px` );
		assert.ok( info.overflow <= 0, 'no horizontal page scroll' );

		const x = () => p.evaluate( () => new DOMMatrix( getComputedStyle( document.querySelector( '.anp-ticker__list' ) ).transform ).m41 );
		// A pause takes effect from the next frame; allow it to settle and a few pixels of drift.
		const still = async ( why ) => {
			await p.waitForTimeout( 150 );
			const s1 = await x();
			await p.waitForTimeout( 400 );
			const s2 = await x();
			assert.ok( Math.abs( s2 - s1 ) <= 3, `${ why } (${ s1 } → ${ s2 })` );
		};
		await p.mouse.move( 0, view.height - 5 );
		const a = await x();
		await p.waitForTimeout( 500 );
		const b = await x();
		assert.ok( b < a - 20, `moves right to left (${ a } → ${ b })` );

		await p.hover( '.anp-ticker__viewport' );
		await still( 'paused while hovered' );

		await p.click( '[data-anp-ticker-pause]' );
		await p.mouse.move( 0, view.height - 5 );
		await still( 'paused by the pause button' );
		assert.equal( await p.getAttribute( '[data-anp-ticker-pause]', 'aria-pressed' ), 'true' );
		await p.click( '[data-anp-ticker-pause]' );
		await p.mouse.move( 0, view.height - 5 );
		const r1 = await x();
		await p.waitForTimeout( 400 );
		assert.ok( ( await x() ) < r1, 'moves again after resume' );

		// Keyboard focus on a headline pauses it, so it can be read and followed.
		await p.focus( '.anp-ticker__item:not([aria-hidden]) a' );
		await p.keyboard.press( 'Shift+Tab' );
		await p.keyboard.press( 'Tab' );
		await still( 'paused while a headline has keyboard focus' );
		await p.context().close();
	} );
}

test( 'label effects: blinking dot and pulse', async () => {
	seed( 'default', 'dot' );
	let p = await home();
	const dot = await p.evaluate( () => {
		const s = getComputedStyle( document.querySelector( '.anp-ticker__label' ), '::before' );
		return { display: s.display, name: s.animationName, w: s.width };
	} );
	assert.notEqual( dot.display, 'none', 'dot shown' );
	assert.deepEqual( { name: dot.name, w: dot.w }, { name: 'anp-ticker-blink', w: '8px' } );
	await p.context().close();

	seed( 'default', 'pulse' );
	p = await home();
	assert.equal( await p.evaluate( () => getComputedStyle( document.querySelector( '.anp-ticker__label' ) ).animationName ), 'anp-ticker-pulse' );
	assert.equal( await p.evaluate( () => getComputedStyle( document.querySelector( '.anp-ticker__label' ), '::before' ).display ), 'none', 'no dot unless chosen' );
	await p.context().close();
} );
