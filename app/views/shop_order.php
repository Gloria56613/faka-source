<?php require __DIR__.'/_hd.php'; shop_header('订单确认'); ?>
<?php
$__platformCollect = !empty($platformCollect);
$__platPct = (float)($platformCfg['pct'] ?? 0);
$__platSide = (($platformCfg['side'] ?? 'buyer') === 'shop') ? 'shop' : 'buyer';
$__goods = max(0, round((float)$p['price'] * $qty - (float)$discount, 2));
$__platformFee = $__platformCollect ? round($__goods * $__platPct / 100, 2) : 0.0;
?>
<h2 style="margin-bottom:14px">🧾 订单确认</h2>
<form id="of" onsubmit="return submitOrder(event)">
<input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
<input type="hidden" name="qty" value="<?= (int)$qty ?>">
<div class="item">
  <div>
    <div class="panel">
      <div style="display:flex;gap:15px;align-items:center">
        <div class="pic" style="width:76px;min-height:76px;height:76px;font-size:28px;border-radius:14px;flex:none;background:linear-gradient(135deg,#f0f1ff,#f8f2ff);display:flex;align-items:center;justify-content:center;overflow:hidden">
          <?php if($p['image']): ?><img src="<?= e($p['image']) ?>" style="width:100%;height:100%;object-fit:cover"><?php else: ?>📦<?php endif; ?>
        </div>
        <div style="min-width:0">
          <div style="font-weight:700;font-size:15px;letter-spacing:-.01em"><?= e($p['title']) ?></div>
          <?php if($p['subtitle']): ?><div style="font-size:12px;color:var(--tx2);margin-top:3px"><?= e($p['subtitle']) ?></div><?php endif; ?>
          <div style="margin-top:7px;display:flex;align-items:baseline;gap:7px;flex-wrap:wrap">
            <span class="price" style="font-size:18px">¥<?= money($p['price']) ?></span>
            <span style="color:var(--tx2);font-size:12.5px">× <?= (int)$qty ?></span>
            <?php if($p['delivery_type']==='card'): ?><span class="st s2" style="margin-left:2px">自动发货</span><?php endif; ?>
            <?php if($p['delivery_type']==='manual'): ?><span class="st s0" style="margin-left:2px">人工发货</span><?php endif; ?>
          </div>
        </div>
      </div>
      <?php /* 邮箱始终必填：用于交付凭证发信 */ ?>
      <div style="margin-top:18px">
        <div class="fld"><label>接收邮箱 <span class="req">*</span></label>
          <input type="email" name="contact" id="contact" placeholder="example@mail.com" required autocomplete="email">
          <div class="hint" style="margin-top:4px">支付成功后，卡密会发送到该邮箱，同时在本页显示</div></div>
        <?php if($p['need_query_pw']): ?>
        <div class="fld"><label>查单密码 <span class="req">*</span></label><input type="text" name="query_pw" id="query_pw" placeholder="4-12位，用于订单查询页查看发货结果" minlength="4" maxlength="12"><div class="hint">请妥善保存，支付后可凭订单号+此密码查询卡密</div></div>
        <?php endif; ?>
      </div>
    </div>
    <div class="panel" style="margin-top:16px">
      <h2>支付方式</h2>
      <?php if(!$pays): ?>
      <div class="empty" style="padding:26px 16px">
        <div class="ic">🚧</div>
        <div style="font-size:14px;font-weight:700;color:var(--tx);margin-bottom:8px">该商户未配置收款信息</div>
        <div style="font-size:13px;color:var(--tx2);line-height:1.8;max-width:340px;margin:0 auto">
          请联系商家配置收款后重试。<br>
          商户可在「支付与店铺 → 我的收款通道」中添加自己的支付账号。
        </div>
      </div>
      <?php else: ?>
      <div class="pays" id="pays">
        <?php $i=0; foreach($pays as $k=>$v): $first = ($i === 0); $i++; ?>
        <label class="pm <?= $first?'on':'' ?>" data-m="<?= e($k) ?>" data-fee="<?= (float)$v['fee'] ?>">
          <input type="radio" name="pay_method" value="<?= e($k) ?>" hidden <?= $first?'checked':'' ?>>
          <span class="ic <?= $v['icon']==='wechat'?'wechat':($v['icon']==='bank'?'bank':'alipay') ?>"><?= ['alipay'=>'支','wechat'=>'微','bank'=>'银'][$v['icon']] ?></span>
          <span><span class="nm"><?= e($v['name']) ?></span><br><span class="fee"><?= $v['fee']>0?('含手续费 '.$v['fee'].'%'):'无手续费' ?></span></span>
          <span class="rd"></span>
        </label>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="sum">
    <div class="panel">
      <h2>费用明细</h2>
      <div class="coupon-row">
        <input type="text" id="coupon" placeholder="优惠券代码" value="<?= e(post('coupon', get('coupon'))) ?>">
        <button type="button" class="btn sm ghost" onclick="applyCoupon()">使用</button>
      </div>
      <?php $clabel = $coupon ? (($coupon['type']==='discount') ? $coupon['value'].'折券' : '减'.money($coupon['value']).'元券') : ''; ?>
      <div class="line" id="l-coupon-row" style="<?= $coupon?'':'display:none' ?>"><span>优惠券（<?= e($clabel) ?>）</span><span style="color:var(--ok)" id="l-coupon">-¥<?= money($discount) ?></span></div>
      <div class="line"><span>商品小计</span><span id="l-sub">¥<?= money($p['price']*$qty) ?></span></div>
      <div class="line"><span>支付手续费<?= $p['fee_mode']==='shop'?'（商家承担）':'' ?></span><span id="l-fee">¥0.00</span></div>
      <?php if($__platformCollect && $__platSide === 'buyer'): ?>
      <div class="line"><span>平台手续费</span><span id="l-platform">¥<?= money($__platformFee) ?></span></div>
      <?php endif; ?>
      <div class="line total"><span>应付金额</span><span class="price" id="l-total">¥<?= money($p['price']*$qty-$discount) ?></span></div>
      <button class="btn block" id="sb" style="margin-top:16px;font-size:15px;padding:14px" <?= $pays?'':'disabled' ?>>确认支付</button>
      <div class="hint" style="text-align:center;margin-top:10px">下单即表示已阅读并同意<a href="<?= sp('/notice') ?>" style="color:var(--c1)">《购买说明》</a></div>
      <div class="hint" style="text-align:center;margin-top:4px">订单创建后请在 <b>2 小时</b> 内完成支付，超时自动关闭</div>
    </div>
  </div>
</div>
</form>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
<script>
window.CSRF='<?= csrf_token() ?>';
const PRICE=<?= (float)$p['price'] ?>, QTY=<?= (int)$qty ?>; let DISC=<?= (float)$discount ?>; const FEEMODE='<?= e($p['fee_mode']) ?>';
const COLLECT_MODE=<?= $__platformCollect ? 'true' : 'false' ?>;
const PLATFORM_PCT=<?= json_encode((float)$__platPct) ?>;
const PLATFORM_SIDE=<?= json_encode((string)$__platSide) ?>;
let COUPON_NAME=<?= json_encode($clabel) ?>;
function money2(n){return Math.round((Number(n)+Number.EPSILON)*100)/100}
document.querySelectorAll('.pm').forEach(el=>el.onclick=()=>{document.querySelectorAll('.pm').forEach(x=>x.className='pm');el.className='pm on';el.querySelector('input').checked=true;calc()});
function calc(){
  const on=document.querySelector('.pm.on');let fee=0;
  const goods=Math.max(0,money2(PRICE*QTY-DISC));
  if(on){fee=money2(goods*parseFloat(on.dataset.fee)/100)}
  const pf=COLLECT_MODE?money2(goods*PLATFORM_PCT/100):0;
  document.getElementById('l-fee').textContent='¥'+fee.toFixed(2);
  const pfEl=document.getElementById('l-platform');if(pfEl)pfEl.textContent='¥'+pf.toFixed(2);
  const t=goods+(FEEMODE==='buyer'?fee:0)+(COLLECT_MODE&&PLATFORM_SIDE==='buyer'?pf:0);
  document.getElementById('l-total').textContent='¥'+money2(t).toFixed(2);
}
async function applyCoupon(){
  const code=document.getElementById('coupon').value.trim();
  const prev=DISC;
  try{
    const q=await fetch('/api/calc?p=<?= (int)$p['id'] ?>&q='+QTY+'&coupon='+encodeURIComponent(code)+'&shop='+encodeURIComponent(<?= json_encode((string)(shop_ctx()['slug'] ?? 'main')) ?>)).then(x=>x.json());
    if(!q.ok)return toast(q.msg||'计算失败',1);
    DISC=parseFloat(q.discount);COUPON_NAME=q.coupon_name;
    document.getElementById('l-coupon').textContent='-¥'+DISC.toFixed(2);
    const row=document.getElementById('l-coupon-row');
    if(DISC>0){row.style.display='';row.firstElementChild.textContent='优惠券（'+COUPON_NAME+'）'}
    else row.style.display='none';
    calc();
    if(code&&DISC<=0&&prev<=0)toast('优惠券无效或未达门槛',1);
    else if(code)toast('优惠券已应用，立减 ¥'+DISC.toFixed(2));
  }catch(e){toast('网络异常',1)}
}
calc();
async function submitOrder(ev){
  ev.preventDefault();const fd=new FormData(ev.target);
  fd.set('coupon',document.getElementById('coupon').value.trim());
  const c=document.getElementById('contact'),q=document.getElementById('query_pw');
  if(c&&!c.value.trim())return toast(c.placeholder,1),false;
  if(c&&c.type==='text'&&/邮箱/.test(c.previousElementSibling?.textContent||'')&&!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(c.value))return toast('请输入正确的邮箱',1),false;
  if(c&&/手机号/.test(c.previousElementSibling?.textContent||'')&&!/^1[3-9]\d{9}$/.test(c.value))return toast('请输入正确的手机号',1),false;
  if(q&&q.value.trim().length<4)return toast('查单密码至少4位',1),false;
  const sb=document.getElementById('sb');sb.disabled=true;sb.textContent='提交中...';
  try{
    fd.append('reuse','1');
    fd.append('shop', <?= json_encode((string)(shop_ctx()['slug'] ?? 'main')) ?>);
    const r=await apiPost('/pay/create',fd);
    if(r.ok&&r.redirect){location.href=r.redirect;return false}
    toast(r.msg||'下单失败',1);sb.disabled=false;sb.textContent='确认支付';
  }catch(e){toast('网络异常，请重试',1);sb.disabled=false;sb.textContent='确认支付'}
  return false;
}
</script>
