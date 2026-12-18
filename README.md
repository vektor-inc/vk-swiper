# VK Swiper

## 概要

Swiper を Composer で導入するためのライブラリ

`npm run update` で最新の Swiper が導入できます。


## 使い方

Composer の require に登録
```
composer require vektor-inc/vk-swiper
```

autoload.php を読み込み
```
require_once dirname( __FILE__ ) . '/vendor/autoload.php';
```

各製品で、自分の vendor 内の bootstrap.php を init 優先度20より前に直接読み込みます。
Composer の autoload.files は使いません。

```php
require_once __DIR__ . '/vendor/vektor-inc/vk-swiper/bootstrap.php';
```

本体を読み込んで実行

```
use VektorInc\VK_Swiper\VkSwiper;
new VkSwiper();
VkSwiper::enqueue_swiper();
```

---

採用候補と実際の登録内容は、次の API で確認できます（登録や読み込みは行いません）。

```php
$info = \VektorInc\VK_Swiper\SwiperRegistry::get_asset_info();
```

全候補からメジャーバージョンを問わず最新版を選びます。同じ版は先着順です。
既に登録済みのハンドルは保持するため、`selected` と `registered` が異なる場合があります。
詳細は [仕様書](docs/specification-swiper-registry.md) を参照してください。

## Change log

= 0.5.0 =
* [ 機能追加 ] 複数製品が同梱する Swiper の最新版の選択と、採用結果・実際の登録内容の確認 API を追加

* [ 不具合修正 ] Composer の配布物に開発用ファイルが含まれ、同梱したテーマ・プラグインが WordPress.org の自動審査でアップロードできない不具合を修正
* [ 不具合修正 ] 古いブラウザでフェード効果のスライダーが意図しないリンクへ遷移する、ページネーションのドットがくっつくなどの不具合を修正
* [ 開発環境 ] 開発用パッケージの脆弱性（glob・minimatch・qs・ws）を解消するため、@wordpress/env を 12.4.1 に更新し、rimraf・qs を overrides で固定

= 0.4.3 =
* [ 仕様変更 ] Swiper を 14.0.6 から 14.5.0 にアップデート（中央寄せ + ループで次のスライドが表示されず空白になることがある不具合の修正などを含む）

* [ 開発環境 ] @wordpress/env を 11 から 12 にアップデートし、adm-zip の overrides 固定を削除

= 0.4.2 =
* [ 開発環境 ] Node.js を 24.22.1 から 24.24.0 にアップデート

* [ 開発環境 ] Node.js を 24.18.0 から 24.22.1 にアップデートし、CI でも最新の 24 系を使うように変更（2026年10月の Node.js セキュリティリリース対応）

* [ 開発環境 ] Node.js のバージョン指定を package.json の volta から .node-version に移行

= 0.4.1 =
* [ 不具合修正 ] シンボリックリンクで WordPress が配置された環境（AWS Bitnami 等）で CSS / JS の読み込み URL が実在しない場所になり、スライダーが動作しない不具合を修正

* [ 開発環境 ] @wordpress/env を 11.8.1 から 11.11.0、npm-check-updates を 22.2.7 から 23.0.0 にアップデート

* [ 開発環境 ] adm-zip の脆弱性対応として overrides で 0.6.0 に固定（@wordpress/env が追随したら削除）

= 0.4.0 =
* [ 仕様変更 ] Swiper を 11.2.10 から 14.0.6 にアップデート

* [ 開発環境 ] Node.js を 18.13.0 から 24.18.0、@wordpress/env を 10 から 11 にアップデート

= 0.3.6 =
* [ Fix ] WP_CONTENT_DIR / WP_CONTENT_URL / WP_PLUGIN_DIR 等をカスタマイズした環境でもリソースが正しく読み込まれるように get_directory_uri() を改善

* [ Update ] Update Swiper 11.1.5

* [ Update ] Update Swiper 11.1.4

= 0.3.4 =
* [ Update ] Update Swiper 11.0.2

= 0.3.3 =
* [ Bug fix ] fix css and js path //
