<?php function shop_header(string $title, string $nav = 'home'): void { ?>
<!doctype html><html lang="zh-CN"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=5">
<title><?= e($title) ?> - <?= e(shop_setting('shop_name','梦璃发卡网')) ?></title>
<link rel="stylesheet" href="/shop/assets/shop.css?v=27">
<link rel="preload" href="/shop/assets/shop.css?v=27" as="style">
<link rel="dns-prefetch" href="//wpa.qq.com">
<link rel="icon" href="<?= e(shop_setting('shop_logo','')) ?: 'data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 64 64%22><rect width=%2264%22 height=%2264%22 rx=%2214%22 fill=%22%236366f1%22/><text y=%2242%22 x=%2232%22 font-size=%2230%22 text-anchor=%22middle%22>🛍</text></svg>' ?>">
</head><body>
<header class="hd"><div class="wrap in">
  <a class="logo" href="<?= sp() ?>"><?php $lg=shop_setting('shop_logo',''); if($lg): ?><img src="<?= e($lg) ?>"><?php else: ?>🛍️<?php endif; ?><?= e(shop_setting('shop_name','梦璃发卡网')) ?></a>
  <nav>
    <a href="<?= sp() ?>" class="<?= $nav==='home'?'on':'' ?>" title="首页" aria-label="首页">首页</a>
    <a href="<?= sp('/query') ?>" class="<?= $nav==='query'?'on':'' ?>" title="订单查询" aria-label="订单查询">查单</a>
    <a href="<?= sp('/notice') ?>" class="<?= $nav==='notice'?'on':'' ?>" title="购买说明" aria-label="购买说明">说明</a>
    <a href="<?= sp('/disclaimer') ?>" class="<?= $nav==='disclaimer'?'on':'' ?>" title="免责声明" aria-label="免责声明">声明</a>
    <?php $__exth = function_exists('ext_cfg') ? ext_cfg() : [];
    if (setting('reg_open','1')==='1' && !empty($__exth['open_nav'])): ?>
    <a href="/register" class="nav-open-shop" title="我要开店" aria-label="我要开店">开店</a>
    <?php endif; ?>
    <?php $__ci0 = function_exists('shop_contact_info') ? shop_contact_info() : [];
          if (!empty($__ci0['email']) || !empty($__ci0['qq']) || !empty($__ci0['wechat'])): ?>
    <a href="javascript:void(0)" onclick="openContact()" title="联系商家" aria-label="联系商家">联系</a>
    <?php endif; ?>
  </nav>
</div></header>
<div class="wrap main">
<?php } ?>
