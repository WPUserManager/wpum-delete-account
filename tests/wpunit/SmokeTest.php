<?php
/**
 * Smoke tests: the addon loads, starts on WPUM's hook and its version is consistent.
 */
class SmokeTest extends AddonTestCase {

	public function test_wpum_is_active() {
		$this->assertTrue( function_exists( 'WPUM' ) );
	}

	public function test_addon_class_and_global_function_exist() {
		$this->assertTrue( class_exists( 'WPUM_Delete_Account' ) );
		$this->assertSame( WPUMDA(), WPUM_Delete_Account::instance() );
	}

	public function test_constants_are_defined() {
		$this->assertTrue( defined( 'WPUMDA_VERSION' ) );
		$this->assertDirectoryExists( WPUMDA_PLUGIN_DIR );
		$this->assertFileExists( WPUMDA_PLUGIN_FILE );
		$this->assertSame( 'wpum-delete-account/wpum-delete-account.php', WPUMDA_SLUG );
		$this->assertStringEndsWith( '/wpum-delete-account/', WPUMDA_PLUGIN_URL );
	}

	public function test_addon_starts_on_wpums_hook() {
		$this->assertSame( 10, has_action( 'after_wpum_init', array( WPUMDA(), 'init' ) ) );
	}

	/**
	 * Every place the version lives must agree, or sites see the update over and over.
	 */
	public function test_version_is_the_same_everywhere() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$header = get_plugin_data( WPUMDA_PLUGIN_FILE, false, false );
		$this->assertSame( $header['Version'], WPUMDA_VERSION, 'Plugin header vs $version property' );

		$readme = get_file_data( WPUMDA_PLUGIN_DIR . 'readme.txt', array( 'stable' => 'Stable tag' ) );
		$this->assertSame( WPUMDA_VERSION, $readme['stable'], 'readme.txt Stable tag' );

		$package = json_decode( file_get_contents( WPUMDA_PLUGIN_DIR . 'package.json' ), true ); // phpcs:ignore
		$this->assertSame( WPUMDA_VERSION, $package['version'], 'package.json version' );
		$this->assertSame( 'wpum-delete-account', $package['name'], 'package.json name names the release zip' );
	}

	public function test_release_json_deploys_to_the_addons_edd_download() {
		$release = json_decode( file_get_contents( WPUMDA_PLUGIN_DIR . 'release.json' ), true ); // phpcs:ignore

		$this->assertSame( 25531, $release['edd_download_id'] );
		$this->assertSame( 'wpum-delete-account.php', $release['main_file'] );
		$this->assertTrue( $release['channels']['edd'] );
		$this->assertFalse( $release['channels']['wordpress_org'] );
	}

	/**
	 * Deploy runs this pattern over the main file, and fails the release if it finds nothing.
	 */
	public function test_release_json_version_check_finds_the_version() {
		$release = json_decode( file_get_contents( WPUMDA_PLUGIN_DIR . 'release.json' ), true ); // phpcs:ignore
		$check   = $release['version_checks'][0];

		$this->assertSame( 1, preg_match( '/' . $check['pattern'] . '/', file_get_contents( WPUMDA_PLUGIN_DIR . $check['file'] ), $matches ) ); // phpcs:ignore
		$this->assertSame( WPUMDA_VERSION, $matches[1] );
	}

	public function test_the_pot_file_ships_with_the_addon() {
		$this->assertFileExists( WPUMDA_PLUGIN_DIR . 'languages/wpum-delete-account.pot' );
	}

	/**
	 * WPUM starts the addon inside its own plugins_loaded callback, so the addon loads its text
	 * domain on init. Since WordPress 6.7, load_plugin_textdomain() only records the folder and the
	 * file loads the first time one of the domain's strings is used, so what matters is that
	 * WordPress knows the folder.
	 */
	public function test_wordpress_knows_where_the_translations_are() {
		global $wp_textdomain_registry;

		// get_plugin_data() with translation on also registers the folder, so check the hook as well.
		$this->assertSame( 0, has_action( 'init', array( WPUMDA(), 'load_textdomain' ) ) );

		$prop = new \ReflectionProperty( $wp_textdomain_registry, 'custom_paths' );
		$prop->setAccessible( true );
		$paths = $prop->getValue( $wp_textdomain_registry );

		$this->assertArrayHasKey( 'wpum-delete-account', $paths );
		$this->assertSame( untrailingslashit( WPUMDA_PLUGIN_DIR ) . '/languages', untrailingslashit( $paths['wpum-delete-account'] ) );
	}

	public function test_requirements_pass_on_the_test_site() {
		$this->assertTrue( $this->call_method( WPUMDA(), 'plugin_can_run' ) );
	}

	public function test_version_is_in_the_changelog() {
		$readme = file_get_contents( WPUMDA_PLUGIN_DIR . 'readme.txt' ); // phpcs:ignore

		$this->assertStringContainsString( '= ' . WPUMDA_VERSION . ' (', $readme );
	}
}
