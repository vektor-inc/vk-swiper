<?php
/**
 * VK Swiper Config
 *
 * @package Lightning G3
 */
use VektorInc\VK_Swiper\VkSwiper;
// Composer の autoload.php を読み込んだ後、各製品のコピーを直接登録する。
require_once __DIR__ . '/bootstrap.php';
new VkSwiper();
VkSwiper::enqueue_swiper();
