/**
 * v1.2.3 white page background: every template keeps the same white page in
 * browser light mode, dark mode and Chromium's forced "auto dark" mode, on
 * desktop and phone.
 *
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/background.test.js
 *
 * Forced dark is Chromium's Auto Dark Theme (blink setting
 * forceDarkModeEnabled), run with the dark preference as Chrome does when the
 * user turns on a dark theme. The theme opts out with color-scheme "only light".
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const VIEWS = { desktop: { width: 1440, height: 900 }, phone: { width: 390, height: 844 } };
let normal, forced, pages;

before( async () => {
	normal = await chromium.launch();
	forced = await chromium.launch( { args: [ '--blink-settings=forceDarkModeEnabled=true' ] } );
	pages = { home: '/', search: '/?s=a', '404': '/anp-no-such-page/' };
	const ctx = await normal.newContext();
	const res = await ctx.request.get( BASE + '/wp-json/wp/v2/posts?per_page=1&_fields=link' );
	const posts = res.ok() ? await res.json() : [];
	if ( posts.length ) {
		pages.single = posts[ 0 ].link.replace( /^https?:\/\/[^/]+/, '' );
	}
	const cats = await ctx.request.get( BASE + '/wp-json/wp/v2/categories?orderby=count&order=desc&per_page=1&_fields=link' );
	const cat = cats.ok() ? await cats.json() : [];
	if ( cat.length ) {
		pages.category = cat[ 0 ].link.replace( /^https?:\/\/[^/]+/, '' );
	}
	await ctx.close();
} );
after( async () => {
	await normal.close();
	await forced.close();
} );

/** Share of white and near-black pixels in a full-page screenshot. */
async function paint( p ) {
	const shot = await p.screenshot( { fullPage: true } );
	return p.evaluate( async ( b64 ) => {
		const img = new Image();
		img.src = 'data:image/png;base64,' + b64;
		await img.decode();
		const c = document.createElement( 'canvas' );
		c.width = img.width;
		c.height = img.height;
		const x = c.getContext( '2d' );
		x.drawImage( img, 0, 0 );
		const d = x.getImageData( 0, 0, c.width, c.height ).data;
		let white = 0, dark = 0, n = 0;
		for ( let i = 0; i < d.length; i += 4 * 97 ) {
			n++;
			if ( d[ i ] >= 250 && d[ i + 1 ] >= 250 && d[ i + 2 ] >= 250 ) {
				white++;
			}
			if ( ( d[ i ] + d[ i + 1 ] + d[ i + 2 ] ) / 3 < 40 ) {
				dark++;
			}
		}
		return { white: white / n, dark: dark / n };
	}, shot.toString( 'base64' ) );
}

async function visit( browser, view, scheme, path ) {
	const ctx = await browser.newContext( { viewport: VIEWS[ view ], colorScheme: scheme } );
	const p = await ctx.newPage();
	await p.goto( BASE + path, { waitUntil: 'load' } );
	const css = await p.evaluate( () => {
		const cs = ( e ) => getComputedStyle( e );
		const field = document.querySelector( 'input[type=search], input[type=text]' );
		return {
			html: cs( document.documentElement ).backgroundColor,
			body: cs( document.body ).backgroundColor,
			scheme: cs( document.documentElement ).colorScheme,
			field: field ? cs( field ).colorScheme : 'only light',
			meta: ( document.querySelector( 'meta[name="color-scheme"]' ) || {} ).content || '',
		};
	} );
	const px = await paint( p );
	await ctx.close();
	return { css, px };
}

for ( const view of Object.keys( VIEWS ) ) {
	test( `${ view }: same white page in light, dark and forced-dark mode on every template`, async () => {
		for ( const [ name, path ] of Object.entries( pages ) ) {
			const light = await visit( normal, view, 'light', path );
			const dark = await visit( normal, view, 'dark', path );
			const auto = await visit( forced, view, 'dark', path );
			for ( const [ mode, r ] of Object.entries( { light, dark, auto } ) ) {
				const at = `${ name } (${ mode })`;
				assert.equal( r.css.html, 'rgb(255, 255, 255)', `${ at }: html background` );
				assert.equal( r.css.body, 'rgb(255, 255, 255)', `${ at }: body background` );
				assert.match( r.css.scheme, /only/, `${ at }: color-scheme` );
				assert.match( r.css.scheme, /light/, `${ at }: color-scheme` );
				assert.doesNotMatch( r.css.scheme, /dark/, `${ at }: color-scheme` );
				assert.match( r.css.field, /light/, `${ at }: form fields stay light` );
				assert.equal( r.css.meta, 'only light', `${ at }: meta color-scheme` );
				assert.ok( r.px.white > 0.3, `${ at }: mostly white page, got ${ Math.round( r.px.white * 100 ) }%` );
			}
			for ( const [ mode, r ] of Object.entries( { dark, auto } ) ) {
				assert.ok( Math.abs( r.px.white - light.px.white ) < 0.02, `${ name } (${ mode }): white share ${ r.px.white } differs from light mode ${ light.px.white }` );
				assert.ok( Math.abs( r.px.dark - light.px.dark ) < 0.02, `${ name } (${ mode }): dark share ${ r.px.dark } differs from light mode ${ light.px.dark }` );
			}
		}
		assert.ok( pages.single && pages.category, 'a published post and a category were found' );
	} );
}
