<?php
/**
 * Plugin Name:       Splet99 Pages
 * Plugin URI:        https://github.com/ziga32/splet99-pages-plugin
 * Description:       Orodja Splet99 za spletne strani, ki jih vzdržujemo.
 * Version:           0.9.8
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Splet99 d.o.o.
 * Author URI:        https://splet99.net
 * Text Domain:       splet99-pages
 * Update URI:        https://github.com/ziga32/splet99-pages-plugin
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// A second copy of the plugin (e.g. a leftover folder) is already loaded: loading this one would redeclare its classes.
// Closures, not functions, below: PHP declares top-level functions before this return runs.
if ( defined( 'SPLET99_PAGES_VERSION' ) ) {
	return;
}

define( 'SPLET99_PAGES_VERSION', '0.9.8' );
define( 'SPLET99_PAGES_FILE', __FILE__ );
define( 'SPLET99_PAGES_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPLET99_PAGES_URL', plugin_dir_url( __FILE__ ) );

// Self-contained, loaded first so integrity_report() works even when the rest of the plugin can't load.
if ( is_readable( SPLET99_PAGES_DIR . 'includes/integrity.php' ) ) {
	require_once SPLET99_PAGES_DIR . 'includes/integrity.php';
}

// Every file and class is checked before anything is hooked, so a damaged or mixed install
// switches the plugin off with a notice instead of taking the whole site down.
$splet99_pages_boot = function () {
	$classes = array(
		'Plugin'   => 'class-plugin.php',
		'Settings' => 'class-settings.php',
		'Branding' => 'class-branding.php',
		'Updater'  => 'class-updater.php',
		'Columns'  => 'class-columns.php',
		'Images'   => 'class-images.php',
	);

	foreach ( $classes as $class => $file ) {
		if ( ! is_readable( SPLET99_PAGES_DIR . 'includes/' . $file ) ) {
			throw new \RuntimeException( 'missing includes/' . $file );
		}

		// Already declared by another copy: requiring this file would be a fatal error try/catch can't stop.
		if ( class_exists( 'Splet99\\Pages\\' . $class, false ) ) {
			throw new \RuntimeException( 'class ' . $class . ' is already loaded from ' . ( new \ReflectionClass( 'Splet99\\Pages\\' . $class ) )->getFileName() );
		}
	}

	foreach ( $classes as $class => $file ) {
		require_once SPLET99_PAGES_DIR . 'includes/' . $file;

		if ( ! class_exists( 'Splet99\\Pages\\' . $class, false ) || ! method_exists( 'Splet99\\Pages\\' . $class, 'init' ) ) {
			throw new \RuntimeException( 'includes/' . $file . ' does not define ' . $class . '::init()' );
		}
	}

	foreach ( array( array( 'Plugin', 'is_owner' ) ) as $method ) {
		if ( ! method_exists( 'Splet99\\Pages\\' . $method[0], $method[1] ) ) {
			throw new \RuntimeException( 'missing ' . $method[0] . '::' . $method[1] . '()' );
		}
	}

	if ( method_exists( \Splet99\Pages\Plugin::class, 'activate' ) ) {
		register_activation_hook( SPLET99_PAGES_FILE, array( \Splet99\Pages\Plugin::class, 'activate' ) );
	}

	\Splet99\Pages\Plugin::init();
	\Splet99\Pages\Branding::init();
	\Splet99\Pages\Columns::init();
	\Splet99\Pages\Images::init();
	\Splet99\Pages\Updater::init( SPLET99_PAGES_FILE, SPLET99_PAGES_VERSION );
};

$splet99_pages_broken = function ( $reason ) {
	// One log line per hour at most, not one per request.
	if ( ! get_transient( 'splet99_pages_broken_logged' ) ) {
		set_transient( 'splet99_pages_broken_logged', 1, HOUR_IN_SECONDS );
		error_log( 'Splet99 Pages ' . SPLET99_PAGES_VERSION . ': installation is damaged, plugin not loaded: ' . $reason ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}

	add_action(
		'admin_notices',
		function () {
			if ( current_user_can( 'manage_options' ) ) {
				echo '<div class="notice notice-error"><p><strong>Splet99 Pages:</strong> namestitev je poškodovana, zato se vtičnik ni naložil. Ponovno ga namesti iz zipa.</p></div>';
			}
		}
	);
};

try {
	$splet99_pages_boot();
} catch ( \Throwable $e ) {
	$splet99_pages_broken( $e->getMessage() . ' (' . basename( $e->getFile() ) . ':' . $e->getLine() . ')' );
}

unset( $splet99_pages_boot, $splet99_pages_broken );
