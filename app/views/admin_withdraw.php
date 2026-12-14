<?php require __DIR__.'/_admin.php';
$super = function_exists('is_super') ? is_super() : false;
admin_header('余额与提现','withdraw');
$mode = setting('wd_mode','auto');
/* 按当前登录商户读易支付配置（超管看自己，商户看自己） */
$__wdMid = function_exists('effective_mid') ? effective_mid() : 0;
$epay = function_exists('mpay_config') ? mpay_config('epay', $__wdMid) : [];
$auto_ok = !empty($epay['enabled']);
?>
<?php
/* 根据商户实际配置的通道，给出对应的提现去向 */
$__chs = function_exists('channels_all') ? channels_all() : [];
$__wdGuide = [];
foreach ($__chs as $__c) {
  $k = (string)($__c['kind'] ?? '');
  if ($k === 'epay' || $k === 'epayv2') {
    $__wdGuide[] = ['name' => ($__c['name'] ?? '易支付'), 'url' => rtrim((string)($__c['api'] ?? ''), '/'),
      'tip' => '登录该易支付平台商户后台 → 财务中心 → 申请提现/结算'];
  } elseif ($k === 'xunhupay') {
    $__wdGuide[] = ['name' => '虎皮椒 XunHuPay', 'url' => 'https://www.xunhupay.com',
      'tip' => '登录虎皮椒控制台 → 结算中心 → 申请提现'];
  } elseif ($k === 'alipay') {
    $__wdGuide[] = ['name' => '支付宝官方', 'url' => 'https://open.alipay.com',
      'tip' => '钱实时到你的支付宝余额，无需提现'];
  } elseif ($k === 'wechat') {
    $__wdGuide[] = ['name' => '微信支付官方', 'url' => 'https://pay.weixin.qq.com',
      'tip' => '登录商户平台 → 资金管理 → 提现到银行卡'];
  }
}
?>
<?php
/* 根据商户实际配置的通道，给出对应的提现去向 */
$__chs = function_exists('channels_all') ? channels_all() : [];
$__wdGuide = [];
foreach ($__chs as $__c) {
  $k = (string)($__c['kind'] ?? '');
  if ($k === 'epay' || $k === 'epayv2') {
    $__wdGuide[] = ['name' => ($__c['name'] ?? '易支付'), 'url' => rtrim((string)($__c['api'] ?? ''), '/'),
      'tip' => '登录该易支付平台商户后台 → 财务中心 → 申请提现/结算'];
  } elseif ($k === 'xunhupay') {
    $__wdGuide[] = ['name' => '虎皮椒 XunHuPay', 'url' => 'https://www.xunhupay.com',
      'tip' => '登录虎皮椒控制台 → 结算中心 → 申请提现'];
  } elseif ($k === 'alipay') {
    $__wdGuide[] = ['name' => '支付宝官方', 'url' => 'https://open.alipay.com',
      'tip' => '钱实时到你的支付宝余额，无需提现'];
  } elseif ($k === 'wechat') {
    $__wdGuide[] = ['name' => '微信支付官方', 'url' => 'https://pay.weixin.qq.com',
      'tip' => '登录商户平台 → 资金管理 → 提现到银行卡'];
  }
}
?>


<?php if (empty($super)): ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #6d5efc;background:linear-gradient(135deg,#f6f4ff,#fff)">
  <h2>💰 你该怎么拿到钱？</h2>
  <div style="font-size:13.5px;line-height:2;color:#3f3a63">
    <div><b>你的货款不经过本站，直接进入你自己绑定的收款商户账户。</b></div>
    <div style="margin-top:8px">
      <b>第一步</b>：在「⚙️ 支付与店铺」里填<b>你自己</b>的商户号和密钥，买家付款就进你的账户。<br>
      <b>第二步</b>：需要现金时，登录你注册的<b>支付平台商户后台</b>自行发起提现。<br>
      <b>第三步</b>：到账后回到本页，用「手动记账」记一笔，方便自己对账。
    </div>
    <div style="margin-top:10px;padding:9px 12px;background:#fff7e6;border-radius:9px;color:#7c4a03;font-size:13px">
      ⚠️ 本站只提供发卡服务与收款配置，<b>不代收货款、不保管资金、无法代你提现</b>。<br>
      开通第三方支付可能产生的费用（开户费/手续费等）由该平台收取，<b>与本平台无关</b>。
    </div>
    <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn sm" href="/admin/guide">📖 查看完整收款教程</a>
      <a class="btn sm ghost" href="/admin/settings">⚙️ 去配置收款通道</a>
    </div>
  </div>
</div>
<?php else: ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #f79009;background:linear-gradient(135deg,#fffbeb,#fff)">
  <h2>💰 关于提现（平台方）</h2>
  <div style="font-size:13.5px;line-height:2;color:#7c4a03">
    <div><b>本站只提供发卡服务与收款配置，不代收货款、不保管资金。</b></div>
    <div>买家的钱直接进入<b>各商户自己绑定的收款账户</b>，因此：</div>
    <div style="margin-top:6px">
      ✅ 提现由各商户自行登录其支付平台后台操作<br>
      ✅ 平台代付功能需在你自己的易支付账号开通后才能自动打款<br>
      ✅ 开通第三方支付的任何费用由该平台收取，与本平台无关
    </div>
    <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn sm" href="/admin/guide">📖 查看完整收款教程</a>
      <a class="btn sm ghost" href="/admin/merchants">🏪 管理商户</a>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($__wdGuide): ?>
<div class="panel" style="margin-bottom:16px">
  <h2>🏦 你的钱在哪里？</h2>
  <div class="hint" style="margin-bottom:10px">根据你配置的收款通道，钱分别在这些平台里</div>
  <div style="display:grid;gap:9px">
    <?php foreach ($__wdGuide as $g): ?>
    <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:#f8f9ff;border:1px solid var(--line);border-radius:11px;flex-wrap:wrap">
      <div style="flex:1;min-width:180px">
        <b style="font-size:13.5px"><?= e($g['name']) ?></b>
        <div style="font-size:12px;color:var(--tx2);margin-top:3px"><?= e($g['tip']) ?></div>
      </div>
      <?php if ($g['url']): ?>
      <a class="btn sm ghost" href="<?= e($g['url']) ?>" target="_blank" rel="noopener">前往提现 →</a>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php else: ?>
<div class="panel" style="margin-bottom:16px">
  <h2>🏦 还没有配置收款通道</h2>
  <div class="hint" style="line-height:1.9">
    你还没有配置任何收款通道，买家无法下单。<br>
    建议先看教程，10 分钟就能配好。
  </div>
  <div style="margin-top:12px"><a class="btn" href="/admin/guide">📖 查看配置教程</a></div>
</div>
<?php endif; ?>

<div class="stat">
  <?php if (!empty($super)): ?>
  <div class="b"><div class="t">平台易支付余额（实时）</div>
    <div class="v" style="color:var(--ok)"><?= $bal['ok'] ? '¥'.money($bal['money']) : '<span style="font-size:14px;color:var(--err)">未开通代付</span>' ?></div>
    <?php if(!$bal['ok']): ?><div class="hint"><?= e($bal['raw']['msg'] ?? '') ?></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <div class="b"><div class="t"><?= empty($super)?'本次已提现累计':'平台已提现累计' ?></div><div class="v">¥<?= money($done) ?></div></div>
  <div class="b"><div class="t">当前模式</div><div class="v" style="font-size:16px"><?= $mode==='auto'&&$auto_ok ? '自动打款（代付）' : '手动记账' ?></div>
    <div class="hint"><?= !empty($super) && !$auto_ok ? '需在易支付开通代付才能自动打款' : '' ?></div></div>
</div>

<div class="panel" style="margin-bottom:16px"><h2><?= $super ? '发起提现' : '手动记账' ?></h2>
<?php if ($super): ?>
<div class="sw">
  <span style="font-size:13px;color:var(--tx2)">打款模式：</span>
  <button class="btn sm <?= $mode==='auto'?'':'ghost' ?>" onclick="setMode('auto')">自动（走平台代付）</button>
  <button class="btn sm <?= $mode==='manual'?'':'ghost' ?>" onclick="setMode('manual')">手动记账</button>
  <span style="flex:1"></span>
  <span style="font-size:13px;color:var(--tx2)">单笔限额 ≥ <input id="wd_min" type="number" step="0.01" value="<?= e(setting('wd_min','10')) ?>" style="width:90px;padding:4px 8px"> 元</span>
  <button class="btn sm ghost" onclick="saveCfg()">保存限额</button>
</div>
<?php endif; ?>
<form onsubmit="return wdGo(event)" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:0 14px">
<div class="fld"><label>提现方式</label><select name="type" id="wtype">
  <option value="alipay">支付宝</option><option value="wxpay">微信</option><option value="bank">银行卡</option></select></div>
<div class="fld"><label>金额 ¥</label><input name="amount" type="number" step="0.01" min="<?= e(setting('wd_min','10')) ?>" required placeholder="如 50.00"></div>
<div class="fld"><label>收款账号</label><input name="account" required placeholder="支付宝账号/微信OpenID/银行卡号"></div>
<div class="fld"><label>收款人姓名</label><input name="name" placeholder="填了平台会校验账号一致性"></div>
<div style="display:flex;align-items:flex-end;padding-bottom:14px"><button class="btn" id="wdbtn" <?= ($super && !$auto_ok) ? 'disabled' : '' ?>><?= $super ? '💸 发起提现' : '📝 记一笔' ?></button></div>
</form>
<div class="hint"><?= $super ? ($auto_ok ? '自动提现调用平台代付接口（需 ezfp 商户后台已开通「代付 API」），到账后状态自动更新。' : '未启用易支付：可切「手动记账」——你自己在 ezfp 商户后台提现，然后在这里记录台账。') : '这里只记录你在自己收款平台提现的台账，便于对账；货款在你的收款平台账户中，请自行到对应平台提现。' ?></div>
</div>

<div class="panel"><h2>提现记录</h2>
<table class="tbl"><tr><th>单号</th><th>金额</th><th>方式</th><th>收款账号</th><th>状态</th><th>时间</th><th>操作</th></tr>
<?php foreach($list as $w): ?>
<tr><td style="font-family:monospace;font-size:12px"><?= e($w['out_biz_no']) ?></td>
<td>¥<?= money($w['amount']) ?></td>
<td><?= ['alipay'=>'支付宝','wxpay'=>'微信','bank'=>'银行卡'][$w['type']] ?? $w['type'] ?></td>
<td style="font-size:12px"><?= e($w['account']) ?><?= $w['name'] ? '<br>'.e($w['name']) : '' ?></td>
<td><?php $m=[0=>['待处理','s0'],1=>['平台处理中','s0'],2=>['已到账','s2'],3=>['失败','s3']][$w['status']] ?? ['?','s3']; ?>
  <span class="st <?= $m[1] ?>"><?= $m[0] ?></span><?= $w['err'] ? '<div class="hint" style="color:var(--err)">'.e($w['err']).'</div>' : '' ?></td>
<td style="font-size:12px"><?= e($w['created_at']) ?></td>
<td style="white-space:nowrap">
<?php if($w['status']==0): ?><?php if($super): ?><button class="btn sm ok" onclick="wdRun(<?= (int)$w['id'] ?>)">打款</button><?php endif; ?>
<button class="btn sm gray" onclick="mDone(<?= (int)$w['id'] ?>)">线下已付</button>
<button class="btn sm err" onclick="act('/admin/withdraws?act=del',{id:<?= (int)$w['id'] ?>})">删除</button>
<?php elseif($w['status']==1): ?><?php if($super): ?><button class="btn sm ghost" onclick="wdPoll(<?= (int)$w['id'] ?>,this)">刷新状态</button><?php endif; ?>
<?php elseif($w['status']==3): ?><?php if($super): ?><button class="btn sm ghost" onclick="wdRun(<?= (int)$w['id'] ?>)">重试</button><?php endif; ?><?php endif; ?>
</td></tr>
<?php endforeach; if(!$list): ?><tr><td colspan="7" style="text-align:center;color:var(--tx2)">暂无提现记录</td></tr><?php endif; ?>
</table></div>
<script>
async function wapi(act,data,cb){
  try{const r=await apiPost('/admin/withdraws?act='+act,data);
    if(r.ok){toast('✅ '+(r.msg||'操作成功'));cb?cb(r):setTimeout(()=>location.reload(),800)}
    else toast(r.msg||'操作失败',1);
  }catch(e){toast('操作失败：'+e.message,1)}}
function wdGo(e){e.preventDefault();wapi('create',Object.fromEntries(new FormData(e.target)));return false}
function wdRun(id){wapi('run',{id})}function wdPoll(id,b){b.disabled=true;wapi('poll',{id},()=>{});setTimeout(()=>location.reload(),900)}
async function mDone(id){if(await askConfirm('确认已在线下给该笔打过款？'))wapi('manual_done',{id})}
function setMode(m){wapi('mode',{mode:m},()=>{})}
async function saveCfg(){wapi('cfg',{wd_min:document.getElementById('wd_min').value,wd_fee_pct:0},()=>{})}
</script>
<?php admin_footer(); ?>
