/**
 * v1.2.0 article sidebar in a real browser: layout on desktop, tablet and
 * phone, search, video card, links, ads, sticky behaviour and the Customizer
 * sidebar settings.
 *
 * Needs the full sidebar fixture and the offline YouTube oEmbed stand-in:
 *   cp tests/seed/mu-anp-test-oembed.php wp-content/mu-plugins/
 *   wp eval-file tests/seed/seed-sidebar.php full
 *   ANP_BASE_URL=http://localhost:8890 node --test tests/e2e/sidebar.test.js
 *   wp eval-file tests/seed/seed-sidebar.php off
 */
'use strict';

const { test, before, after } = require( 'node:test' );
const assert = require( 'node:assert/strict' );
const { chromium } = require( 'playwright' );

const BASE = process.env.ANP_BASE_URL || 'http://localhost:8890';
let browser, article;

async function page( width, height = 900 ) {
	const p = await browser.newPage( { viewport: { width, height } } );
	p.errors = [];
	p.on( 'pageerror', ( e ) => p.errors.push( e.message ) );
	await p.goto( article, { waitUntil: 'load' } );
	return p;
}

function boxes( p ) {
	return p.evaluate( () => {
		const r = ( el ) => {
			const b = el.getBoundingClientRect();
			return { x: b.left, y: b.top + window.scrollY, w: b.width, h: b.height, right: b.right, bottom: b.bottom + window.scrollY };
		};
		const aside = document.querySelector( '.anp-sidebar' );
		return {
			aside: r( aside ),
			article: r( document.querySelector( '.anp-article' ) ),
			items: [ ...aside.children ].filter( ( e ) => e.offsetParent ).map( ( e ) => ( { id: e.id || e.className, ...r( e ) } ) ),
			overflow: document.documentElement.scrollWidth - window.innerWidth,
		};
	} );
}

before( async () => {
	browser = await chromium.launch();
	const p = await browser.newPage();
	// The newest article in the fixtures.
	await p.goto( BASE + '/' );
	article = await p.evaluate( () => {
		const a = [ ...document.querySelectorAll( 'a[href]' ) ].find( ( l ) => /\/\d{4}\/|%e0%a4/.test( l.href ) && ! /category|tag|author|page/.test( l.href ) );
		return a ? a.href : '';
	} );
	await p.close();
	assert.ok( article, 'an article link on the homepage' );
} );

after( async () => browser.close() );

test( 'desktop: sidebar beside the article, aligned, consistent cards, no overflow', async () => {
	const p = await page( 1440 );
	const b = await boxes( p );
	assert.ok( Math.abs( b.aside.w - 320 ) < 1, 'sidebar width ' + b.aside.w );
	assert.ok( b.aside.x >= b.article.right + 24, 'gap between article and sidebar' );
	assert.ok( Math.abs( b.aside.y - b.article.y ) < 4, 'sidebar top aligned with the article' );
	assert.equal( b.overflow, 0 );
	assert.ok( b.items.length >= 10, 'all fixture widgets visible: ' + b.items.length );
	for ( const it of b.items ) {
		assert.ok( it.x >= b.aside.x - 0.5 && it.right <= b.aside.right + 0.5, it.id + ' stays inside the sidebar' );
	}
	const gaps = b.items.slice( 1 ).map( ( it, i ) => Math.round( it.y - b.items[ i ].bottom ) );
	assert.ok( gaps.every( ( g ) => g === gaps[ 0 ] ), 'equal spacing between widgets: ' + gaps.join( ',' ) );

	// One heading style for classic titles, block headings and the search label.
	const heads = await p.evaluate( () => [ ...document.querySelectorAll( '.anp-sidebar .anp-widget__title, .anp-sidebar .anp-widget > .wp-block-group > .wp-block-heading:first-child, .anp-sidebar .wp-block-search__label' ) ].map( ( h ) => {
		const s = getComputedStyle( h );
		return [ s.fontSize, s.fontWeight, s.color, s.borderBottomWidth, getComputedStyle( h, '::before' ).backgroundColor ].join( '|' );
	} ) );
	assert.ok( heads.length >= 6, 'headings found: ' + heads.length );
	assert.equal( new Set( heads ).size, 1, 'identical heading styles: ' + [ ...new Set( heads ) ].join( ' / ' ) );
	assert.deepEqual( p.errors, [] );
	await p.close();
} );

test( 'search: aligned field and button, visible focus, real WordPress search', async () => {
	const p = await page( 1440 );
	const sizes = await p.evaluate( () => {
		const w = document.querySelector( '.anp-sidebar .wp-block-search__inside-wrapper' );
		const i = w.querySelector( 'input' ).getBoundingClientRect();
		const btn = w.querySelector( 'button' ).getBoundingClientRect();
		return { wrap: w.getBoundingClientRect().height, input: i.height, button: btn.height, top: Math.abs( i.top - btn.top ), placeholder: w.querySelector( 'input' ).placeholder, right: Math.abs( btn.right - w.getBoundingClientRect().right ) };
	} );
	assert.ok( Math.abs( sizes.wrap - 44 ) <= 1, 'field height ' + sizes.wrap );
	assert.ok( Math.abs( sizes.input - sizes.button ) <= 1 && sizes.top <= 1, 'input and button share one line' );
	assert.ok( sizes.right <= 1, 'button attached to the field' );
	assert.equal( sizes.placeholder, 'समाचार खोजें…' );
	const input = p.locator( '.anp-sidebar .wp-block-search__input' );
	await input.focus();
	const ring = await p.evaluate( () => getComputedStyle( document.querySelector( '.anp-sidebar .wp-block-search__inside-wrapper' ) ).boxShadow );
	assert.notEqual( ring, 'none', 'focus ring' );
	await input.fill( 'दीपोत्सव' );
	await Promise.all( [ p.waitForNavigation(), input.press( 'Enter' ) ] );
	assert.match( decodeURIComponent( p.url() ), /[?&]s=दीपोत्सव/ );
	assert.ok( await p.locator( 'body.search' ).count(), 'WordPress search results page' );
	await p.close();
} );

test( 'video card: complete 16:9 frame, centred play button, plays only on click', async () => {
	const p = await page( 1440 );
	const cards = p.locator( '.anp-sidebar .anp-card--video' );
	assert.ok( ( await cards.count() ) >= 2, 'theme widget and YouTube embed both shown as cards' );
	const geo = await p.evaluate( () => [ ...document.querySelectorAll( '.anp-sidebar .anp-card--video .anp-player' ) ].map( ( pl ) => {
		const b = pl.getBoundingClientRect();
		const btn = pl.querySelector( '.anp-player__play' ).getBoundingClientRect();
		const img = pl.querySelector( 'img' );
		return { ratio: b.width / b.height, dx: Math.abs( btn.left + btn.width / 2 - ( b.left + b.width / 2 ) ), dy: Math.abs( btn.top + btn.height / 2 - ( b.top + b.height / 2 ) ), fit: getComputedStyle( img ).objectFit, frame: img.classList.contains( 'anp-img--yt-frame' ), title: !! pl.closest( '.anp-card' ).querySelector( '.anp-card__title a' ) };
	} ) );
	for ( const g of geo ) {
		assert.ok( Math.abs( g.ratio - 16 / 9 ) < 0.02, 'player ratio ' + g.ratio );
		assert.ok( g.dx < 1.5 && g.dy < 1.5, 'play button centred' );
		assert.ok( g.title, 'video title link' );
		// A YouTube hqdefault thumbnail is a 16:9 frame between black bars: cover in 16:9 removes only the bars.
		assert.ok( g.frame ? 'cover' === g.fit : true );
	}
	assert.equal( await p.locator( '.anp-sidebar iframe[src*="youtube-nocookie"]' ).count(), 0, 'no player before the click' );
	assert.equal( await p.locator( '.anp-sidebar video[autoplay]' ).count(), 0 );
	await cards.nth( 1 ).locator( 'button[data-anp-play]' ).click();
	assert.equal( await cards.nth( 1 ).locator( 'iframe[src*="youtube-nocookie.com/embed/TESTsidebar"]' ).count(), 1, 'player loaded on click' );
	await cards.nth( 1 ).locator( 'button[data-anp-play]' ).click( { force: true } ).catch( () => {} );
	assert.equal( await cards.nth( 1 ).locator( 'iframe' ).count(), 1, 'a second click does not add another player' );
	await p.close();
} );

test( 'links: chevron list, configured URLs that open', async () => {
	const p = await page( 1440 );
	const links = await p.$$eval( '.anp-sidebar .widget_nav_menu a', ( as ) => as.map( ( a ) => [ a.textContent.trim(), a.href, getComputedStyle( a, '::before' ).borderTopStyle ] ) );
	assert.deepEqual( links.map( ( l ) => l[ 0 ] ), [ 'होम', 'हमारे बारे में', 'गोपनीयता नीति', 'वेब स्टोरीज़', 'संपर्क करें' ] );
	assert.ok( links.every( ( l ) => 'solid' === l[ 2 ] ), 'directional icon on every link' );
	await Promise.all( [ p.waitForNavigation(), p.click( '.anp-sidebar .widget_nav_menu a >> text=हमारे बारे में' ) ] );
	assert.ok( p.url().includes( '/about-us/' ) );
	assert.ok( await p.locator( 'body.page' ).count() );
	await p.close();
} );

test( 'ads: never wider than the sidebar, tall ads capped', async () => {
	for ( const [ w, cap ] of [ [ 1440, 600 ], [ 390, 0.6 * 900 ] ] ) {
		const p = await page( w );
		const r = await p.evaluate( () => {
			const a = document.querySelector( '.anp-sidebar' ).getBoundingClientRect();
			return [ ...document.querySelectorAll( '.anp-sidebar .anp-ad img, .anp-sidebar .wp-block-image img' ) ].map( ( i ) => {
				const b = i.getBoundingClientRect();
				return { w: b.width, h: b.height, inside: b.left >= a.left - 0.5 && b.right <= a.right + 0.5, ratio: b.width / b.height, natural: i.naturalWidth / i.naturalHeight };
			} );
		} );
		assert.ok( r.length >= 2 );
		for ( const i of r ) {
			assert.ok( i.inside, 'ad inside the sidebar at ' + w );
			assert.ok( i.h <= cap + 1, 'ad height ' + i.h + ' at ' + w );
			assert.ok( Math.abs( i.ratio - i.natural ) < 0.02, 'ad not distorted' );
		}
		await p.close();
	}
} );

test( 'tablet: after the article in two balanced columns', async () => {
	const p = await page( 820 );
	const b = await boxes( p );
	assert.ok( b.aside.y >= b.article.bottom, 'sidebar after the article' );
	const xs = new Set( b.items.filter( ( i ) => ! /anp-ad/.test( i.id ) ).map( ( i ) => Math.round( i.x ) ) );
	assert.equal( xs.size, 2, 'two columns' );
	assert.equal( b.overflow, 0 );
	await p.close();
} );

test( 'phone: one full-width column after the article, no overflow', async () => {
	const p = await page( 390 );
	const b = await boxes( p );
	assert.ok( b.aside.y >= b.article.bottom, 'sidebar after the article' );
	for ( const it of b.items ) {
		assert.ok( Math.abs( it.w - b.aside.w ) < 1, it.id + ' uses the full width' );
	}
	assert.equal( b.overflow, 0 );
	const search = await p.evaluate( () => parseFloat( getComputedStyle( document.querySelector( '.anp-sidebar .wp-block-search__input' ) ).fontSize ) );
	assert.ok( search >= 16, 'no zoom on focus (16px input)' );
	await p.close();
} );

test( 'sticky: a tall sidebar sticks by its bottom, a short one below the top (v1.2.2)', async () => {
	const p = await page( 1440 );
	const tall = await p.evaluate( () => {
		const a = document.querySelector( '.anp-sidebar' );
		return [ a.classList.contains( 'anp-sidebar--tall' ), getComputedStyle( a ).position, parseFloat( getComputedStyle( a ).top ), a.offsetHeight, innerHeight ];
	} );
	assert.equal( tall[ 0 ], true );
	assert.equal( tall[ 1 ], 'sticky', 'a tall sidebar stays sticky' );
	assert.ok( Math.abs( tall[ 2 ] - ( tall[ 4 ] - tall[ 3 ] - 16 ) ) <= 1, 'its bottom stays 16px above the screen edge' );
	await p.evaluate( () => [ ...document.querySelectorAll( '.anp-sidebar > *' ) ].slice( 2 ).forEach( ( e ) => e.remove() ) );
	await p.waitForTimeout( 200 );
	const short = await p.evaluate( () => {
		const a = document.querySelector( '.anp-sidebar' );
		return [ a.classList.contains( 'anp-sidebar--tall' ), getComputedStyle( a ).position, getComputedStyle( a ).top ];
	} );
	assert.deepEqual( short, [ false, 'sticky', '16px' ], 'a short sidebar stays 16px below the top' );
	await p.close();
} );

test( 'Customizer: sidebar settings preview live and leave values unchanged until published', async () => {
	const ctx = await browser.newContext( { viewport: { width: 1440, height: 1000 } } );
	const p = await ctx.newPage();
	await p.goto( BASE + '/wp-login.php' );
	await p.fill( '#user_login', process.env.ANP_ADMIN_USER || 'admin' );
	await p.fill( '#user_pass', process.env.ANP_ADMIN_PASS || 'admin' );
	await Promise.all( [ p.waitForNavigation(), p.click( '#wp-submit' ) ] );
	await p.goto( BASE + '/wp-admin/customize.php?url=' + encodeURIComponent( article ) + '&autofocus[section]=anp_sidebar_widgets', { waitUntil: 'networkidle' } );
	await p.waitForFunction( () => window.wp && wp.customize && wp.customize( 'advercio_np_appearance[widget_accent]' ) );
	const ids = await p.evaluate( () => [ 'sidebar_style', 'sidebar_small', 'sidebar_sticky', 'sidebar_sticky_gap', 'sidebar_bg', 'sidebar_youtube', 'widget_bg', 'widget_title_color', 'widget_text_color', 'widget_link_color', 'widget_border', 'widget_spacing', 'widget_padding', 'widget_radius', 'widget_title_style' ].filter( ( k ) => ! wp.customize.control( 'anp_ctl_' + k ) ) );
	assert.deepEqual( ids, [], 'all sidebar controls registered' );
	await p.waitForTimeout( 1500 );
	await p.evaluate( () => wp.customize( 'advercio_np_appearance[widget_accent]' ).set( '#a51d16' ) );
	const frame = () => p.frames().find( ( f ) => f.url().includes( 'customize_changeset_uuid' ) );
	let accent = '';
	for ( let i = 0; i < 40 && 'rgb(165, 29, 22)' !== accent; i++ ) {
		await p.waitForTimeout( 250 );
		accent = await frame().evaluate( () => getComputedStyle( document.querySelector( '.anp-sidebar .wp-block-search__label' ), '::before' ).backgroundColor ).catch( () => '' );
	}
	assert.equal( accent, 'rgb(165, 29, 22)', 'accent previewed without reload' );
	const live = await browser.newPage();
	await live.goto( article );
	const published = await live.evaluate( () => getComputedStyle( document.querySelector( '.anp-sidebar .wp-block-search__label' ), '::before' ).backgroundColor );
	assert.notEqual( published, 'rgb(165, 29, 22)', 'visitors still see the saved design' );
	await live.close();
	await ctx.close();
} );
