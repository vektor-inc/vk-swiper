<?php
/**
 * VK Swiper
 *
 * @package vektor-inc/vk-swiper
 * @license GPL-2.0+
 *
 * @version 0.5.0
 */

namespace VektorInc\VK_Swiper;

// Set version number.
const SWIPER_VERSION = '14.5.0';

/**
 * VK Swiper
 */
class VkSwiper {
	/**
	 * 候補登録と読み込み用フックを設定する。
	 *
	 * @return void
	 */
	public function __construct() {
		require_once dirname( __DIR__ ) . '/bootstrap.php';
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_swiper' ) );
		add_filter( 'vk_css_simple_minify_handles', array( __CLASS__, 'css_simple_minify_handles' ) );
	}

	/**
	 * URL 変換の互換窓口。
	 *
	 * @param string $path 変換対象.
	 * @return string 変換結果.
	 */
	public static function get_directory_uri( $path ) {
		if ( ! class_exists( __NAMESPACE__ . '\\AssetUrl', false ) ) {
			require_once __DIR__ . '/AssetUrl.php';
		}
		return AssetUrl::get_directory_uri( $path );
	}

	/**
	 * URL 変換の互換窓口。
	 *
	 * @param string $path 変換対象.
	 * @return string 変換結果.
	 */
	public static function resolve_symlinked_plugin_path( $path ) {
		if ( ! class_exists( __NAMESPACE__ . '\\AssetUrl', false ) ) {
			require_once __DIR__ . '/AssetUrl.php';
		}
		return AssetUrl::resolve_symlinked_plugin_path( $path );
	}

	/**
	 * URL 変換の互換窓口。
	 *
	 * @param array $directories 変換対象.
	 * @return array 変換結果.
	 */
	public static function realpath_directories( $directories ) {
		if ( ! class_exists( __NAMESPACE__ . '\\AssetUrl', false ) ) {
			require_once __DIR__ . '/AssetUrl.php';
		}
		return AssetUrl::realpath_directories( $directories );
	}

	/**
	 * URL 変換の互換窓口。
	 *
	 * @param string $path 変換対象.
	 * @param array  $directories 変換対象.
	 * @return string 変換結果.
	 */
	public static function match_directory_uri( $path, $directories ) {
		if ( ! class_exists( __NAMESPACE__ . '\\AssetUrl', false ) ) {
			require_once __DIR__ . '/AssetUrl.php';
		}
		return AssetUrl::match_directory_uri( $path, $directories );
	}

	/**
	 * 採用済み Swiper のアセットを登録する。
	 *
	 * @return void
	 */
	public static function register_swiper() {
		require_once dirname( __DIR__ ) . '/bootstrap.php';
		SwiperRegistry::register_swiper();
	}

	/**
	 * テーマなどから Swiper の読み込みを予約する。
	 *
	 * @return void
	 */
	public static function enqueue_swiper() {
		add_action(
			'wp_enqueue_scripts',
			function () {
				self::register_swiper();
				wp_enqueue_style( 'vk-swiper-style' );
				wp_enqueue_script( 'vk-swiper-script' );
			}
		);
	}

	/**
	 * Simple Minify Array
	 */
	public static function css_simple_minify_handles( $vk_css_simple_minify_handles ) {

		// Register common css.
		$vk_css_simple_minify_handles [] = 'vk-swiper-style';
		return $vk_css_simple_minify_handles;

	}
}
