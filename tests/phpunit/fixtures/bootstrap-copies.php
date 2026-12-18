<?php
/**
 * 独立プロセスで旧クラスと複数コピーの共存を検証する。
 *
 * @package vektor-inc/vk-swiper
 */

// データベースには接続せず、WordPress 本体のフックだけを使う.
define( 'ABSPATH', $argv[1] );
require ABSPATH . 'wp-includes/plugin.php';
eval( 'namespace VektorInc\\VK_Swiper; class VkSwiper {}' );
$root  = dirname( __DIR__, 3 );
$temp  = sys_get_temp_dir() . '/vk-swiper-copies-' . uniqid();
$files = array( 'bootstrap.php', 'src/AssetUrl.php', 'src/SwiperRegistry.php' );
try {
	foreach ( array(
		'old' => '11.0.2',
		'new' => '14.5.0',
	) as $name => $version ) {
		mkdir( $temp . '/' . $name . '/src', 0777, true );
		foreach ( $files as $file ) {
			copy( $root . '/' . $file, $temp . '/' . $name . '/' . $file );
		}
		file_put_contents( $temp . '/' . $name . '/src/swiper-version.php', "<?php return '" . $version . "';" );
	}
	$order = 'new-first' === $argv[2] ? array( 'new', 'old' ) : array( 'old', 'new' );
	if ( 'duplicate' === $argv[2] ) {
		$order[] = 'new';
	}
	foreach ( $order as $name ) {
		require $temp . '/' . $name . '/bootstrap.php';
	}
	$candidates = apply_filters( 'vk_swiper_candidates', array() );
	if ( count( $candidates ) !== count( $order ) || 20 !== has_action( 'init', array( 'VektorInc\\VK_Swiper\\SwiperRegistry', 'register_swiper' ) ) ) {
		throw new RuntimeException( '候補またはフックが不正' );
	}
	foreach ( $order as $index => $name ) {
		if ( $temp . '/' . $name !== $candidates[ $index ]['path'] || ( 'new' === $name ? '14.5.0' : '11.0.2' ) !== $candidates[ $index ]['version'] ) {
			throw new RuntimeException( '各コピーのメタデータが一致しない' );
		}
	}
} finally {
	foreach ( array( 'old', 'new' ) as $name ) {
		foreach ( array_merge( $files, array( 'src/swiper-version.php' ) ) as $file ) {
			if ( file_exists( $temp . '/' . $name . '/' . $file ) ) {
				unlink( $temp . '/' . $name . '/' . $file );
			}
		}
		rmdir( $temp . '/' . $name . '/src' );
		rmdir( $temp . '/' . $name );
	}
	rmdir( $temp );
}

echo "OK\n";
