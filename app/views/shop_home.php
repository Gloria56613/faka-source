<?php require __DIR__.'/_hd.php'; ?>
<?php shop_header('店铺首页'); ?>
<section class="banner" style="margin:0 -16px 0;padding:0 16px 40px"><div class="wrap"><div class="box">
  <img class="avatar" src="<?= e(shop_setting('shop_logo','') ?: 'data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 64 64%22><rect width=%2264%22 height=%2264%22 rx=%2216%22 fill=%22%236d5efc%22/><text y=%2242%22 x=%2232%22 font-size=%2230%22 text-anchor=%22middle%22>🛍</text></svg>') ?>">
  <div style="flex:1;min-width:0">
    <div class="sname"><?= e(shop_setting('shop_name','梦璃发卡网')) ?><span class="badge">✓ 自动发货</span></div>
    <div class="slogan">挑选心仪商品，支付成功后自动发货。</div>
  </div>
  <div class="qrwrap-mini">
    <button class="btn sm ghost" onclick="showShopQR()">📱 分享店铺</button>
  </div>
</div>
<?php if($n=shop_setting('shop_notice','')): ?><div class="notice">📢 <div><b>公告：</b><?= nl2br(e($n)) ?></div></div><?php endif; ?>
</div></section>

<div class="wrap">

<!-- 店铺数据条 -->
<div class="shopstats">
  <div class="ss"><b><?= (int)$shopStats['sold'] ?></b><span>已售件数</span></div>
  <div class="ss"><b><?= (int)$shopStats['orders'] ?></b><span>成交订单</span></div>
  <div class="ss"><b><?= (int)$shopStats['days'] ?></b><span>营业天数</span></div>
  <div class="ss"><b style="color:<?= $lowCount ? 'var(--warn)' : 'var(--ok)' ?>"><?= $lowCount ?: '充足' ?></b><span><?= $lowCount ? '库存紧张' : '库存状态' ?></span></div>
</div>

<?php if ($feed): ?>
<!-- 实时成交播报 -->
<div class="feedbar">
  <span class="feedtag">🔔 刚刚成交</span>
  <div class="feedlist" id="feedlist">
    <?php foreach ($feed as $f): ?>
    <span class="feeditem"><?= e($f['e']) ?> 购买了 <b><?= e(mb_substr($f['t'], 0, 14)) ?></b></span>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<form class="search" onsubmit="return doSearch(event)">
  <input type="search" id="kw" placeholder="搜索商品名称 / 关键词" autocomplete="off">
  <button class="btn sm">搜索</button>
</form>

<div class="cats"><a href="javascript:filterCat(0)" class="on" id="cat0">全部</a>
<?php foreach($cats as $c): ?><a href="javascript:filterCat(<?= (int)$c['id'] ?>)" id="cat<?= (int)$c['id'] ?>"><?= e($c['name']) ?></a><?php endforeach; ?></div>

<div class="grid" id="grid">
<?php foreach($prods as $p): $left = $p['delivery_type']==='card' ? (int)$p['stock'] : -1; ?>
<a class="pc" href="<?= sp('/item?id='.(int)$p['id']) ?>" data-cat="<?= (int)$p['cat_id'] ?>" data-t="<?= e(mb_strtolower($p['title'].$p['subtitle'])) ?>">
  <span class="tag-auto <?= $p['delivery_type']==='manual'?'tag-manual':'' ?>"><?= ['card'=>'自动发货','template'=>'自动发货','manual'=>'人工发货'][$p['delivery_type']] ?></span>
  <?php if ($left === 0): ?><span class="tag-hot" style="background:#6b7280">已售罄</span>
  <?php elseif ($left > 0 && $left <= 3): ?><span class="tag-hot">仅剩 <?= $left ?> 件</span><?php endif; ?>
  <div class="thumb"><?= $p['image'] ? '<img src="'.e($p['image']).'">' : '📦' ?></div>
  <div class="bd">
    <h3><?= e($p['title']) ?></h3>
    <div class="sub"><?= e($p['subtitle']) ?></div>
    <div class="row">
      <span class="price">¥<?= money($p['price']) ?></span>
      <?php if ((float)$p['orig_price'] > (float)$p['price']): ?><span class="orig">¥<?= money($p['orig_price']) ?></span><?php endif; ?>
      <span class="stock <?= $left === 0 ? 'out' : ($left > 0 && $left <= 3 ? 'warn' : '') ?>"><?= $left < 0 ? '人工发货' : ($left === 0 ? '售罄' : '库存 ' . $left) ?></span>
    </div>
  </div>
</a>
<?php endforeach; if(!$prods): ?>
<div class="empty" style="grid-column:1/-1"><div class="ic">📦</div>该店铺还没有上架商品</div>
<?php endif; ?>
</div>

<div class="trustbar">
  <div class="tb"><span>⚡</span><div><b>秒级发货</b><small>付款后立即出卡</small></div></div>
  <div class="tb"><span>🛡</span><div><b>安全可靠</b><small>数据加密传输</small></div></div>
  <div class="tb"><span>💬</span><div><b>售后无忧</b><small>问题及时处理</small></div></div>
</div>

<?php
$__ext0 = function_exists('ext_cfg') ? ext_cfg() : [];
$__showOpen = (setting('reg_open','1')==='1') && !empty($__ext0['open_banner']);
if ($__showOpen): ?>
<a class="openbanner" href="/register" style="text-decoration:none">
  <span class="ob-ic">🏪</span>
  <div class="ob-tx">
    <b><?= e($__ext0['open_banner_tx'] ?: '想拥有自己的发卡店铺？') ?></b>
    <span><?= e($__ext0['open_banner_sub'] ?: '免费开店 · 上传商品自动发货 · 收款直接进你账户 · 3 分钟上线') ?></span>
  </div>
  <span class="btn">立即免费开店 →</span>
</a>
<?php endif; ?>
</div>

<!-- 分享店铺弹窗 -->
<div class="modal-bg" id="qrbox"><div class="modal" style="max-width:340px;text-align:center">
  <h3 style="justify-content:center">📱 扫码或分享店铺</h3>
  <div id="qrimg" style="display:flex;justify-content:center;margin:10px 0"></div>
  <div class="hint" style="word-break:break-all;margin-bottom:14px" id="qrurl"><?= e(base_url() . sp('/')) ?></div>
  <div style="display:flex;gap:9px">
    <button class="btn ghost sm" style="flex:1" onclick="copyTxt(document.getElementById('qrurl').textContent,'店铺地址已复制')">📋 复制链接</button>
    <button class="btn gray sm" style="flex:1" onclick="closeModal('qrbox')">关闭</button>
  </div>
</div></div>

<style>
.shopstats{display:grid;grid-template-columns:repeat(4,1fr);gap:11px;margin-bottom:16px}
.shopstats .ss{background:#fff;border:1px solid var(--line);border-radius:13px;padding:13px 10px;text-align:center;box-shadow:var(--sh)}
.shopstats .ss b{display:block;font-size:19px;font-weight:800;letter-spacing:-.02em}
.shopstats .ss span{display:block;font-size:11.5px;color:var(--tx2);margin-top:3px}
.feedbar{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--line);border-radius:13px;
  padding:9px 13px;margin-bottom:16px;overflow:hidden;box-shadow:var(--sh)}
.feedtag{font-size:11.5px;font-weight:700;color:var(--c1);flex:none;background:rgba(109,94,252,.09);
  padding:3px 9px;border-radius:99px;white-space:nowrap}
.feedlist{flex:1;overflow:hidden;height:20px;position:relative}
.feeditem{position:absolute;left:0;top:0;font-size:12.5px;color:#5b6479;white-space:nowrap;
  opacity:0;animation:feedRoll 24s linear infinite}
.feeditem b{color:var(--tx)}
@keyframes feedRoll{
  0%,3%{opacity:0;transform:translateY(100%)}
  6%,14%{opacity:1;transform:translateY(0)}
  17%,100%{opacity:0;transform:translateY(-100%)}
}
.feeditem:nth-child(1){animation-delay:0s}
.feeditem:nth-child(2){animation-delay:3s}
.feeditem:nth-child(3){animation-delay:6s}
.feeditem:nth-child(4){animation-delay:9s}
.feeditem:nth-child(5){animation-delay:12s}
.feeditem:nth-child(6){animation-delay:15s}
.feeditem:nth-child(7){animation-delay:18s}
.feeditem:nth-child(8){animation-delay:21s}
.tag-hot{position:absolute;top:10px;right:10px;background:#f04438;color:#fff;font-size:11px;
  padding:2px 8px;border-radius:99px;font-weight:600;z-index:1}
.trustbar{display:grid;grid-template-columns:repeat(3,1fr);gap:11px;margin-top:22px}
.trustbar .tb{display:flex;gap:10px;align-items:center;background:#fff;border:1px solid var(--line);
  border-radius:13px;padding:13px;box-shadow:var(--sh)}
.trustbar .tb span{font-size:20px;flex:none}
.trustbar .tb b{display:block;font-size:13px}
.trustbar .tb small{display:block;font-size:11.5px;color:var(--tx2);margin-top:2px}
@media(max-width:700px){
  .shopstats{grid-template-columns:repeat(2,1fr);gap:9px}
  .shopstats .ss{padding:11px 8px}
  .shopstats .ss b{font-size:17px}
  .trustbar{grid-template-columns:1fr;gap:9px}
  .trustbar .tb{padding:11px 13px}
  .feedbar{padding:8px 11px}
}
</style>

<script src="/shop/assets/qrcode.js"></script>
<script>
// 商品筛选 + 搜索
var ALLCARDS = [].slice.call(document.querySelectorAll('.pc'));
function filterCat(id){
  document.querySelectorAll('.cats a').forEach(function(a){ a.classList.remove('on'); });
  var el = document.getElementById('cat' + id); if (el) el.classList.add('on');
  var kw = (document.getElementById('kw').value || '').toLowerCase().trim();
  ALLCARDS.forEach(function(c){
    var okCat = (id === 0) || c.dataset.cat == id;
    var okKw = !kw || (c.dataset.t || '').indexOf(kw) >= 0;
    c.style.display = (okCat && okKw) ? '' : 'none';
  });
  var vis = ALLCARDS.filter(function(c){ return c.style.display !== 'none'; }).length;
  var g = document.getElementById('grid');
  var old = document.getElementById('nores'); if (old) old.remove();
  if (!vis && ALLCARDS.length) {
    var d = document.createElement('div');
    d.id = 'nores'; d.className = 'empty'; d.style.gridColumn = '1/-1';
    d.innerHTML = '<div class="ic">🔍</div>没有找到匹配的商品';
    g.appendChild(d);
  }
}
function doSearch(e){
  e.preventDefault();
  var active = document.querySelector('.cats a.on');
  var id = active ? parseInt(active.id.replace('cat','')) : 0;
  filterCat(id);
  return false;
}
document.getElementById('kw').addEventListener('input', function(){
  var active = document.querySelector('.cats a.on');
  filterCat(active ? parseInt(active.id.replace('cat','')) : 0);
});

// 分享二维码
function showShopQR(){
  var url = document.getElementById('qrurl').textContent.trim();
  var box = document.getElementById('qrimg');
  if (!box.innerHTML) {
    try {
      var q = qrcode(0, 'M'); q.addData(url); q.make();
      box.innerHTML = q.createSvgTag({cellSize: 4, margin: 2, scalable: true});
      var s = box.querySelector('svg');
      if (s) { s.style.width = '180px'; s.style.height = '180px'; }
    } catch (err) {
      box.innerHTML = '<div class="hint">二维码生成失败，可直接复制链接</div>';
    }
  }
  openModal('qrbox');
}
</script>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
