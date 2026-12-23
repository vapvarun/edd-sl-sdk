<?php
// Update reply self-check, no WordPress needed: php -d zend.assertions=1 -d assert.exception=1 tests/wbcom-update-data-check.php .
namespace EasyDigitalDownloads\Updater\Traits { trait Messenger {} }
namespace EasyDigitalDownloads\Updater\Requests {
	class API { public static $reply; public function __construct( $u ) {} public function make_request( $a ) { return self::$reply; } }
}
namespace {
	define( 'ABSPATH', '/' );
	function wp_json_encode( $v ) { return json_encode( $v ); }
	class Probe { public $x = 1; public static $woke = 0; public function __wakeup() { ++self::$woke; } }
	require $argv[1] . '/src/Updaters/Updater.php';
	$class = new class() extends EasyDigitalDownloads\Updater\Updaters\Updater {
		public function __construct() {}
		protected function add_listeners(): void {}
		protected function get_slug(): string { return 's'; }
		protected function get_name(): string { return 'n'; }
		public function read( $r ) { EasyDigitalDownloads\Updater\Requests\API::$reply = $r; return $this->get_version_from_remote(); }
	};
	$icons = array( '1x' => 'https://x.test/i.png' );
	$out   = $class->read( (object) array( 'sections' => serialize( array( 'changelog' => '<p>1</p>' ) ), 'icons' => serialize( $icons ), 'banners' => (object) array( 'high' => 'b' ) ) );
	assert( array( 'changelog' => '<p>1</p>' ) === $out->sections && array( '<p>1</p>' ) === $out->changelog );
	assert( $icons === $out->icons && 'b' === $out->banners->high );
	foreach ( array( serialize( new Probe() ), serialize( array( new Probe() ) ), 'broken', '' ) as $bad ) {
		$out = $class->read( (object) array( 'sections' => $bad, 'icons' => $bad ) );
		assert( is_array( $out->sections ) && is_array( $out->icons ) );
		unserialize( serialize( array( $out->icons, $out->sections ) ) ); // As WordPress does with its update list.
	}
	assert( 0 === Probe::$woke );
	assert( false === $class->read( false ) );
	// A site that loaded an older copy first still registers this one.
	$entry = file_get_contents( $argv[1] . '/edd-sl-sdk.php' );
	preg_match( "/version\s*=\s*'([\d.]+)'/", $entry, $m );
	assert( str_contains( $entry, 'function edd_sl_sdk_register_' . str_replace( '.', '_', $m[1] ) . '(' ) );
	assert( 1 === count( array_unique( preg_match_all( '/_(\d+_\d+_\d+_\d+)\b/', $entry, $n ) ? $n[1] : array() ) ) );
	echo "sdk update data: ok\n";
}
