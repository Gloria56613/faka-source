<?php require __DIR__.'/_admin.php'; admin_header('仪表盘','dashboard');
$diffM = (float)$today['m'] - (float)$yest['m'];
$diffC = (int)$today['c'] - (int)$yest['c'];
$arrow = fn($n) => $n > 0 ? '↑' : ($n < 0 ? '↓' : '·');
$col   = fn($n) => $n > 0 ? '#12b76a' : ($n < 0 ? '#f04438' : '#7b8496');
?>
<div class="stat">
  <div class="b hl">
    <div class="t">今日成交</div>
    <div class="v">¥<?= money($today['m']) ?></div>
    <div style="font-size:12px;margin-top:6px;color:rgba(255,255,255,.85)">
      <?= (int)$today['c'] ?> 单 · 较昨日 <b><?= $arrow($diffM) ?><?= money(abs($diffM)) ?></b>
    </div>
  </div>
  <div class="b">
    <div class="t">累计成交</div>
    <div class="v">¥<?= money($total['m']) ?></div>
    <div style="font-size:12px;margin-top:6px;color:var(--tx2)">共 <?= (int)$total['c'] ?> 单</div>
  </div>
  <div class="b">
    <div class="t">近 7 天</div>
    <div class="v">¥<?= money($sum7) ?></div>
    <div style="font-size:12px;margin-top:6px;color:var(--tx2)">日均 ¥<?= money($sum7 / 7) ?></div>
  </div>
  <div class="b">
    <div class="t">待处理</div>
    <div class="v" style="color:<?= ($pending + $waitShip) > 0 ? 'var(--warn)' : 'var(--tx)' ?>"><?= $pending + $waitShip ?></div>
    <div style="font-size:12px;margin-top:6px;color:var(--tx2)">
      待支付 <?= $pending ?><?= $waitShip ? ' · <b style="color:#f04438">待补发 ' . $waitShip . '</b>' : '' ?>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1.55fr 1fr;gap:16px;margin-bottom:16px" class="dashrow">
  <div class="panel">
    <h2>近 7 天成交趋势</h2>
    <div style="display:flex;align-items:flex-end;gap:10px;height:150px;padding:8px 2px 0">
      <?php foreach ($trend as $t): $h = (int)round($t['m'] / $maxM * 118); ?>
      <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:7px;height:100%;justify-content:flex-end">
        <div style="font-size:10.5px;color:var(--tx2);font-weight:600"><?= $t['m'] > 0 ? money($t['m']) : '' ?></div>
        <div title="<?= e($t['d']) ?> ¥<?= money($t['m']) ?>"
             style="width:100%;max-width:44px;height:<?= max(3, $h) ?>px;border-radius:7px 7px 3px 3px;
                    background:<?= $t['m'] > 0 ? 'linear-gradient(180deg,#9b6dff,#6d5efc)' : '#eef0f7' ?>;
                    transition:.3s;min-height:3px"></div>
        <div style="font-size:11px;color:var(--tx2);white-space:nowrap"><?= date('m/d', strtotime($t['d'])) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="panel">
    <h2>快捷操作</h2>
    <div style="display:grid;gap:9px">
      <a class="btn ghost" href="/admin/products" style="justify-content:flex-start">📦 商品管理 <span style="margin-left:auto;font-size:12px;color:var(--tx2)"><?= $prods ?> 个在售</span></a>
      <a class="btn ghost" href="/admin/cards" style="justify-content:flex-start">🎫 卡密库存 <span style="margin-left:auto;font-size:12px;color:var(--tx2)"><?= $stockAll ?> 张可售</span></a>
      <a class="btn ghost" href="/admin/orders" style="justify-content:flex-start">🧾 订单管理 <span style="margin-left:auto;font-size:12px;color:var(--tx2)"><?= (int)$total['c'] ?> 单</span></a>
      <a class="btn ghost" href="/admin/settings" style="justify-content:flex-start">⚙️ 支付与店铺
        <span style="margin-left:auto;font-size:12px;color:<?= $mailOn ? '#12b76a' : '#f04438' ?>"><?= $mailOn ? '邮件已启用' : '邮件未启用' ?></span></a>
      <?php $__dm = merchant(); $__dashShop = ($__dm && !empty($__dm['slug'])) ? base_url() . '/s/' . rawurlencode((string)$__dm['slug']) : '/shop/'; ?>
<a class="btn" href="<?= e($__dashShop) ?>" target="_blank">🌐 打开我的店铺</a>
    </div>
  </div>
</div>

<?php if ($low): ?>
<div class="panel" style="margin-bottom:16px;border-left:3px solid var(--warn)">
  <h2>⚠ 库存告急</h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <?php foreach ($low as $l): ?>
    <a class="btn sm gray" href="/admin/cards?p=<?= (int)$l['id'] ?>">
      <?= e($l['title']) ?> · 剩 <b style="color:<?= $l['stock'] == 0 ? '#f04438' : '#f79009' ?>"><?= (int)$l['stock'] ?></b>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($waitShip): ?>
<div class="panel" style="margin-bottom:16px;border-left:3px solid var(--err)">
  <h2>🚨 已付款待补发（<?= $waitShip ?> 单）</h2>
  <div class="hint" style="margin-bottom:10px">这些订单买家已付款但卡密不足，补货后点「补发卡密」或等 cron 自动补发。</div>
  <a class="btn sm err" href="/admin/orders?status=1">去处理</a>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:16px" class="dashrow2">
  <div class="panel">
    <h2>最近订单</h2>
    <div style="overflow-x:auto">
    <table class="tbl sm" style="min-width:520px"><tr><th>订单号</th><th>金额</th><th>状态</th><th>时间</th><th></th></tr>
    <?php foreach ($recent as $o): ?>
    <tr>
      <td style="font-family:ui-monospace,monospace;font-size:12px"><?= e($o['no']) ?></td>
      <td><b>¥<?= money($o['amount']) ?></b></td>
      <td><span class="st s<?= (int)$o['status'] == 1 ? 1 : (int)$o['status'] ?>"><?= ['待支付','待补发','已完成','已关闭'][(int)$o['status']] ?></span></td>
      <td style="font-size:12px;color:var(--tx2);white-space:nowrap"><?= e(substr($o['created_at'], 5, 11)) ?></td>
      <td><a class="btn sm ghost" href="/admin/orders?kw=<?= e($o['no']) ?>">查看</a></td>
    </tr>
    <?php endforeach; if (!$recent): ?>
    <tr><td colspan="5"><div class="empty"><div class="ic">🧾</div>还没有订单</div></td></tr>
    <?php endif; ?>
    </table></div>
  </div>

  <div class="panel">
    <h2>热销商品</h2>
    <?php if ($topProd): ?>
    <div style="display:grid;gap:12px">
      <?php $maxQ = max(1, max(array_column($topProd, 'q'))); foreach ($topProd as $i => $t): ?>
      <div>
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px">
          <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:72%"><?= e($t['title']) ?></span>
          <b style="color:var(--c1)"><?= (int)$t['q'] ?> 件</b>
        </div>
        <div style="height:6px;background:#f1f3f9;border-radius:99px;overflow:hidden">
          <div style="height:100%;width:<?= max(4, round($t['q'] / $maxQ * 100)) ?>%;background:var(--grad);border-radius:99px"></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty"><div class="ic">📦</div>暂无销售数据</div>
    <?php endif; ?>
  </div>
</div>

<style>
@media(max-width:860px){
  .dashrow,.dashrow2{grid-template-columns:1fr!important}
}
</style>
<?php admin_footer(); ?>
