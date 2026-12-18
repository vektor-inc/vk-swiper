<?php
/**
 * VK Swiper Config
 *
 * @package Lightning G3
 */
use VektorInc\VK_Swiper\VkSwiper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Composer の autoload.php を読み込んだ後、各製品のコピーを直接登録する。
// inc/vk-swiper/config.php への複製を想定。製品の構成に合わせてパスを調整する。
require_once dirname( __DIR__, 2 ) . '/vendor/vektor-inc/vk-swiper/bootstrap.php';
new VkSwiper();
VkSwiper::enqueue_swiper();
