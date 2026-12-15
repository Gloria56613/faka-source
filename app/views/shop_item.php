<?php require __DIR__.'/_hd.php'; shop_header($p['title']); ?>
<div style="margin-bottom:14px;color:var(--tx2);font-size:13px"><a href="<?= sp() ?>">首页</a> › <span><?= e($p['title']) ?></span></div>
<div class="item">
  <div class="pic"><?= $p['image'] ? '<img src="'.e($p['image']).'">' : '📦' ?></div>
  <div>
    <div class="panel">
      <h2 style="font-size:19px;display:block"><?= e($p['title']) ?> <?php if($p['delivery_type']==='manual'): ?><span class="st s0">人工发货</span><?php else: ?><span class="st s2">自动发货</span><?php endif; ?></h2>
      <?php if($p['subtitle']): ?><div style="color:var(--tx2);font-size:13px;margin:-8px 0 10px"><?= e($p['subtitle']) ?></div><?php endif; ?>
      <div style="background:linear-gradient(135deg,#fff5f7,#fdf2ff);border-radius:12px;padding:14px 16px;margin:10px 0">
        <div style="display:flex;align-items:baseline;gap:10px">
          <span class="price" style="font-size:30px"><small style="font-size:15px">¥</small><?= money($p['price']) ?></span>
          <?php if((float)$p['orig_price']>(float)$p['price'] && (float)$p['orig_price']>0): ?><span class="orig">原价 ¥<?= money($p['orig_price']) ?></span><?php endif; ?>
        </div>
        <div style="font-size:12px;color:var(--tx2);margin-top:6px">
          已售 <b style="color:var(--c1)"><?= (int)$p['sales'] ?></b> 件
          <?= $p['delivery_type']==='card' ? ' · 剩余 <b style="color:'.($p['stock']<=3?'var(--warn)':'var(--ok)').'">'.(int)$p['stock'].'</b> 件' : ' · 人工发货' ?>
        </div>
        <?php if($p['delivery_type']==='card' && (int)$p['stock'] > 0 && (int)$p['stock'] <= 10): ?>
        <div style="margin-top:9px">
          <div style="height:5px;background:#eef0f7;border-radius:99px;overflow:hidden">
            <div style="height:100%;width:<?= max(6, min(100, round((int)$p['stock'] / 10 * 100))) ?>%;
              background:linear-gradient(90deg,#f79009,#f04438);border-radius:99px"></div>
          </div>
          <div style="font-size:11px;color:var(--warn);margin-top:4px">⚠ 库存紧张，仅剩 <?= (int)$p['stock'] ?> 件，售完即止</div>
        </div>
        <?php endif; ?>
      </div>
      <div class="kv"><b>限购</b><span><?= $p['limit_total']?'总量限购 '.$p['limit_total'].' 件':'不限' ?><?= $p['limit_daily']?' · 每日限购 '.$p['limit_daily'].' 件':'' ?></span></div>
      <div class="kv"><b>下单要求</b><span><?= ['none'=>'无需联系方式','phone'=>'需填写手机号','email'=>'需填写邮箱'][$p['contact_type']] ?><?= $p['need_query_pw']?' · 需设置查单密码':'' ?></span></div>
      <?php
      $__platCollect = function_exists('merchant_uses_platform_collect') && merchant_uses_platform_collect((int)$p['merchant_id']);
      $__platFee = $__platCollect && function_exists('platform_fee_cfg') ? platform_fee_cfg() : ['pct' => 0.0, 'side' => 'buyer'];
      ?>
      <div class="kv"><b>手续费</b><span><?= $p['fee_mode']==='buyer'?'由买家承担（下单时按支付方式计算）':'由商家承担，商品价即实付' ?><?php if($__platCollect): ?> · 平台统一收款<?php if((float)$__platFee['pct'] > 0): ?>，平台手续费 <?= rtrim(rtrim(number_format((float)$__platFee['pct'], 2, '.', ''), '0'), '.') ?>%<?= $__platFee['side']==='buyer'?'（买家承担）':'（商家承担）' ?><?php endif; ?><?php endif; ?></span></div>
      <div class="kv"><b>发货方式</b><span><?= $p['delivery_type']==='manual'?'支付后店主人工处理，凭查单密码在订单查询页查看':'支付成功后系统立即发货' ?></span></div>
      <div style="display:flex;gap:12px;align-items:center;margin-top:18px;flex-wrap:wrap">
        <div class="qty"><button onclick="ch(-1)">−</button><input id="q" type="number" min="1" value="1" onchange="chk()"><button onclick="ch(1)">＋</button></div>
        <button class="btn" style="padding:12px 42px;font-size:16px" onclick="goBuy()" <?= (($p['delivery_type']==='card'&&$p['stock']<=0)||!$pays)?'disabled':'' ?>><?= ($p['delivery_type']==='card'&&$p['stock']<=0)?'已售罄':(!$pays?'暂不可购买':'立即购买') ?></button>
        <button type="button" class="btn ghost sm" onclick="shareItem()">📤 分享</button>
      </div>

      <?php if($p['delivery_type']==='card' && (int)$p['stock'] <= 0): ?>
      <div style="margin-top:14px;background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:14px 16px">
        <div style="font-size:13.5px;color:#92400e;line-height:1.8;font-weight:600">
          📦 该商品暂时缺货，补货后即可购买
        </div>
        <div style="font-size:12.5px;color:#a16207;line-height:1.8;margin-top:4px">
          点下面按钮可以让商家知道有人在等这件商品
        </div>
        <button type="button" class="btn sm" style="margin-top:11px;width:100%;padding:10px;background:#f59e0b;border-color:#f59e0b"
                id="restockBtn" onclick="urgeRestock(this)">
          🔔 催商家补货
        </button>
        <div class="hint" id="restockTip" style="margin-top:7px;text-align:center"></div>
      </div>
      <?php endif; ?>

      <?php if(!$pays): ?>
      <div style="margin-top:14px;background:#fef3f2;border:1px solid #fecdc9;border-radius:12px;padding:14px 16px">
        <div style="font-size:13.5px;color:#b42318;line-height:1.8;font-weight:600">
          🚧 该商户未配置收款信息，暂时无法下单
        </div>
        <div style="font-size:12.5px;color:#b45309;line-height:1.8;margin-top:4px">
          请联系商家配置收款后重试
        </div>
        <button type="button" class="btn err sm" style="margin-top:11px;width:100%;padding:10px"
                id="urgeBtn" onclick="urgeMerchant(this)">
          📣 催商家去配置收款
        </button>
        <div class="hint" id="urgeTip" style="margin-top:7px;text-align:center"></div>
      </div>
      <?php endif; ?>
      <?php if($p['delivery_text']): ?>
      <div style="margin-top:18px;border-top:1px dashed var(--line);padding-top:12px">
        <b style="font-size:13px;color:var(--tx2)">📋 购买须知 / 发货说明</b>
        <div style="font-size:13px;color:#4a5266;margin-top:6px;white-space:pre-wrap"><?= e($p['delivery_text']) ?></div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__.'/_ft.php'; shop_footer(); ?>
<script>
const PID=<?= (int)$p['id'] ?>, STOCK=<?= (int)$p['stock'] ?>, DT='<?= e($p['delivery_type']) ?>';
function ch(n){const i=document.getElementById('q');let v=Math.max(1,(parseInt(i.value)||1)+n);if(DT==='card'&&STOCK>0)v=Math.min(v,STOCK);i.value=v;chk()}
function chk(){const i=document.getElementById('q');let v=parseInt(i.value)||1;if(v<1)v=1;if(DT==='card'&&STOCK>0&&v>STOCK){v=STOCK;toast('库存不足，最多可购 '+STOCK+' 件',1)}i.value=v}
function goBuy(){const q=document.getElementById('q').value;location=<?= json_encode(sp('/order')) ?>+'?p='+PID+'&q='+q}
async function urgeRestock(btn){
  btn.disabled = true;
  var old = btn.textContent;
  btn.textContent = '发送中…';
  try{
    var r = await apiPost('/api/urge_restock', {pid: PID, shop: <?= json_encode((string)(shop_ctx()['slug'] ?? 'main')) ?>});
    var tip = document.getElementById('restockTip');
    if (r && r.ok) {
      tip.innerHTML = '✅ ' + (r.msg || '已通知商家补货');
      tip.style.color = 'var(--ok)';
      btn.textContent = '✔ 已通知商家补货';
    } else {
      tip.innerHTML = (r && r.msg) || '通知失败，请稍后再试';
      tip.style.color = 'var(--err)';
      btn.disabled = false; btn.textContent = old;
    }
  }catch(e){
    btn.disabled = false; btn.textContent = old;
    toast('网络异常', 1);
  }
}
async function urgeMerchant(btn){
  btn.disabled = true;
  var old = btn.textContent;
  btn.textContent = '发送中…';
  try{
    var r = await apiPost('/api/urge_pay', {pid: PID, shop: <?= json_encode((string)(shop_ctx()['slug'] ?? 'main')) ?>});
    var tip = document.getElementById('urgeTip');
    if (r && r.ok) {
      tip.innerHTML = '✅ ' + (r.msg || '已通知商家');
      tip.style.color = 'var(--ok)';
      btn.textContent = '✔ 已通知商家';
    } else {
      tip.innerHTML = (r && r.msg) || '通知失败，请稍后再试';
      tip.style.color = 'var(--err)';
      btn.disabled = false; btn.textContent = old;
    }
  }catch(e){
    btn.disabled = false; btn.textContent = old;
    toast('网络异常', 1);
  }
}
function shareItem(){
  var url = location.href;
  if (navigator.share) {
    navigator.share({title: <?= json_encode($p['title']) ?>, url: url}).catch(function(){});
  } else {
    copyTxt(url, '商品链接已复制，快去分享吧');
  }
}
</script>
