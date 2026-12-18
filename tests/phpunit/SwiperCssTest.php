<?php
/**
 * 配布 CSS の旧ブラウザ互換性を検証する。
 */
class SwiperCssTest extends \PHPUnit\Framework\TestCase {
	/**
	 * 文字列・コメント・URL を除いてブロック構造を読み取る。
	 *
	 * @param string $css CSS 本文。
	 * @return array セレクタ、宣言、ネスト有無の一覧。
	 */
	private function parse_rules( $css ) {
		// 値の中の &, 波括弧、セミコロンを構文と誤認しない。
		$pattern = <<<'REGEX'
~ /\* .*? \*/ | " (?: \\. | [^"\\] )* " | ' (?: \\. | [^'\\] )* ' | url\( (?: \\. | [^)] )* \) ~sx
REGEX;
		$css = preg_replace( $pattern, '', $css );
		$stack = array();
		$rules = array();
		$buffer = '';
		foreach ( preg_split( '/([{};])/', $css, -1, PREG_SPLIT_DELIM_CAPTURE ) as $token ) {
			if ( '{' === $token ) {
				$selector = trim( $buffer );
				$is_rule = '@' !== substr( $selector, 0, 1 );
				$nested = false;
				foreach ( $stack as $parent ) {
					$nested = $nested || $parent['is_rule'];
				}
				$stack[] = array( 'selector' => $selector, 'declarations' => '', 'nested' => $nested, 'is_rule' => $is_rule );
				$buffer = '';
			} elseif ( ';' === $token || '}' === $token ) {
				if ( $stack ) {
					$stack[ count( $stack ) - 1 ]['declarations'] .= $buffer . ';';
					if ( '}' === $token ) {
						$rules[] = array_pop( $stack );
					}
				}
				$buffer = '';
			} else {
				$buffer .= $token;
			}
		}
		return $rules;
	}

	/** @return void 構造検査が値を無視し、暗黙のネストも検出する。 */
	public function test_parse_rules() {
		$rules = $this->parse_rules( '.a{content:"&{}";background:url(https://example.test/?a=1&b=2)}' );
		$this->assertFalse( $rules[0]['nested'] );
		$rules = $this->parse_rules( '.a{content:"escaped\"&{}";/* &{} */color:red}' );
		$this->assertCount( 1, $rules );
		$this->assertFalse( $rules[0]['nested'] );
		$rules = $this->parse_rules( '.a{.b{color:red}}' );
		$this->assertTrue( $rules[0]['nested'] );
	}

	/** @return void 配布物にネストが残っていないことを検証する。 */
	public function test_distributed_css_has_no_nesting() {
		$rules = $this->parse_rules( file_get_contents( dirname( __DIR__, 2 ) . '/src/assets/css/swiper-bundle.min.css' ) );
		$this->assertNotEmpty( $rules );
		foreach ( $rules as $rule ) {
			$this->assertFalse( $rule['nested'], 'Nested rule: ' . $rule['selector'] );
			$this->assertStringNotContainsString( '&', $rule['selector'] );
		}
	}

	/** @return void クリック制御・余白・立体効果が平らなルールに存在する。 */
	public function test_distributed_css_preserves_styles() {
		$rules = $this->parse_rules( file_get_contents( dirname( __DIR__, 2 ) . '/src/assets/css/swiper-bundle.min.css' ) );
		// :is() や空白の有無に依存せず、クラスの順と宣言を検証する。
		$expected = array(
			array( '/\.swiper-horizontal\b.*>.*\.swiper-pagination-bullets\b.*\s+\.swiper-pagination-bullet\b/s', '/(?:^|;)\s*margin\s*:\s*0\s+var\(--swiper-pagination-bullet-horizontal-gap\s*,\s*4px\)/' ),
			array( '/\.swiper-fade\s+\.swiper-slide$/', '/(?:^|;)\s*pointer-events\s*:\s*none\s*;/' ),
			array( '/\.swiper-fade\s+\.swiper-slide-active$/', '/(?:^|;)\s*pointer-events\s*:\s*auto\s*;/' ),
			array( '/\.swiper-3d\b/', '/(?:^|;)\s*transform-style\s*:\s*preserve-3d\s*;/' ),
			array( '/\.swiper-3d\b.*\.swiper-slide-shadow\b/s', '/(?:^|;)\s*position\s*:\s*absolute\s*;/' ),
			array( '/\.swiper-pagination-clickable\s+\.swiper-pagination-bullet$/', '/(?:^|;)\s*cursor\s*:\s*pointer\s*;/' ),
		);
		foreach ( $expected as list( $selector, $declaration ) ) {
			$found = false;
			foreach ( $rules as $rule ) {
				if ( ! $rule['nested'] && preg_match( $selector, preg_replace( '/:is\(([^(),]+)\)/', '$1', $rule['selector'] ) ) && preg_match( $declaration, $rule['declarations'] ) ) {
					$found = true;
				}
			}
			$this->assertTrue( $found, 'Missing flat style: ' . $selector . ' ' . $declaration );
		}
	}
}
