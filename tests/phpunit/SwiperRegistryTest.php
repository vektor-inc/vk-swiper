<?php
/**
 * 候補選択と WordPress 登録のテスト。
 *
 * @package vektor-inc/vk-swiper
 */

use VektorInc\VK_Swiper\SwiperRegistry;
use VektorInc\VK_Swiper\VkSwiper;

/** 候補選択と登録を隔離して検証する。 */
class SwiperRegistryTest extends WP_UnitTestCase {
	/**
	 * 退避するグローバル.
	 *
	 * @var array
	 */
	private $saved;
	/**
	 * 退避する確定結果.
	 *
	 * @var mixed
	 */
	private $resolution;

	/**
	 * テスト環境を準備する.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		foreach ( array( 'wp_styles', 'wp_scripts', 'wp_actions' ) as $key ) {
			$this->saved[ $key ] = isset( $GLOBALS[ $key ] ) ? $GLOBALS[ $key ] : null;
		}
		$property = new ReflectionProperty( SwiperRegistry::class, 'resolution' );
		$property->setAccessible( true );
		$this->resolution = $property->getValue();
		$this->reset_registry();
	}

	/**
	 * グローバルと確定結果を復元する.
	 *
	 * @return void
	 */
	public function tear_down() {
		$property = new ReflectionProperty( SwiperRegistry::class, 'resolution' );
		$property->setAccessible( true );
		$property->setValue( null, $this->resolution );
		foreach ( $this->saved as $key => $value ) {
			$GLOBALS[ $key ] = $value;
		}
		parent::tear_down();
	}

	/**
	 * ケース間の状態を初期化する.
	 *
	 * @return void
	 */
	private function reset_registry() {
		$property = new ReflectionProperty( SwiperRegistry::class, 'resolution' );
		$property->setAccessible( true );
		$property->setValue( null, null );
		$GLOBALS['wp_styles']  = null;
		$GLOBALS['wp_scripts'] = null;
		remove_all_filters( 'vk_swiper_candidates' );
		remove_all_actions( 'vk_swiper_resolved' );
		remove_action( 'init', array( SwiperRegistry::class, 'register_swiper' ), 20 );
	}

	/**
	 * 候補をフィルターに設定する。
	 *
	 * @param mixed $candidates テスト候補。
	 * @return void
	 */
	private function candidates( $candidates ) {
		add_filter(
			'vk_swiper_candidates',
			static function () use ( $candidates ) {
				return $candidates;
			}
		);
	}

	/**
	 * 順序・同版・重複・不正値・候補なしを検証する.
	 *
	 * @return void
	 */
	public function test_register_swiper_selection() {
		$old   = array(
			'version' => '11.0.2',
			'path'    => WP_PLUGIN_DIR . '/old/vendor/swiper',
		);
		$new   = array(
			'version' => '14.5.0',
			'path'    => WP_PLUGIN_DIR . '/new/vendor/swiper',
		);
		$tie   = array(
			'version' => '14.5.0',
			'path'    => WP_PLUGIN_DIR . '/tie/vendor/swiper',
		);
		$cases = array(
			array(
				'test_condition_name' => '古い候補が先でも最新版',
				'input'               => array( $old, $new ),
				'expected'            => $new,
				'count'               => 2,
			),
			array(
				'test_condition_name' => '新しい候補が先でも最新版',
				'input'               => array( $new, $old ),
				'expected'            => $new,
				'count'               => 2,
			),
			array(
				'test_condition_name' => '同じ版は先着',
				'input'               => array( $tie, $new ),
				'expected'            => $tie,
				'count'               => 2,
			),
			array(
				'test_condition_name' => '同一コピーを重複排除',
				'input'               => array( $new, $new ),
				'expected'            => $new,
				'count'               => 1,
			),
			array(
				'test_condition_name' => '候補なし',
				'input'               => array(),
				'expected'            => null,
				'count'               => 0,
			),
			array(
				'test_condition_name' => '不正フィルター値',
				'input'               => null,
				'expected'            => null,
				'count'               => 0,
			),
		);
		foreach ( array( null, false, 14, array(), '', 'garbage', '14', '14.5', '14.5.0evil' ) as $invalid ) {
			$cases[] = array(
				'test_condition_name' => '不正な版を除外',
				'input'               => array(
					array(
						'version' => $invalid,
						'path'    => '/invalid',
					),
					$new,
				),
				'expected'            => $new,
				'count'               => 1,
			);
		}
		foreach ( $cases as $case ) {
			$this->reset_registry();
			$this->candidates( $case['input'] );
			$notifications = array();
			add_action(
				'vk_swiper_resolved',
				static function ( $info ) use ( &$notifications ) {
					$notifications[] = $info;
				}
			);
			SwiperRegistry::register_swiper();
			$info = SwiperRegistry::get_asset_info();
			$this->assertSame( $case['expected'], $info['selected'], $case['test_condition_name'] );
			$this->assertCount( $case['count'], $info['candidates'] );
			$this->assertSame( array( $info ), $notifications );
			SwiperRegistry::register_swiper();
			$this->assertCount( 1, $notifications );
			if ( null === $case['expected'] ) {
				$this->assertSame( 'no_candidates', $info['reason'] );
				$this->assertNull( $info['registered']['style'] );
				$this->assertNull( $info['registered']['script'] );
				continue;
			}
			$url = VkSwiper::get_directory_uri( $case['expected']['path'] . '/src' );
			$this->assertSame( $url . 'assets/css/swiper-bundle.min.css', $info['registered']['style']['url'] );
			$this->assertSame( $url . 'assets/js/swiper-bundle.min.js', $info['registered']['script']['url'] );
			$this->assertSame( $case['expected']['version'], $info['registered']['script']['version'] );
			$this->assertSame( array(), wp_styles()->registered['vk-swiper-style']->deps );
			$this->assertSame( array(), wp_scripts()->registered['vk-swiper-script']->deps );
			$this->assertSame( 1, wp_scripts()->get_data( 'vk-swiper-script', 'group' ) );
		}
	}

	/**
	 * 既存登録・インラインコード・依存関係・片側登録を保持する.
	 *
	 * @return void
	 */
	public function test_register_swiper_preserves_existing_handles() {
		foreach ( array( '11.0.2', false, null ) as $version ) {
			$this->reset_registry();
			$this->candidates(
				array(
					array(
						'version' => '14.5.0',
						'path'    => WP_PLUGIN_DIR . '/new',
					),
				)
			);
			wp_register_script( 'vk-swiper-script', 'https://example.com/external.js', array( 'jquery' ), $version, true );
			wp_add_inline_script( 'vk-swiper-script', 'window.keepMe = true;' );
			$script = clone wp_scripts()->registered['vk-swiper-script'];
			SwiperRegistry::register_swiper();
			$this->assertEquals( $script, wp_scripts()->registered['vk-swiper-script'] );
			$info = SwiperRegistry::get_asset_info();
			$this->assertSame( $version, $info['registered']['script']['version'] );
			$this->assertSame( 'https://example.com/external.js', $info['registered']['script']['url'] );
			$this->assertSame( '14.5.0', $info['registered']['style']['version'] );
			// 後から変わった実体も取得時点で確認できる.
			wp_register_style( 'unrelated', '/unrelated.css' );
			wp_deregister_style( 'vk-swiper-style' );
			wp_register_style( 'vk-swiper-style', '/external.css', array( 'unrelated' ), '9.0.0' );
			$style = clone wp_styles()->registered['vk-swiper-style'];
			SwiperRegistry::register_swiper();
			$this->assertEquals( $style, wp_styles()->registered['vk-swiper-style'] );
			$this->assertSame( '9.0.0', SwiperRegistry::get_asset_info()['registered']['style']['version'] );
		}
	}

	/**
	 * 確認 API の無副作用と早期呼び出しの遅延を検証する.
	 *
	 * @return void
	 */
	public function test_get_asset_info_and_early_registration() {
		$this->candidates(
			array(
				array(
					'version' => '14.5.0',
					'path'    => WP_PLUGIN_DIR . '/new',
				),
			)
		);
		unset( $GLOBALS['wp_actions']['init'] );
		$this->assertSame( 'not_resolved', SwiperRegistry::get_asset_info()['reason'] );
		$this->assertNull( $GLOBALS['wp_styles'] );
		$this->assertNull( $GLOBALS['wp_scripts'] );
		SwiperRegistry::boot();
		$this->assertSame( 20, has_action( 'init', array( SwiperRegistry::class, 'register_swiper' ) ) );
		SwiperRegistry::register_swiper();
		$this->assertSame( 'not_resolved', SwiperRegistry::get_asset_info()['reason'] );
		// init 内の優先度10でも候補を確定しない.
		$early = null;
		add_action(
			'init',
			static function () use ( &$early ) {
				SwiperRegistry::register_swiper();
				$early = SwiperRegistry::get_asset_info();
			},
			10
		);
		do_action( 'init' );
		$this->assertSame( 'not_resolved', $early['reason'] );
		$this->assertSame( '14.5.0', SwiperRegistry::get_asset_info()['selected']['version'] );
	}

	/**
	 * レジストリでは未解決パスもログを出さない.
	 *
	 * @return void
	 */
	public function test_register_swiper_without_logging() {
		$file     = tempnam( sys_get_temp_dir(), 'vk-swiper-log-' );
		$previous = ini_get( 'error_log' );
		try {
			ini_set( 'error_log', $file );
			$this->candidates(
				array(
					array(
						'version' => '14.5.0',
						'path'    => '/unresolvable/swiper',
					),
				)
			);
			SwiperRegistry::register_swiper();
			$this->assertSame( '', file_get_contents( $file ) );
			$this->assertSame( trailingslashit( content_url() ) . 'assets/js/swiper-bundle.min.js', SwiperRegistry::get_asset_info()['registered']['script']['url'] );
		} finally {
			ini_set( 'error_log', $previous );
			unlink( $file );
		}
	}

	/**
	 * 従来の入口で登録・enqueue・minify 設定が動く.
	 *
	 * @return void
	 */
	public function test_legacy_entry_points() {
		new VkSwiper();
		VkSwiper::register_swiper();
		VkSwiper::enqueue_swiper();
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_style_is( 'vk-swiper-style', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'vk-swiper-script', 'enqueued' ) );
		$this->assertContains( 'vk-swiper-style', apply_filters( 'vk_css_simple_minify_handles', array() ) );
	}

	/**
	 * 別プロセスで旧クラス先行と複数コピーの読み込み順を確認する.
	 *
	 * @return void
	 */
	public function test_bootstrap_multiple_copies_with_old_class() {
		foreach ( array( 'old-first', 'new-first', 'duplicate' ) as $order ) {
			$command = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/fixtures/bootstrap-copies.php' ) . ' ' . escapeshellarg( ABSPATH ) . ' ' . escapeshellarg( $order );
			exec( $command, $output, $code );
			$this->assertSame( 0, $code, implode( "\n", $output ) );
			$this->assertSame( array( 'OK' ), $output );
			$output = array();
		}
	}

	/**
	 * 入口ファイルへの直接アクセスを防ぐ。
	 *
	 * @return void
	 */
	public function test_bootstrap_direct_access() {
		foreach ( array( 'bootstrap.php', 'config.php' ) as $file ) {
			$output  = array();
			$script  = 'require ' . var_export( dirname( __DIR__, 2 ) . '/' . $file, true ) . '; echo "continued";';
			$command = escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $script ) . ' 2>&1';
			exec( $command, $output, $code );
			$this->assertSame( 0, $code, $file );
			$this->assertSame( array(), $output, $file );
		}
	}

	/**
	 * 製品の inc/vk-swiper に複製した設定が自分のコピーを登録する。
	 *
	 * @return void
	 */
	public function test_config_registers_product_copy() {
		$root        = dirname( __DIR__, 2 );
		$product     = sys_get_temp_dir() . '/vk-swiper-product-' . uniqid();
		$library     = $product . '/vendor/vektor-inc/vk-swiper';
		$directories = array( $product, $product . '/inc', $product . '/inc/vk-swiper', $product . '/vendor', $product . '/vendor/vektor-inc', $library, $library . '/src' );
		$files       = array(
			$product . '/inc/vk-swiper/config.php' => $root . '/config.php',
		);
		foreach ( array( 'bootstrap.php', 'src/AssetUrl.php', 'src/SwiperRegistry.php', 'src/swiper-version.php' ) as $file ) {
			$files[ $library . '/' . $file ] = $root . '/' . $file;
		}
		try {
			// 製品の配置を再現し、雛形をそのまま読み込む。
			foreach ( $directories as $directory ) {
				mkdir( $directory );
			}
			foreach ( $files as $destination => $source ) {
				copy( $source, $destination );
			}
			require $product . '/inc/vk-swiper/config.php';
			$candidates = apply_filters( 'vk_swiper_candidates', array() );
			$this->assertContains( $library, array_column( $candidates, 'path' ) );
		} finally {
			// 複製したファイルとディレクトリを片付ける。
			foreach ( array_keys( $files ) as $file ) {
				if ( file_exists( $file ) ) {
					unlink( $file );
				}
			}
			foreach ( array_reverse( $directories ) as $directory ) {
				if ( is_dir( $directory ) ) {
					rmdir( $directory );
				}
			}
		}
	}
}
