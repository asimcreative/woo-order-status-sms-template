<?php
/**
 * Checks that uninstall.php removes every option declared in Settings.
 *
 * uninstall.php declares a function, so each test runs in its own process.
 *
 * @package AsimSaleem\WooOrderStatusSms
 */

namespace AsimSaleem\WooOrderStatusSms\Tests\Unit;

use AsimSaleem\WooOrderStatusSms\Settings;
use PHPUnit\Framework\TestCase;

final class UninstallTest extends TestCase {

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_single_site_removes_all_options() {
		$this->load_stubs();
		$GLOBALS['wosst_test_multisite'] = false;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$expected = array();
		foreach ( array_keys( Settings::option_defaults() ) as $option ) {
			$expected[] = '0:' . $option;
		}
		$this->assertEqualsCanonicalizing( $expected, $GLOBALS['wosst_test_deleted_options'] );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_multisite_cleans_every_site() {
		$this->load_stubs();
		$GLOBALS['wosst_test_multisite'] = true;
		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$count = count( Settings::option_defaults() );
		$this->assertCount( 2 * $count, $GLOBALS['wosst_test_deleted_options'] );
		$this->assertContains( '2:' . Settings::TEMPLATES, $GLOBALS['wosst_test_deleted_options'] );
		$this->assertContains( '1:' . Settings::LOG_NOTES, $GLOBALS['wosst_test_deleted_options'] );
	}

	private function load_stubs() {
		if ( ! defined( 'ABSPATH' ) ) {
			define( 'ABSPATH', dirname( __DIR__ ) . '/' );
		}
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'woo-order-status-sms-template/woo-order-status-sms-template.php' );
		}
		require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';
		require_once dirname( __DIR__ ) . '/stubs/uninstall-stubs.php';
		$GLOBALS['wosst_test_deleted_options'] = array();
	}
}
