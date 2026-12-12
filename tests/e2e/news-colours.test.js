/**
 * v1.2.5: the headline colour no longer changes the points listed under a lead
 * story (bullet headlines); they have their own colour and marker colour. The
 * space around complete Facebook images can be white or plain dark instead of
 * the blurred copy of the image.
 *
 * Staging only. Needs the social fixtures (a Facebook item in Vishesh) and
 * changes the appearance values through WP-CLI, restoring them at the end:
 *   wp eval-file tests/seed/seed-social.php
 *   ANP_WP="wp --path=/path/to/site" ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/news-colours.test.js
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { execSync } = require( 'node:child_process' );
const path = require( 'node:path' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
const WP = process.env.ANP_WP;
const SEED = path.join( __dirname, '..', 'seed', 'seed-appearance.php' );
const TEXT = 'rgb(23, 33, 43)'; // --anp-text #17212B
const SAFFRON = 'rgb(237, 112, 21)';
let browser;

function seed( ...pairs ) {
	execSync( `${ WP } eval-file ${ SEED } ${ pairs.join( ' ' ) }`, { stdio: 'pipe' } );
}

before( async () => {
	assert.ok( WP, 'set ANP_WP to the WP-CLI command for the staging site' );
	browser = await chromium.launch();
} );
after( async () => {
	seed( 'off' );
	await browser.close();
} );

async function home( width = 1440 ) {
	const ctx = await browser.newContext( { viewport: { width, height: 900 } } );
	const p = await ctx.newPage();
	await p.goto( BASE + '/?anp_c=' + Date.now(), { waitUntil: 'load' } );
	return p;
}

/** Colours of lead/row headlines, bullet headlines and bullet markers. */
function colours( p ) {
	return p.evaluate( () => {
		const c = ( el ) => getComputedStyle( el ).color;
		const bullets = [ ...document.querySelectorAll( '.anp-card--bullet .anp-card__title' ) ];
		const others = [ ...document.querySelectorAll( '.anp-card--lead .anp-card__title, .anp-card--row .anp-card__title, .anp-card--grid .anp-card__title' ) ];
		const markers = [ ...document.querySelectorAll( '.anp-card--bullet' ) ].map( ( el ) => getComputedStyle( el, '::before' ).backgroundColor );
		return {
			bullets: [ ...new Set( bullets.map( c ) ) ],
			others: [ ...new Set( others.map( c ) ) ],
			markers: [ ...new Set( markers ) ],
			count: bullets.length,
		};
	} );
}

test( 'theme default: headlines and points dark, saffron markers', async () => {
	seed();
	const p = await home();
	const r = await colours( p );
	assert.ok( r.count > 0, 'homepage has bullet headlines' );
	assert.deepEqual( r.bullets, [ TEXT ] );
	assert.deepEqual( r.others, [ TEXT ] );
	assert.deepEqual( r.markers, [ SAFFRON ] );
	await p.context().close();
} );

test( 'a headline colour leaves the points dark (desktop and phone)', async () => {
	seed( 'color_heading=#1E4FA3' );
	for ( const width of [ 1440, 390 ] ) {
		const p = await home( width );
		const r = await colours( p );
		assert.deepEqual( r.others, [ 'rgb(30, 79, 163)' ], `${ width }: headlines blue` );
		assert.deepEqual( r.bullets, [ TEXT ], `${ width }: points stay dark` );
		await p.context().close();
	}
} );

test( 'points and markers take their own colours, with or without a headline colour', async () => {
	for ( const pairs of [ [ 'color_heading=#1E4FA3', 'color_bullet_title=#A51D16', 'color_bullet_marker=#138808' ], [ 'color_bullet_title=#A51D16', 'color_bullet_marker=#138808' ] ] ) {
		seed( ...pairs );
		const p = await home();
		const r = await colours( p );
		assert.deepEqual( r.bullets, [ 'rgb(165, 29, 22)' ], `${ pairs.join( ' ' ) }: points red` );
		assert.deepEqual( r.markers, [ 'rgb(19, 136, 8)' ], `${ pairs.join( ' ' ) }: markers green` );
		assert.deepEqual( r.others, [ pairs[ 0 ].startsWith( 'color_heading' ) ? 'rgb(30, 79, 163)' : TEXT ], `${ pairs.join( ' ' ) }: headlines` );
		await p.context().close();
	}
} );

test( 'space around Facebook images: blurred (default), white, plain dark', async () => {
	const read = ( p ) => p.evaluate( () => {
		const box = document.querySelector( '.anp-card__media--contain' );
		const back = box && box.querySelector( '.anp-img--backdrop' );
		const img = box && box.querySelector( '.anp-img:not(.anp-img--backdrop)' );
		return box ? {
			bg: getComputedStyle( box ).backgroundColor,
			backdrop: back ? getComputedStyle( back ).display : 'none',
			fit: img ? getComputedStyle( img ).objectFit : '',
		} : null;
	} );
	const expect = {
		'': { bg: 'rgb(38, 49, 61)', backdrop: 'block', fit: 'contain' },
		white: { bg: 'rgb(255, 255, 255)', backdrop: 'none', fit: 'contain' },
		dark: { bg: 'rgb(38, 49, 61)', backdrop: 'none', fit: 'contain' },
	};
	for ( const [ value, want ] of Object.entries( expect ) ) {
		seed( ...( value ? [ 'special_backdrop=' + value ] : [] ) );
		const p = await home();
		const r = await read( p );
		assert.ok( r, 'a complete-media Facebook card is on the homepage (run tests/seed/seed-social.php)' );
		assert.deepEqual( r, want, `special_backdrop=${ value || '(default)' }` );
		await p.context().close();
	}
} );
