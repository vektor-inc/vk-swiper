<?php
/**
 * 全コピーから Swiper の採用候補を決定する。
 *
 * @package vektor-inc/vk-swiper
 */

namespace VektorInc\VK_Swiper;

/** Swiper の候補選択と WordPress への登録。 */
class SwiperRegistry {
	/**
	 * 確定した候補情報.
	 *
	 * @var array|null
	 */
	private static $resolution;

	/**
	 * 採用処理を予約する。
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register_swiper' ), 20 );
	}

	/**
	 * init 優先度20以降に候補を確定し、未登録のハンドルを登録する。
	 *
	 * @return void
	 */
	public static function register_swiper() {
		// 早い呼び出しでは確定せず、テーマの参加を待つ.
		if ( ! did_action( 'init' ) || ( doing_action( 'init' ) && $GLOBALS['wp_filter']['init']->current_priority() < 20 ) ) {
			self::boot();
			return;
		}
		$notify = null === self::$resolution;
		if ( $notify ) {
			$candidates = apply_filters( 'vk_swiper_candidates', array() );
			$valid      = array();
			$selected   = null;
			// 同一パスは最初の有効候補だけを残す.
			foreach ( is_array( $candidates ) ? $candidates : array() as $candidate ) {
				if ( ! is_array( $candidate ) || ! isset( $candidate['version'], $candidate['path'] ) ||
					! is_string( $candidate['version'] ) || ! preg_match( '/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?(?:\+[0-9A-Za-z.-]+)?$/D', $candidate['version'] ) ||
					! is_string( $candidate['path'] ) || '' === trim( $candidate['path'] ) ) {
					continue;
				}
				$candidate['path'] = untrailingslashit( wp_normalize_path( $candidate['path'] ) );
				if ( isset( $valid[ $candidate['path'] ] ) ) {
					continue;
				}
				$valid[ $candidate['path'] ] = $candidate;
				if ( null === $selected || version_compare( $candidate['version'], $selected['version'], '>' ) ) {
					$selected = $candidate;
				}
			}
			self::$resolution = array(
				'selected'   => $selected,
				'reason'     => null === $selected ? 'no_candidates' : 'highest_version_first_on_tie',
				'candidates' => array_values( $valid ),
			);
		}

		// CSS と JS の URL は同じ採用元から組み立てる.
		$selected = self::$resolution['selected'];
		if ( null !== $selected ) {
			$url = AssetUrl::get_directory_uri( $selected['path'] . '/src', false );
			if ( ! wp_style_is( 'vk-swiper-style', 'registered' ) ) {
				wp_register_style( 'vk-swiper-style', $url . 'assets/css/swiper-bundle.min.css', array(), $selected['version'] );
			}
			if ( ! wp_script_is( 'vk-swiper-script', 'registered' ) ) {
				wp_register_script( 'vk-swiper-script', $url . 'assets/js/swiper-bundle.min.js', array(), $selected['version'], true );
			}
		}
		if ( $notify ) {
			do_action( 'vk_swiper_resolved', self::get_asset_info() );
		}
	}

	/**
	 * 採用結果と現在の登録実体を取得する。登録・読み込みは行わない。
	 *
	 * @return array 採用候補・理由・有効候補一覧・実登録の URL とバージョン。
	 */
	public static function get_asset_info() {
		global $wp_styles, $wp_scripts;
		$info = null === self::$resolution ? array(
			'selected'   => null,
			'reason'     => 'not_resolved',
			'candidates' => array(),
		) : self::$resolution;
		// グローバルを参照するだけに留め、依存管理オブジェクトも生成しない.
		$info['registered'] = array(
			'style'  => null,
			'script' => null,
		);
		foreach ( array(
			'style'  => array( $wp_styles, 'vk-swiper-style' ),
			'script' => array( $wp_scripts, 'vk-swiper-script' ),
		) as $type => $asset ) {
			if ( isset( $asset[0]->registered[ $asset[1] ] ) ) {
				$registered                  = $asset[0]->registered[ $asset[1] ];
				$info['registered'][ $type ] = array(
					'url'     => $registered->src,
					'version' => $registered->ver,
				);
			}
		}
		return $info;
	}
}
