// Browser test of the public calendar, served by demo/serve.mjs.
// Uses the installed Chrome; set CHROME_PATH for another Chromium.
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import { after, before, describe, test } from 'node:test';
import { chromium } from 'playwright-core';

const port = 8089;
const url = `http://localhost:${ port }/`;
let server, browser;

before( async () => {
	server = spawn( 'node', [ 'demo/serve.mjs', String( port ) ], { stdio: [ 'ignore', 'pipe', 'inherit' ] } );
	await once( server.stdout, 'data' );
	const executablePath = process.env.CHROME_PATH;
	browser = await chromium.launch( executablePath ? { executablePath } : { channel: 'chrome' } );
} );

after( async () => {
	await browser?.close();
	server?.kill();
} );

async function open( setup ) {
	const page = await browser.newPage();
	const errors = [];
	page.on( 'pageerror', e => errors.push( e.message ) );
	page.on( 'console', m => {
		if ( m.type() === 'error' && ! m.location().url.endsWith( '/favicon.ico' ) ) {
			errors.push( m.text() );
		}
	} );
	await setup?.( page );
	await page.goto( url, { waitUntil: 'networkidle' } );
	const list = page.locator( '#rotaract-appointments-0' );
	const month = page.locator( '#rotaract-appointments-1' );
	return { page, errors, list, month };
}

describe( 'calendar', () => {
	test( 'list view expands an event', async () => {
		const { page, errors, list } = await open();
		await list.locator( '.appointment-inner' ).first().click();
		assert.equal( await page.locator( '.show' ).count(), 1 );
		assert.deepEqual( errors, [] );
	} );

	test( 'month view opens a dialog', async () => {
		const { page, errors, month } = await open();
		await month.getByText( 'Clubmeeting' ).first().click();
		assert.match( await page.locator( 'dialog[open]' ).innerText(), /Clubmeeting/ );
		assert.deepEqual( errors, [] );
	} );

	test( 'calendar picker hides a source', async () => {
		const { page, errors, list } = await open();
		await list.locator( '.pos-relative' ).click();
		await page.locator( '.calendar-picker button', { hasText: 'RAC Musterstadt' } ).click();
		await list.getByText( 'Clubmeeting' ).first().waitFor( { state: 'detached' } );
		assert.deepEqual( errors, [] );
	} );

	test( 'feed content cannot run script', async () => {
		const attack = '<img src="data:," onerror="window.pwned=1">';
		const event = {
			title: `Hostile ${ attack }`,
			start: new Date().toLocaleDateString( 'sv' ),
			allDay: true,
			url: 'javascript:window.pwned=1',
			extendedProps: {
				owner: [ attack ],
				location: 'https://example.org/"onmouseover="window.pwned=1',
				description: `${ attack } [link](javascript:window.pwned=1)`,
			},
		};
		const { page, month } = await open( p => p.route( /Musterstadt\.json/, route => route.fulfill( { json: [ event ] } ) ) );
		await month.getByText( 'Hostile' ).first().click();

		assert.ok( await page.getByText( 'Hostile' ).count() > 0 );
		assert.equal( await page.locator( '[onerror], [onmouseover], a[href^="javascript:"]' ).count(), 0 );
		assert.equal( await page.evaluate( () => window.pwned ), undefined );
	} );
} );
