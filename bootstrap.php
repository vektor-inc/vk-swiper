<?php
/**
 * 各コピーが自分の候補を登録する入口。製品ごとに直接読み込む。
 *
 * @package vektor-inc/vk-swiper
 */

namespace VektorInc\VK_Swiper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 古い VkSwiper のオートローダーやクラス定義に依存させない.
if ( ! class_exists( __NAMESPACE__ . '\\AssetUrl', false ) ) {
	require_once __DIR__ . '/src/AssetUrl.php';
}
if ( ! class_exists( __NAMESPACE__ . '\\SwiperRegistry', false ) ) {
	require_once __DIR__ . '/src/SwiperRegistry.php';
}

// クロージャー内の __DIR__ は、このファイル自身のコピーを指す.
add_filter(
	'vk_swiper_candidates',
	static function ( $candidates ) {
		$candidates   = is_array( $candidates ) ? $candidates : array();
		$candidates[] = array(
			'version' => require __DIR__ . '/src/swiper-version.php',
			'path'    => __DIR__,
		);
		return $candidates;
	}
);
SwiperRegistry::boot();
