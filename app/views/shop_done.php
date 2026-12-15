<?php require __DIR__.'/_hd.php'; shop_header('订单结果'); ?>
<?php
$qr = get('qr'); $offline = get('offline');
$status = (int)$o['status'];
?>
<?php if($status==2): ?><div class="done">
  <div class="ring">✓</div>
  <h2 style="margin-bottom:4px">支付成功，已发货 🎉</h2>
  <div style="color:var(--tx2);font-size:13px">订单号 <?= e($o['no']) ?> · 实付 ¥<?= money($o['amount']) ?> · <?= e($o['created_at']) ?></div>
  <div class="cardbox" id="cb"><?= e($o['result_html']) ?></div>
  <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:4px">
    <button class="btn" onclick="copyTxt(document.getElementById('cb').innerText,'✅ 卡密已复制到剪贴板')">📋 一键复制卡密</button>
    <button class="btn ghost" onclick="saveTxt()">💾 保存为文件</button>
    <a class="btn gray" href="<?= sp() ?>">继续逛逛</a>
  </div>
  <?php if (!empty($o['contact'])): ?>
  <div class="hint" style="margin-top:12px">如未收到邮件，可到 <a href="<?= sp('/query') ?>" style="color:var(--c1)">订单查询</a> 随时取回卡密</div>
  <?php endif; ?>
  <?php if(trim((string)$o['contact'])!==''): ?>
  <div class="hint" style="margin-top:14px">📧 交付凭证已发送至 <b><?= e($o['contact']) ?></b>（若未收到请查看垃圾邮件），卡密同时显示在上方。</div>
  <?php endif; ?>
  <div class="hint" style="margin-top:6px">如卡密无法使用，请勿随意投诉差评，先联系店主售后处理。</div>
</div>
<?php elseif($status==1): ?><div class="done">
  <div class="ring" style="background:#f59e0b">⏳</div>
  <h2 style="margin-bottom:4px">支付成功 · 等待补发</h2>
  <div style="color:var(--tx2);font-size:13px">订单号 <?= e($o['no']) ?> · 实付 ¥<?= money($o['amount']) ?> · <?= e($o['created_at']) ?></div>
  <?php if (trim((string)$o['result_html']) !== ''): ?>
  <div class="cardbox" id="cbp"><?= e($o['result_html']) ?></div>
  <?php endif; ?>
  <div class="cardbox">已收到你的付款，但自动发卡尚未全部完成（可能库存不足）。店主补货后会尽快补发，也可到 <a href="<?= sp('/query') ?>" style="color:var(--c1)">订单查询</a> 查看最新结果。</div>
  <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
    <a class="btn" href="<?= sp('/query') ?>">去查单</a>
    <a class="btn gray" href="<?= sp() ?>">返回首页</a>
  </div>
</div>
<?php elseif($status==0 && ($qr || str_starts_with((string)$o['trade_no'],'QR|') || str_starts_with((string)$o['trade_no'],'WX|'))): ?>
<div class="done"><div class="panel qrwrap">
  <h2 style="justify-content:center;display:flex">扫码支付 <span class="price" style="margin-left:8px">¥<?= money($o['amount']) ?></span></h2>
  <div style="font-size:13px;color:var(--tx2)">订单号 <?= e($o['no']) ?></div>
  <div id="qr" style="display:flex;justify-content:center"></div>
  <div id="qrtext" style="word-break:break-all;font-size:12px;color:var(--tx2);max-width:420px;margin:0 auto"></div>
  <div style="margin-top:14px;font-size:13px" id="stat">⏳ 等待支付中，支付成功后本页自动跳转… <span id="cd"></span></div>
</div></div>
<script src="/shop/assets/qrcode.js"></script>
<script>
const PAYDATA=<?= json_encode(preg_replace('/^(QR|WX)\|/','',(string)$o['trade_no'])) ?>;
try{
  var _qr=qrcode(0,'M');_qr.addData(PAYDATA);_qr.make();
  document.getElementById('qr').innerHTML=_qr.createSvgTag({cellSize:5,margin:2,scalable:true});
  var s=document.querySelector('#qr svg');if(s){s.style.width='260px';s.style.height='260px'}
}catch(e){document.getElementById('qr').innerHTML='<textarea style="width:240px;height:120px">'+PAYDATA+'</textarea>'}
document.getElementById('qrtext').textContent=PAYDATA.startsWith('weixin://')?'微信扫码：'+PAYDATA:'支付宝扫码：'+PAYDATA;
let tk=setInterval(async()=>{try{const r=await(await fetch('/pay/check?no=<?= e($o['no']) ?>&shop='+encodeURIComponent(<?= json_encode((string)(shop_ctx()['slug'] ?? 'main')) ?>))).json();
  const stat=document.getElementById('stat');
  if(r.ok&&(r.status===1||r.status===2)){clearInterval(tk);stat.textContent='✅ 支付已到账，跳转中…';location='<?= sp('/done?no=' . e($o['no'])) ?>'}
  else if(r.ok&&r.status===3){clearInterval(tk);stat.textContent='⛔ 订单已关闭，跳转中…';location='<?= sp('/done?no=' . e($o['no'])) ?>'}
  else if(r.need_query){clearInterval(tk);stat.textContent='请先通过订单查询验证身份';location='/query?no='+encodeURIComponent('<?= e($o['no']) ?>')}
}catch(e){}},3000);
(function(){let s=Math.max(0,Math.floor(<?= (int)strtotime($o['created_at']) ?>+7200-Date.now()/1000));
  const el=document.getElementById('cd');if(!el)return;
  setInterval(()=>{s=Math.max(0,s-1);const h=Math.floor(s/3600),m=Math.floor(s%3600/60),x=s%60;
    el.textContent='· 剩余 '+(h?h+':':'')+String(m).padStart(2,'0')+':'+String(x).padStart(2,'0');
    if(s<=0){clearInterval(tk);el.innerHTML=' <b style="color:var(--err)">订单已超时关闭</b>'}},1000)})();
</script>
<?php elseif($status==0 && ($offline || $o['pay_method']==='offline')): ?>
<div class="done">
  <div class="ring" style="background:#64748b">🏦</div>
  <h2>订单已创建 · 请完成转账</h2>
  <div class="cardbox" id="cb2" style="border-color:#cbd5e1"><?= e($offline ?: offline_view_text($o)) ?></div>
  <div style="display:flex;gap:10px;justify-content:center">
    <button class="btn ghost" onclick="copyTxt(document.getElementById('cb2').innerText,'转账信息已复制')">复制转账信息</button>
    <a class="btn gray" href="<?= sp('/query') ?>">支付后查询订单</a>
  </div>
  <div class="hint" style="margin-top:12px">转账备注请务必填写订单号 <b><?= e($o['no']) ?></b>（<span class="copy" onclick="copyTxt('<?= e($o['no']) ?>','订单号已复制')">点击复制</span>），店主确认到账后即发货。</div>
</div>
<?php elseif($status==3): ?>
<div class="done"><div class="ring" style="background:#64748b">⛔</div>
  <h2>订单已关闭</h2>
  <div style="color:var(--tx2);font-size:13px">订单号 <?= e($o['no']) ?> · <?= e($o['created_at']) ?></div>
  <div class="cardbox"><?php if (trim((string)$o['closed_reason']) !== ''): ?><?= e($o['closed_reason']) ?><?php else: ?>该订单已关闭（未完成支付或已被店主取消）。<?php endif; ?></div>
  <div class="hint" style="margin-top:8px">如你已完成付款但订单被关闭，请携带支付凭证联系店主核对处理。</div>
  <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
    <a class="btn gray" href="<?= sp('/query') ?>">订单查询</a>
    <a class="btn gray" href="<?= sp() ?>">返回首页</a>
  </div>
</div>
<?php else: ?>
<div class="done"><div class="ring" style="background:#f59e0b">⏳</div>
  <h2>订单待支付</h2>
  <div style="color:var(--tx2);font-size:13px">订单号 <?= e($o['no']) ?> · 应付 ¥<?= money($o['amount']) ?></div>
  <div class="cardbox">未查询到支付记录。若你已完成支付，稍等 1 分钟后在此页刷新，或到 <a href="<?= sp('/query') ?>" style="color:var(--c1)">订单查询</a> 用查单密码查看。</div>
  <a class="btn" href="<?= sp() ?>">返回首页</a>
</div>
<script>setTimeout(()=>location.reload(),8000)</script>
<?php endif; ?>
<script>
// 撒彩带（成功动效）
(function(){
  if (!document.getElementById('cb')) return;
  var cv = document.createElement('canvas');
  cv.style.cssText = 'position:fixed;left:0;top:0;width:100%;height:100%;pointer-events:none;z-index:9999';
  document.body.appendChild(cv);
  var ctx = cv.getContext('2d');
  cv.width = innerWidth; cv.height = innerHeight;
  var colors = ['#6d5efc','#9b6dff','#12b76a','#f79009','#38bdf8','#f04438'];
  var ps = [];
  for (var i = 0; i < 90; i++) {
    ps.push({
      x: Math.random() * cv.width,
      y: -20 - Math.random() * cv.height * 0.4,
      w: 5 + Math.random() * 6,
      h: 8 + Math.random() * 8,
      vy: 2.2 + Math.random() * 3.4,
      vx: -1.4 + Math.random() * 2.8,
      rot: Math.random() * Math.PI * 2,
      vr: -0.16 + Math.random() * 0.32,
      c: colors[i % colors.length]
    });
  }
  var t0 = Date.now();
  function frame(){
    ctx.clearRect(0, 0, cv.width, cv.height);
    var done = true;
    ps.forEach(function(p){
      p.x += p.vx; p.y += p.vy; p.rot += p.vr;
      if (p.y < cv.height + 30) done = false;
      ctx.save();
      ctx.translate(p.x, p.y);
      ctx.rotate(p.rot);
      ctx.fillStyle = p.c;
      ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
      ctx.restore();
    });
    if (!done && Date.now() - t0 < 4200) requestAnimationFrame(frame);
    else cv.remove();
  }
  frame();
})();

function saveTxt(){
  var txt = document.getElementById('cb') ? document.getElementById('cb').innerText : '';
  if (!txt) return;
  var name = 'card_' + Date.now() + '.txt';
  try{
    var blob = new Blob([txt], {type:'text/plain;charset=utf-8'});
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    document.body.appendChild(a); a.click();
    setTimeout(function(){ URL.revokeObjectURL(a.href); a.remove(); }, 800);
    toast('已保存到下载目录');
  }catch(e){ copyTxt(txt, '已复制到剪贴板'); }
}
</script>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
<?php function offline_view_text(array $o): string {
  // 必须按订单的收款归属读取线下转账配置：平台代收订单应显示平台管理员的收款信息
  $__m = function_exists('order_pay_owner_id') ? order_pay_owner_id($o) : (int)($o['merchant_id'] ?? 0);
  $of = function_exists('mpay_config') ? mpay_config('offline', $__m) : [];
  return offline_pay_info($of, $o['no'], (float)$o['amount']);
} ?>
