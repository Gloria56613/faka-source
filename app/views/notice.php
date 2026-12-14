<?php require __DIR__.'/_hd.php'; shop_header('购买说明'); ?>
<div class="panel" style="max-width:760px;margin:0 auto">
<?php $gate = $gate ?? 0; ?>
<?php if ($gate > 0): ?>
  <h2>📋 购买前必读（<?= (int)$gate ?> 秒后可继续）</h2>
  <div class="flash warn" style="background:#fffaeb;border-color:#fedf89;color:#7c4a03;margin-bottom:16px">
    为保障你的权益，请先了解本店的购买与售后规则，<?= (int)$gate ?> 秒后即可进入店铺。
  </div>
<?php else: ?>
  <h2>购买说明</h2>
<?php endif; ?>

<ol style="padding-left:20px;font-size:14px;line-height:2.1;color:#3f4a63">
  <li>本店为<b>自动发货</b>店铺：选择商品 → 填写邮箱 → 选择支付方式 → 支付成功后<b>页面立即显示卡密</b>，同时发送到你的邮箱。</li>
  <li>支付时请留意<b>手续费说明</b>，按页面显示的应付金额付款即可。</li>
  <li>卡密一经发出<b>不退不换</b>，下单前请确认商品说明与适用环境是否匹配。</li>
  <li>如果卡密无法使用：<b>请勿直接投诉或差评</b>，先联系店主售后，提供订单号即可处理补发。</li>
  <li>忘记卡密可到 <a href="<?= sp('/query') ?>" style="color:var(--c1)">订单查询</a>，凭订单号加查单密码重新查看。</li>
  <li>长时间停留在「待支付」页面但实际已扣款的，等 1~3 分钟会自动补单；仍未到账再联系店主。</li>
  <li>虚拟商品一经交付<b>不支持无理由退款</b>；邮箱填错或转发导致泄露由你自行承担。</li>
  <li>本店禁止任何违法违规交易，如发现请联系平台举报。</li>
</ol>

<?php if (($c = shop_setting('shop_contact', ''))): ?>
<p style="margin-top:16px;font-size:13.5px">售后联系：QQ <b><?= e($c) ?></b>
  <?php /* Pass the value through a data attribute: HTML escaping is correct for attributes, but e() inside a JS string literal in an onclick attribute is decoded before JS parses it and can break out on quotes. */ ?>
  <span class="copy" data-copy="<?= e($c) ?>" onclick="copyTxt(this.dataset.copy,'QQ号已复制')">点击复制</span></p>
<?php endif; ?>

<?php if ($gate > 0): ?>
<div style="margin-top:22px;padding-top:16px;border-top:1px solid var(--line);text-align:center">
  <button class="btn block" id="nok" disabled style="font-size:15px;padding:14px">
    请阅读 <span id="ncd"><?= (int)$gate ?></span> 秒…
  </button>
  <div class="hint" style="margin-top:10px">点击即表示你已阅读并同意以上全部内容</div>
</div>
<?php endif; ?>
</div>

<?php if ($gate > 0): ?>
<script>
(function(){
  var left = <?= (int)$gate ?>, btn = document.getElementById('nok'), cd = document.getElementById('ncd');
  var bar = document.createElement('div');
  bar.style.cssText = 'height:3px;background:#e9ecf4;border-radius:3px;overflow:hidden;margin-bottom:12px';
  bar.innerHTML = '<i style="display:block;height:100%;width:0;background:var(--grad);transition:width .5s linear"></i>';
  btn.parentNode.insertBefore(bar, btn);
  var total = left;
  var t = setInterval(function(){
    left--;
    if (bar.firstChild) bar.firstChild.style.width = Math.min(100, ((total - Math.max(left,0)) / total * 100)) + '%';
    if (left > 0) { cd.textContent = left; return; }
    clearInterval(t);
    if (bar.firstChild) bar.firstChild.style.width = '100%';
    btn.disabled = false;
    btn.innerHTML = '✓ 我已了解，进入店铺';
  }, 1000);

  var going = false;
  btn.addEventListener('click', function(){
    if (btn.disabled || going) return;
    going = true;
    btn.disabled = true;
    btn.textContent = '正在进入…';
    var jumped = false;
    function go(){ if (jumped) return; jumped = true; location.replace(<?= json_encode(sp('/')) ?>); }
    var timer = setTimeout(go, 1200);
    var fd = new FormData(); fd.append('_csrf', window.CSRF || '');
    fetch(<?= json_encode(sp('/noticeok')) ?>, {
      method:'POST', headers:{'X-CSRF': window.CSRF || ''}, body: fd, credentials:'same-origin'
    }).then(function(r){ return r.json(); }).then(function(r){
      clearTimeout(timer);
      if (r && r.ok) go();
      else { going = false; btn.disabled = false; btn.innerHTML = '✓ 我已了解，进入店铺'; }
    }).catch(function(){ clearTimeout(timer); go(); });
  });
})();
</script>
<?php endif; ?>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
