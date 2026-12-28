import { defineConfig, loadEnv } from 'vite';
import tailwindcss from '@tailwindcss/vite';
import { mkdirSync, writeFileSync, rmSync } from 'node:fs';
import { resolve } from 'node:path';

const THEME_PATH = '/wp-content/themes/dream/';
const OUT_DIR = 'dist';
const HOT_FILE = resolve( import.meta.dirname, OUT_DIR, '.vite-dev-server' );
const REPO_ROOT = resolve( import.meta.dirname, '../../..' );

/**
 * Writes dist/.vite-dev-server while `npm run dev` runs, so inc/assets.php
 * knows to load assets from the dev server instead of the build output.
 */
function devServerMarker( port ) {
	return {
		name: 'dream-dev-server-marker',
		apply: 'serve',
		configureServer( server ) {
			server.httpServer?.once( 'listening', () => {
				mkdirSync( resolve( import.meta.dirname, OUT_DIR ), { recursive: true } );
				writeFileSync( HOT_FILE, `http://localhost:${ port }` );
			} );

			const cleanup = () => {
				try {
					rmSync( HOT_FILE, { force: true } );
				} catch {
					/* nothing to clean up */
				}
			};

			process.on( 'exit', cleanup );
			process.on( 'SIGINT', () => {
				cleanup();
				process.exit( 0 );
			} );
			process.on( 'SIGTERM', () => {
				cleanup();
				process.exit( 0 );
			} );
		},
	};
}

/**
 * The dev server's port, from VITE_PORT in the repo's .env. No fallback: a
 * default could be another project's dev server.
 */
function devPort( mode ) {
	const port = Number( loadEnv( mode, REPO_ROOT, 'VITE_' ).VITE_PORT );
	if ( ! port ) {
		throw new Error( 'VITE_PORT is not set in .env - run `make env` from the repo root.' );
	}
	return port;
}

export default defineConfig( ( { command, mode } ) => {
	// Only the dev server needs a port; a production build works without .env.
	const port = command === 'serve' ? devPort( mode ) : undefined;

	return {
		// inc/assets.php asks the dev server for files from the theme root.
		base: command === 'serve' ? '/' : `${ THEME_PATH }${ OUT_DIR }/`,
		plugins: [ tailwindcss(), devServerMarker( port ) ],
		build: {
			outDir: OUT_DIR,
			emptyOutDir: true,
			manifest: true,
			sourcemap: false,
			rollupOptions: {
				input: {
					main: resolve( import.meta.dirname, 'src/js/main.js' ),
					style: resolve( import.meta.dirname, 'src/css/main.css' ),
					'fonts-en': resolve( import.meta.dirname, 'src/css/fonts-en.css' ),
					'fonts-ar': resolve( import.meta.dirname, 'src/css/fonts-ar.css' ),
				},
				output: {
					// Fonts keep their original, unhashed names so inc/i18n.php can
					// emit a <link rel="preload"> for a path it knows ahead of time.
					// Everything else stays content-hashed.
					assetFileNames( info ) {
						if ( /\.(woff2?|ttf|otf|eot)$/i.test( info.names?.[ 0 ] ?? info.name ?? '' ) ) {
							return 'fonts/[name][extname]';
						}
						return 'assets/[name]-[hash][extname]';
					},
				},
			},
		},
		server: {
			host: 'localhost',
			port,
			strictPort: true,
			// Only the local site may load from the dev server.
			cors: { origin: /^https?:\/\/localhost(:\d+)?$/ },
			origin: `http://localhost:${ port }`,
		},
	};
} );
