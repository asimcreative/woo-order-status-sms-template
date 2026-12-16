<?php
/**
 * Every class file parses and its class name matches the PSR-4 path, so the
 * plugin's own autoloader can find it.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ClassLoadTest extends TestCase {

	public function test_every_class_autoloads() {
		$src   = str_replace( '\\', '/', dirname( __DIR__, 2 ) ) . '/src/';
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $src, \FilesystemIterator::SKIP_DOTS ) );
		$count = 0;
		foreach ( $files as $file ) {
			if ( 'php' !== $file->getExtension() ) {
				continue;
			}
			$path     = str_replace( '\\', '/', $file->getPathname() );
			$relative = str_replace( '/', '\\', substr( $path, strlen( $src ) ) );
			$class    = 'AsimSaleem\\WooOrderStatusSms\\' . substr( $relative, 0, -4 );
			$this->assertTrue( class_exists( $class ), $class );
			++$count;
		}
		$this->assertGreaterThanOrEqual( 12, $count );
	}

	public function test_main_file_header() {
		$main = file_get_contents( dirname( __DIR__, 2 ) . '/woo-order-status-sms-template.php' );
		$this->assertMatchesRegularExpression( '/Requires at least:\s+6\.6/', $main );
		$this->assertMatchesRegularExpression( '/Requires PHP:\s+7\.4/', $main );
		$this->assertMatchesRegularExpression( '/License:\s+GPL-2\.0-or-later/', $main );
		$this->assertStringContainsString( "declare_compatibility( 'custom_order_tables', WOSST_FILE, true )", $main );
	}
}
