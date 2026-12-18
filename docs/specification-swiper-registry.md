# Swiper 候補レジストリの仕様

## 候補の参加と採用

各製品は Composer の autoload.php に続けて、自分の vendor/vektor-inc/vk-swiper/bootstrap.php を直接 require_once する。
全製品が init 優先度20より前に参加する。autoload.files は同一パッケージの各コピーを実行できないため使わない。
bootstrap.php は VkSwiper を参照せず、クロージャーで vk_swiper_candidates フィルターへ参加する。
クラス定義は存在確認し、各コピーの候補登録は毎回実行する。同じパスの有効候補はレジストリで先着1件にまとめる。

候補は version（npm の Swiper 実バージョン）と path（ライブラリルートの絶対パス）の配列。
製品名など追加キーも保持できる。path からプラグインやテーマの採用元を識別できる。
バージョンは major.minor.patch と任意のプレリリース・ビルド情報を受け付ける。欠損・型不正・形式不正は除外する。
生成ファイル src/swiper-version.php と互換定数 SWIPER_VERSION は gulp の同じ処理で実パッケージから更新する。
Swiper 自体の更新はこの変更に含めない。

SwiperRegistry は init 優先度20で一度だけ候補を確定する。version_compare で比較し、メジャーバージョンを問わず最新版を選ぶ。
同一バージョンは最初の候補を使い、CSS と JS は同じコピーの src/assets から取る。
候補なしでは選択・登録しない。確定後の候補追加は反映しない。
早い register_swiper() は確定を予約し、init 優先度20以降の呼び出しは確定結果を使用する。

## WordPress への登録と互換性

ハンドルは vk-swiper-style / vk-swiper-script。依存配列は空、JS はフッター出力。
各ハンドルが登録済みなら差し替えず、依存・インラインコード・キューを保持する。
一方だけ先行登録されている場合は、未登録の側だけ採用候補で登録する。
この場合、先行登録の保護が CSS/JS の組の一致より優先される。
new VkSwiper() / VkSwiper::register_swiper() / VkSwiper::enqueue_swiper() を維持する。
bootstrap を明示しない従来の使い方では、新しい VkSwiper が自分のコピーを候補として補完する。
URL 変換は AssetUrl に分離し、VkSwiper の既存公開メソッドを互換窓口として残す。

古い VkSwiper が先にロードされても新方式は独立して動く。
古い製品がハンドルを登録する前なら新方式の候補を登録できるが、古いスライダーと新しい Swiper の互換性は保証しない。
古い製品のみなら改善しない。先行登録済みなら保持する。
利用製品の bootstrap 導入と VK Patterns 独自の Swiper は別対応とする。

## 確認 API と通知

SwiperRegistry::get_asset_info() は次の配列を返し、登録・enqueue・候補確定・ログ出力を行わない。

- selected: 採用候補（version / path と追加キー）、未確定・候補なしは null。
- reason: not_resolved / no_candidates / highest_version_first_on_tie。
- candidates: 確定に使った有効候補一覧（不正候補・同じパスの重複を除去）。未確定は空配列。
- registered: style / script ごとの url / version。未登録は null。取得時点の WordPress 登録実体を返す。

selected は候補選択の結果であり、実際に登録されている版は必ず registered で確認する。
外部・古い登録が先行した場合も registered にその URL と版をそのまま返す。
採用元の版を、既存の登録実体の版として推測・代入しない。
確定と未登録ハンドルの登録を終えた後、vk_swiper_resolved アクションを情報配列1引数で一度発行する（候補なしも含む）。
通知後に WordPress 登録が変わった場合、get_asset_info() は最新の実登録を返す。
通常アクセスではログを出さない。既存 VkSwiper の URL 変換 API を直接呼ぶ場合の未解決パスの診断は維持する。

## 配布方針

既存 .gitattributes は開発用ファイルだけを個別に export-ignore している。
bootstrap.php・src/ の生成メタデータ・本仕様書を配布に含める。
