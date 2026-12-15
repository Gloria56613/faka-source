<?php require __DIR__.'/_admin.php';
$super = !empty($super);
admin_header('余额与提现','withdraw');
$mode = setting('wd_mode','auto');
$__wdMin = (float)($wdMin ?? setting('wd_min','10'));
$__pfPct = (float)($pf['pct'] ?? 0);
$__pfSide = (($pf['side'] ?? 'buyer') === 'shop') ? 'shop' : 'buyer';
$__pfSideText = $__pfSide === 'shop' ? '商户承担（从结算金额扣除）' : '买家承担（加到应付金额）';
$__avail = (float)($pbal['available'] ?? 0);
$__applyMax = min($__avail, 20000);
$__platformSection = !empty($platformCollected) || !empty($hasPlatformHistory);
$__showCreate = $super || empty($platformCollected);
$__showDone = $super || empty($platformCollected) || ((float)$done > 0);
$__typeLabels = ['platform'=>'平台代收','auto'=>'自动打款','manual'=>'手动记账'];
$__pLabels = [0=>['待处理','s0'],1=>['打款中','s0'],2=>['已打款','s2'],3=>['已拒绝/失败','s3']];
$__aLabels = [0=>['待处理','s0'],1=>['平台处理中','s0'],2=>['已到账','s2'],3=>['失败','s3']];

/* 商户自收时展示各支付平台提现入口（平台代收商户隐藏） */
$__chs = (empty($platformCollected) && function_exists('channels_all')) ? channels_all() : [];
$__wdGuide = [];
foreach ($__chs as $__c) {
  $k = (string)($__c['kind'] ?? '');
  if ($k === 'epay' || $k === 'epayv2') {
    $__wdGuide[] = ['name'=>($__c['name'] ?? '易支付'), 'url'=>rtrim((string)($__c['api'] ?? ''), '/'),
      'tip'=>'登录该易支付平台商户后台 → 财务中心 → 申请提现/结算'];
  } elseif ($k === 'xunhupay') {
    $__wdGuide[] = ['name'=>'虎皮椒 XunHuPay', 'url'=>'https://www.xunhupay.com',
      'tip'=>'登录虎皮椒控制台 → 结算中心 → 申请提现'];
  } elseif ($k === 'alipay') {
    $__wdGuide[] = ['name'=>'支付宝官方', 'url'=>'https://open.alipay.com',
      'tip'=>'钱实时到你的支付宝余额，无需提现'];
  } elseif ($k === 'wechat') {
    $__wdGuide[] = ['name'=>'微信支付官方', 'url'=>'https://pay.weixin.qq.com',
      'tip'=>'登录商户平台 → 资金管理 → 提现到银行卡'];
  }
}
?>
<?php if (!empty($platformCollected) && !$super): ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #6d5efc;background:linear-gradient(135deg,#f6f4ff,#fff)">
  <h2>💳 平台统一收款已开启</h2>
  <div style="font-size:13.5px;line-height:2;color:#3f3a63">
    <div>买家付款进入<b>平台统一收款通道</b>；平台手续费按 <b><?= e(number_format($__pfPct, 2, '.', '')) ?>%</b> 计取，当前由 <?= e($__pfSideText) ?>，按订单应结算金额计入你的余额。</div>
    <div style="margin-top:6px">本店后台<b>不能修改支付配置</b>；余额可在下方申请提现，由平台管理员审核打款。</div>
    <div class="hint" style="margin-top:8px">申请中金额会先冻结；平台拒绝或打款失败后，额度自动退回可申请余额。如需恢复自行配置收款，请联系平台管理员。</div>
  </div>
</div>
<?php elseif ($super): ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #f79009;background:linear-gradient(135deg,#fffbeb,#fff)">
  <h2>💰 余额与提现（平台管理员）</h2>
  <div style="font-size:13.5px;line-height:2;color:#7c4a03">
    <div>平台代收商户的货款进入平台收款通道并按平台手续费结算；下方<b>「平台代收提现申请」队列</b>集中处理全部商户的余额提现申请。</div>
    <div>商户自收的自动/手动台账仍按原方式在下方管理；平台代收商户不能自行配置支付通道。</div>
    <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn sm" href="/admin/merchants">🏪 管理商户 / 收款方式</a>
      <a class="btn sm ghost" href="/admin/settings">⚙️ 平台手续费与支付设置</a>
    </div>
  </div>
</div>
<?php else: ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #6d5efc;background:linear-gradient(135deg,#f6f4ff,#fff)">
  <h2>💰 你该怎么拿到钱？</h2>
  <div style="font-size:13.5px;line-height:2;color:#3f3a63">
    <div><b>你当前是「商户自收」：货款不经过本站，直接进入你自己绑定的收款商户账户。</b></div>
    <div style="margin-top:8px">
      <b>第一步</b>：在「⚙️ 支付与店铺」里填<b>你自己</b>的商户号和密钥，买家付款就进你的账户。<br>
      <b>第二步</b>：需要现金时，登录你注册的<b>支付平台商户后台</b>自行发起提现。<br>
      <b>第三步</b>：到账后回到本页，用「手动记账」记一笔，方便自己对账。
    </div>
    <div style="margin-top:10px;padding:9px 12px;background:#fff7e6;border-radius:9px;color:#7c4a03;font-size:13px">
      ⚠️ 自收模式下本站不代收货款、不保管资金；<?php if (!empty($hasPlatformHistory)): ?>如你之前有平台代收历史余额，可在下方「平台代收余额」申请提现。<?php endif; ?>
    </div>
    <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn sm" href="/admin/guide">📖 查看完整收款教程</a>
      <a class="btn sm ghost" href="/admin/settings">⚙️ 去配置收款通道</a>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (empty($platformCollected) && $__wdGuide): ?>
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
<?php elseif (empty($platformCollected) && !$__wdGuide): ?>
<div class="panel" style="margin-bottom:16px">
  <h2>🏦 还没有配置收款通道</h2>
  <div class="hint" style="line-height:1.9">
    你还没有配置任何收款通道，买家无法下单。<br>
    建议先看教程，10 分钟就能配好。
  </div>
  <div style="margin-top:12px"><a class="btn" href="/admin/guide">📖 查看配置教程</a></div>
</div>
<?php endif; ?>

<?php if ($super || $__showDone): ?>
<div class="stat">
  <?php if ($super): ?>
  <div class="b"><div class="t">平台易支付余额（实时）</div>
    <div class="v" style="color:var(--ok)"><?= !empty($bal['ok']) ? '¥'.money($bal['money']) : '<span style="font-size:14px;color:var(--err)">未开通代付</span>' ?></div>
    <?php if (empty($bal['ok'])): ?><div class="hint"><?= e($bal['raw']['msg'] ?? '') ?></div><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php if ($__showDone): ?>
  <div class="b"><div class="t">已提现累计（自有/手动台账）</div><div class="v">¥<?= money($done) ?></div></div>
  <?php endif; ?>
  <?php if ($super): ?>
  <div class="b"><div class="t">当前模式</div><div class="v" style="font-size:16px"><?= ($mode === 'auto' && !empty($autoOk)) ? '自动打款（代付）' : '手动记账' ?></div>
    <div class="hint"><?= empty($autoOk) ? '需在易支付开通代付才能自动打款' : '' ?></div></div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($__platformSection): ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #12b76a;background:linear-gradient(135deg,#f2fdf7,#fff)">
  <h2>🏦 平台代收余额</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:10px">
    余额 = 平台代收已结算订单的应结算金额（已付款，含待补发订单） − 申请中/打款中 − 已提现。平台手续费当前 <b><?= e(number_format($__pfPct, 2, '.', '')) ?>%</b>（<?= e($__pfSideText) ?>），订单创建时快照。
  </div>
  <div class="stat" style="margin-bottom:12px">
    <div class="b"><div class="t">累计可结算</div><div class="v">¥<?= money($pbal['earned'] ?? 0) ?></div></div>
    <div class="b"><div class="t">申请中 / 打款中</div><div class="v">¥<?= money($pbal['reserved'] ?? 0) ?></div></div>
    <div class="b"><div class="t">已提现</div><div class="v">¥<?= money($pbal['paid'] ?? 0) ?></div></div>
    <div class="b hl"><div class="t">可申请余额</div><div class="v">¥<?= money($pbal['available'] ?? 0) ?></div></div>
  </div>
  <?php if (empty($platformCollected)): ?>
  <div class="hint" style="margin-bottom:10px">你当前为「商户自收」；以上是历史平台代收余额，仍可申请提现。</div>
  <?php endif; ?>
  <?php if (empty($canApply)): ?>
  <div class="hint" style="margin-bottom:10px;color:#b54708">
    <?= $__avail > 0 ? '可申请余额 ¥'.money($__avail).' 低于最低提现额 ¥'.money($__wdMin).'，暂时无法申请。' : '暂无可申请余额；平台代收订单结算后会显示在这里。' ?>
  </div>
  <?php endif; ?>
  <form onsubmit="return wdApplyGo(event)" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:0 14px">
    <div class="fld"><label>提现方式</label><select name="type" id="atype">
      <option value="alipay">支付宝</option><option value="wxpay">微信</option><option value="bank">银行卡</option></select></div>
    <div class="fld"><label>金额 ¥</label>
      <input name="amount" type="number" step="0.01" min="<?= e(number_format($__wdMin, 2, '.', '')) ?>" max="<?= e(number_format($__applyMax, 2, '.', '')) ?>" required placeholder="如 50.00"></div>
    <div class="fld"><label>收款账号</label><input name="account" required placeholder="支付宝账号/微信OpenID/银行卡号"></div>
    <div class="fld"><label>收款人姓名</label><input name="name" placeholder="填了平台会校验账号一致性"></div>
    <div style="display:flex;align-items:flex-end;padding-bottom:14px"><button class="btn" id="applybtn" <?= empty($canApply) ? 'disabled' : '' ?>>📤 申请提现</button></div>
  </form>
  <div class="hint">提交后金额先冻结为「申请中」；平台管理员审核打款或拒绝。拒绝/失败后额度自动退回可申请余额。</div>
</div>
<?php endif; ?>

<?php if ($__showCreate): ?>
<div class="panel" style="margin-bottom:16px"><h2><?= $super ? '发起提现' : '手动记账' ?></h2>
<?php if ($super): ?>
<div class="sw">
  <span style="font-size:13px;color:var(--tx2)">打款模式：</span>
  <button class="btn sm <?= $mode === 'auto' ? '' : 'ghost' ?>" onclick="setMode('auto')">自动（走平台代付）</button>
  <button class="btn sm <?= $mode === 'manual' ? '' : 'ghost' ?>" onclick="setMode('manual')">手动记账</button>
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
<div style="display:flex;align-items:flex-end;padding-bottom:14px"><button class="btn" id="wdbtn" <?= ($super && empty($autoOk)) ? 'disabled' : '' ?>><?= $super ? '💸 发起提现' : '📝 记一笔' ?></button></div>
</form>
<div class="hint"><?= $super
  ? (!empty($autoOk) ? '自动提现调用平台代付接口（需 ezfp 商户后台已开通「代付 API」），到账后状态自动更新。' : '未启用易支付：可切「手动记账」——你自己在 ezfp 商户后台提现，然后在这里记录台账。')
  : '这里只记录你在自己收款平台提现的台账，便于对账；货款在你的收款平台账户中，请自行到对应平台提现。' ?></div>
</div>
<?php endif; ?>

<div class="panel"><h2><?= $super ? '我的提现记录（自有/手动/历史平台）' : '我的提现记录' ?></h2>
<table class="tbl"><tr><th>单号</th><th>类型</th><th>金额</th><th>方式</th><th>收款账号</th><th>状态</th><th>时间</th><th>操作</th></tr>
<?php foreach ($list as $w):
  $__wMode = (string)($w['mode'] ?? 'manual');
  $__wStatus = (int)$w['status'];
  $__stLabels = ($__wMode === 'platform') ? $__pLabels : $__aLabels;
  $__st = $__stLabels[$__wStatus] ?? ['?','s3'];
?>
<tr>
  <td style="font-family:monospace;font-size:12px"><?= e($w['out_biz_no']) ?></td>
  <td><?= e($__typeLabels[$__wMode] ?? $__wMode) ?></td>
  <td>¥<?= money($w['amount']) ?></td>
  <td><?= ['alipay'=>'支付宝','wxpay'=>'微信','bank'=>'银行卡'][$w['type']] ?? e($w['type']) ?></td>
  <td style="font-size:12px"><?= e($w['account']) ?><?= $w['name'] ? '<br>'.e($w['name']) : '' ?></td>
  <td><span class="st <?= $__st[1] ?>"><?= e($__st[0]) ?></span><?= trim((string)($w['err'] ?? '')) !== '' ? '<div class="hint" style="color:var(--err)">'.e($w['err']).'</div>' : '' ?></td>
  <td style="font-size:12px"><?= e($w['created_at']) ?></td>
  <td style="white-space:nowrap">
    <?php if ($__wMode === 'platform'): ?>
      <?php if ($__wStatus === 0 && !$super): ?>
        <button class="btn sm err" onclick="wdDel(<?= (int)$w['id'] ?>)">取消申请</button>
      <?php endif; ?>
    <?php else: ?>
      <?php if ($__wStatus === 0): ?>
        <?php if ($super && $__wMode === 'auto'): ?><button class="btn sm ok" onclick="wdRun(<?= (int)$w['id'] ?>)">自动打款</button><?php endif; ?>
        <button class="btn sm gray" onclick="mDone(<?= (int)$w['id'] ?>)">线下已付</button>
        <button class="btn sm err" onclick="wdDel(<?= (int)$w['id'] ?>)">删除</button>
      <?php elseif ($__wStatus === 1): ?>
        <?php if ($super && $__wMode === 'auto'): ?><button class="btn sm ghost" onclick="wdPoll(<?= (int)$w['id'] ?>,this)">刷新状态</button><?php endif; ?>
        <?php if ($super): ?><button class="btn sm gray" onclick="mConfirm(<?= (int)$w['id'] ?>)">确认已到账</button><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; if (!$list): ?><tr><td colspan="8" style="text-align:center;color:var(--tx2)">暂无提现记录</td></tr><?php endif; ?>
</table></div>

<?php if ($super): ?>
<div class="panel" style="margin-bottom:16px"><h2>💳 平台代收提现申请（全部商户）</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:10px">
    待处理优先，最多展示最近 200 条。平台代收商户的余额提现需由平台管理员审核：可自动打款（需已配置平台易支付代付）、线下已付、或拒绝（拒绝后额度退回商户可申请余额）。
  </div>
  <?php if (empty($queueAutoOk)): ?>
  <div class="hint" style="margin-bottom:10px;color:#b54708">当前未配置平台易支付代付（或未启用），队列中不显示「自动打款」；可使用「线下已付」或「拒绝」。</div>
  <?php endif; ?>
  <div style="overflow-x:auto">
  <table class="tbl" style="min-width:980px">
    <tr><th>商户</th><th>单号</th><th>金额</th><th>方式 / 收款账号</th><th>状态</th><th>申请时间</th><th>操作</th></tr>
    <?php foreach ($queue as $w):
      $__qSt = (int)$w['status'];
      $__qLabel = $__pLabels[$__qSt] ?? ['?','s3'];
    ?>
    <tr>
      <td>
        <b><?= e($w['username'] ?: ('商户 #'.(int)$w['merchant_id'])) ?></b>
        <div style="font-size:11px;color:var(--tx2)"><?= e($w['shop_name'] ?? '') ?> · #<?= (int)$w['merchant_id'] ?></div>
      </td>
      <td style="font-family:monospace;font-size:12px"><?= e($w['out_biz_no']) ?></td>
      <td>¥<?= money($w['amount']) ?></td>
      <td style="font-size:12px"><?= ['alipay'=>'支付宝','wxpay'=>'微信','bank'=>'银行卡'][$w['type']] ?? e($w['type']) ?><br><?= e($w['account']) ?><?= $w['name'] ? '<br>'.e($w['name']) : '' ?></td>
      <td><span class="st <?= $__qLabel[1] ?>"><?= e($__qLabel[0]) ?></span><?= trim((string)($w['err'] ?? '')) !== '' ? '<div class="hint" style="color:var(--err)">'.e($w['err']).'</div>' : '' ?></td>
      <td style="font-size:12px"><?= e($w['created_at']) ?></td>
      <td style="white-space:nowrap">
        <?php if ($__qSt === 0): ?>
          <?php if (!empty($queueAutoOk)): ?><button class="btn sm ok" onclick="wdRun(<?= (int)$w['id'] ?>)">自动打款</button><?php endif; ?>
          <button class="btn sm gray" onclick="mDone(<?= (int)$w['id'] ?>)">线下已付</button>
          <button class="btn sm err" onclick="openReject(<?= (int)$w['id'] ?>)">拒绝</button>
          <button class="btn sm gray" onclick="wdDel(<?= (int)$w['id'] ?>)">删除</button>
        <?php elseif ($__qSt === 1): ?>
          <button class="btn sm ghost" onclick="wdPoll(<?= (int)$w['id'] ?>,this)">刷新状态</button>
          <button class="btn sm gray" onclick="mConfirm(<?= (int)$w['id'] ?>)">确认已到账</button>
        <?php elseif ($__qSt === 3): ?>
          <button class="btn sm gray" onclick="wdDel(<?= (int)$w['id'] ?>)">删除</button>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; if (!$queue): ?><tr><td colspan="7" style="text-align:center;color:var(--tx2)">暂无平台代收提现申请</td></tr><?php endif; ?>
  </table>
  </div>
</div>
<?php endif; ?>

<div class="modal-bg" id="rejbox"><div class="modal" style="max-width:430px">
  <h3>拒绝平台代收提现申请</h3>
  <div class="hint">拒绝后申请金额会退回商户可申请余额，商户可重新申请。</div>
  <div class="fld"><label>拒绝原因</label><textarea id="rejreason" rows="3" placeholder="例如：收款账号有误，请核对后重新申请"></textarea></div>
  <div style="display:flex;gap:10px;justify-content:flex-end">
    <button class="btn gray" onclick="closeModal('rejbox')">取消</button>
    <button class="btn err" onclick="doReject()">确认拒绝</button>
  </div>
</div></div>

<script>
async function wapi(act,data,cb){
  try{const r=await apiPost('/admin/withdraws?act='+act,data);
    if(r.ok){toast('✅ '+(r.msg||'操作成功'));cb?cb(r):setTimeout(()=>location.reload(),800)}
    else toast(r.msg||'操作失败',1);
  }catch(e){toast('操作失败：'+e.message,1)}}
function wdGo(e){e.preventDefault();const f=Object.fromEntries(new FormData(e.target));
  if(!(parseFloat(f.amount)>0))return toast('请输入正确的提现金额',1),false;
  wapi('create',f);return false}
function wdApplyGo(e){e.preventDefault();const f=Object.fromEntries(new FormData(e.target));
  if(!(parseFloat(f.amount)>0))return toast('请输入正确的提现金额',1),false;
  wapi('apply',f);return false}
async function wdRun(id){if(await askConfirm('确认执行自动打款？将调用平台代付接口转账到该收款账号。'))wapi('run',{id})}
function wdPoll(id,b){b.disabled=true;wapi('poll',{id},()=>{});setTimeout(()=>location.reload(),900)}
async function mDone(id){if(await askConfirm('确认已在线下给该笔打过款？'))wapi('manual_done',{id})}
async function mConfirm(id){if(await askConfirm('确认该笔已经实际打款到账？此操作只会标记为已到账，不会再次发起转账。'))wapi('manual_done',{id})}
async function wdDel(id){if(await askConfirm('确认删除/取消该记录？若取消的是待处理的平台代收申请，额度会退回可申请余额。'))wapi('del',{id})}
function setMode(m){wapi('mode',{mode:m})}
async function saveCfg(){wapi('cfg',{wd_min:document.getElementById('wd_min').value,wd_fee_pct:0})}
var REJID=0;
function openReject(id){REJID=id;var t=document.getElementById('rejreason');if(t)t.value='';openModal('rejbox')}
async function doReject(){
  const rEl=document.getElementById('rejreason');
  const reason=(rEl?rEl.value:'').trim();
  if(!reason)return toast('请填写拒绝原因',1);
  const btn=document.querySelector('#rejbox .btn.err');if(btn)btn.disabled=true;
  const r=await apiPost('/admin/withdraws?act=reject',{id:REJID,reason});
  if(btn)btn.disabled=false;
  if(r.ok){toast('✅ '+(r.msg||'已拒绝'));closeModal('rejbox');setTimeout(()=>location.reload(),600)}
  else toast(r.msg||'操作失败',1);
}
</script>
<?php admin_footer(); ?>
