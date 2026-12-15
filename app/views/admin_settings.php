<?php require __DIR__.'/_admin.php'; admin_header('支付与店铺设置','settings');
$ep = json_decode($s['pay_epay'] ?: '{}', true) ?: [];
$al = json_decode($s['pay_alipay'] ?: '{}', true) ?: [];
$wx = json_decode($s['pay_wechat'] ?: '{}', true) ?: [];
$of = json_decode($s['pay_offline'] ?: '{}', true) ?: [];
function ck(array $a, string $k, $d = '') { return $a[$k] ?? $d; }
function ckin(array $a, string $k) { return !empty($a[$k]) ? 'checked' : ''; }
?>
<?php
$__m = merchant(); $me = $__m ?: []; $__url = $__m ? shop_url($__m) : base_url();
$__lockedPay = function_exists('channels_platform_locked') ? channels_platform_locked() : false;
$__pf = function_exists('platform_fee_cfg') ? platform_fee_cfg() : ['pct'=>(float)setting('platform_fee_pct','0'), 'side'=>(string)setting('platform_fee_side','buyer')];
$__pfPct = (float)($__pf['pct'] ?? 0);
$__pfSide = (($__pf['side'] ?? 'buyer') === 'shop') ? 'shop' : 'buyer';
?>
<div class="panel" style="margin-bottom:16px;background:linear-gradient(135deg,#f6f4ff,#fbf8ff);border:1px solid #e3ddff">
  <h2>🔗 你的店铺地址</h2>
  <div style="display:flex;gap:9px;align-items:center;flex-wrap:wrap">
    <input value="<?= e($__url) ?>" readonly onclick="this.select()"
      style="flex:1;min-width:220px;font-family:ui-monospace,monospace;font-size:13px;background:#fff">
    <a class="btn sm ghost" href="<?= e($__url) ?>" target="_blank">打开店铺</a>
  </div>
  <div class="hint" style="margin-top:8px">这是买家用来看你商品的地址，可直接发到朋友圈/群里。每个商户的地址不同，数据完全独立。</div>
</div>
<form id="sf">
<div class="panel" style="margin-bottom:16px"><h2>店铺信息</h2>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
<div class="fld"><label>店铺名称</label><input name="shop_name" value="<?= e($s['shop_name'] ?: '梦璃发卡网') ?>"></div>
<?= img_field('shop_logo', $s['shop_logo'], ['label'=>'店铺 Logo','hint'=>'建议正方形 200×200，会显示在顶部和浏览器标签图标','ratio'=>'1/1']) ?>
<div class="fld" style="grid-column:1/-1"><label>首页公告（支持换行）</label><textarea name="shop_notice" rows="2"><?= e($s['shop_notice']) ?></textarea></div>
<div class="fld"><label>页脚版权（留空自动生成）</label><input name="shop_footer" value="<?= e($s['shop_footer']) ?>"></div>
</div></div>

<?php if ($__lockedPay): ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #f79009;background:linear-gradient(135deg,#fffbeb,#fff)">
  <h2>🔒 本店已开启「平台统一收款」</h2>
  <div style="font-size:13.5px;line-height:2;color:#7c4a03">
    <div>买家付款将进入<b>平台管理员统一收款通道</b>，按订单应结算金额计入你的余额；本店后台<b>不能修改支付配置</b>。</div>
    <div style="margin-top:6px">当前平台手续费：<b><?= e(number_format($__pfPct, 2, '.', '')) ?>%</b>，由 <b><?= $__pfSide === 'shop' ? '商户（从结算金额扣除）' : '买家（加到应付金额）' ?></b> 承担。</div>
    <div class="hint" style="margin-top:8px">提现请前往 <a href="/admin/withdraws" style="color:var(--c1)">余额与提现</a> 申请余额提现。如需恢复自行配置收款，请联系平台管理员将收款方式切回「商户自收」。</div>
  </div>
</div>
<?php endif; ?>

<?php if (is_super()): ?>
<div class="panel" style="margin-bottom:16px;border-left:4px solid #6d5efc;background:linear-gradient(135deg,#f6f4ff,#fff)">
  <h2>💳 平台手续费（仅平台管理员可配置）</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:10px">
    仅对「平台代收」商户的订单生效：平台手续费 = 商品小计（优惠后）× 费率；订单创建时按此费率快照结算，之后调整不影响历史订单。
  </div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
    <div class="fld"><label>平台手续费率 %（0-100，支持小数）</label>
      <input name="platform_fee_pct" type="number" min="0" max="100" step="0.01" value="<?= e(number_format($__pfPct, 2, '.', '')) ?>">
      <div class="hint">例如 2.5 表示 2.5%；超过 0-100 范围会按边界保存</div>
    </div>
    <div class="fld"><label>手续费承担方</label>
      <select name="platform_fee_side">
        <option value="buyer" <?= $__pfSide === 'buyer' ? 'selected' : '' ?>>买家承担（加到买家应付金额）</option>
        <option value="shop" <?= $__pfSide === 'shop' ? 'selected' : '' ?>>商户承担（从商户结算金额扣除）</option>
      </select>
    </div>
  </div>
  <div class="hint">仅平台管理员可见、可保存；非平台管理员提交这些字段会被忽略。</div>
</div>
<?php endif; ?>

<?php /* ===== 我的公告（商户自己发布，前台展示）===== */ ?>
<div class="panel" style="margin-bottom:16px">
  <h2>📢 我的店铺公告</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:12px">
    这里发布的是<b>你自己店铺</b>的公告，显示在你店铺首页，买家能看到。<br>
    和平台公告不同：平台公告是平台方发给你看的，你这里的公告是发给买家看的。
  </div>
  <div id="myAnnList" style="display:grid;gap:9px;margin-bottom:12px"></div>
  <div style="display:flex;gap:8px">
    <button type="button" class="btn sm" onclick="annAdd()">＋ 发布新公告</button>
    <button type="button" class="btn sm ghost" onclick="annUseTpl()">📋 用合规模板</button>
  </div>
  <div class="hint" style="margin-top:9px">建议说明：虚拟商品性质、发货方式、售后范围、联系方式</div>
</div>

<?php /* ===== 默认合规文案 ===== */ ?>
<div class="panel" style="margin-bottom:16px">
  <h2>⚠️ 购买须知与免责声明</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:12px">
    买家下单前会看到这段提示。留空则使用系统默认文案（虚拟商品不退只换）。
  </div>
  <div class="fld">
    <label>下单前提示（显示在商品下单页）</label>
    <textarea name="buy_tips" rows="3" placeholder="下单前请先联系商家确认库存与版本"><?= e($s['buy_tips'] ?? '') ?></textarea>
  </div>
</div>

<?php /* ===== 联系方式 ===== */ ?>
<div class="panel" style="margin-bottom:16px">
  <h2>💬 联系商家</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:12px">
    买家点「联系商家」时能看到这些信息。<b>邮箱为必填</b>，会自动带上你注册时填的邮箱。
  </div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
    <div class="fld"><label>联系邮箱 <span class="req">*</span></label>
      <input name="shop_email" value="<?= e($s['shop_email'] ?: ($me['email'] ?? '')) ?>" placeholder="buyer@example.com">
      <div class="hint">买家联系你时首选方式，必填</div>
    </div>
    <div class="fld"><label>联系 QQ</label>
      <input name="shop_contact" value="<?= e($s['shop_contact']) ?>" placeholder="选填，如 12345678"></div>
    <div class="fld"><label>微信号</label>
      <input name="shop_wechat" value="<?= e($s['shop_wechat'] ?? '') ?>" placeholder="选填"></div>
    <div class="fld"><label>客服 QQ 群</label>
      <input name="shop_qqgroup" value="<?= e($s['shop_qqgroup'] ?? '') ?>" placeholder="选填"></div>
  </div>
</div>

<?php if (!$__lockedPay): ?>
<div class="panel" style="margin-bottom:16px"><h2>① 易支付通道（推荐 · 一个接口同时支持支付宝+微信，含扫码/跳转）</h2>
<label class="sw"><input type="checkbox" name="epay_enabled" value="1" <?= ckin($ep,'enabled') ?>> 启用易支付聚合通道</label>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
<div class="fld"><label>接口地址</label><input name="epay_api" value="<?= e(ck($ep,'api')) ?>" placeholder="https://pay.xxx.com"></div>
<div class="fld"><label>商户 ID (pid)</label><input name="epay_pid" value="<?= e(ck($ep,'pid')) ?>"></div>
<div class="fld" style="grid-column:1/-1"><label>商户密钥 (key)</label><input name="epay_key" value="<?= e(ck($ep,'key')) ?>" type="password"></div>
<div class="fld" style="grid-column:1/-1"><label>平台 RSA 公钥（新版易支付回调验签用，老平台留空走 MD5）</label><textarea name="epay_pubkey" rows="2" placeholder="MIIBIjANBgkq..."><?= e(ck($ep,'pubkey')) ?></textarea></div>
<div class="fld"><label><input type="checkbox" name="epay_use_alipay" value="1" <?= ckin($ep,'use_alipay') ?>> 提供支付宝</label> 手续费 % <input name="epay_fee_alipay" type="number" step="0.1" value="<?= e(ck($ep,'fee_alipay',0)) ?>" style="width:90px"></div>
<div class="fld"><label><input type="checkbox" name="epay_use_wxpay" value="1" <?= ckin($ep,'use_wxpay') ?>> 提供微信支付</label> 手续费 % <input name="epay_fee_wxpay" type="number" step="0.1" value="<?= e(ck($ep,'fee_wxpay',0)) ?>" style="width:90px"></div>
</div>
<div class="hint">通用易支付协议（彩虹云/各大公益或自建 epay 均兼容），回调地址无需填写，自动为 <b><?= e(isset($_SERVER['HTTP_HOST'])?('https://'.$_SERVER['HTTP_HOST']):'') ?>/pay/notify</b>，在支付平台填即可。</div></div>

<div class="panel" style="margin-bottom:16px"><h2>② 支付宝官方（开放平台 RSA2 · 当面付扫码 / 电脑网站）</h2>
<label class="sw"><input type="checkbox" name="alipay_enabled" value="1" <?= ckin($al,'enabled') ?>> 启用支付宝官方接口</label>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
<div class="fld"><label>APPID</label><input name="alipay_app_id" value="<?= e(ck($al,'app_id')) ?>"></div>
<div class="fld"><label>模式</label><select name="alipay_mode">
<option value="qrpay" <?= ck($al,'mode','qrpay')==='qrpay'?'selected':'' ?>>当面付·扫码（个人可申请的，需签约当面付）</option>
<option value="pagepay" <?= ck($al,'mode')==='pagepay'?'selected':'' ?>>电脑网站支付（跳收银台）</option></select></div>
<div class="fld" style="grid-column:1/-1"><label>应用私钥 (RSA2)</label><textarea name="alipay_private_key" rows="3" placeholder="MIIEvQ...  一行连续串或带-----BEGIN都可以"><?= e(ck($al,'private_key')) ?></textarea></div>
<div class="fld" style="grid-column:1/-1"><label>支付宝公钥（验签回调）</label><textarea name="alipay_public_key" rows="2"><?= e(ck($al,'public_key')) ?></textarea></div>
<div class="fld"><label>手续费 %</label><input name="alipay_fee" type="number" step="0.1" value="<?= e(ck($al,'fee',0)) ?>" style="width:90px"></div>
</div></div>

<div class="panel" style="margin-bottom:16px"><h2>③ 微信支付官方 V2（NATIVE 扫码）</h2>
<label class="sw"><input type="checkbox" name="wechat_enabled" value="1" <?= ckin($wx,'enabled') ?>> 启用微信官方接口（需要已开通商户号 + 关联 AppID）</label>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
<div class="fld"><label>AppID</label><input name="wechat_appid" value="<?= e(ck($wx,'appid')) ?>"></div>
<div class="fld"><label>商户号 mch_id</label><input name="wechat_mch_id" value="<?= e(ck($wx,'mch_id')) ?>"></div>
<div class="fld"><label>APIv2 密钥</label><input name="wechat_api_key" type="password" value="<?= e(ck($wx,'api_key')) ?>"></div>
<div class="fld"><label>手续费 %</label><input name="wechat_fee" type="number" step="0.1" value="<?= e(ck($wx,'fee',0)) ?>" style="width:90px"></div>
</div>
<div class="hint">回调域名需与站点一致；未装商户证书也可用 V2 KEY 版（本系统用的就是 V2 协议）。</div></div>

<div class="panel" style="margin-bottom:16px"><h2>④ 线下/转账汇款（兜底，永远能收钱）</h2>
<label class="sw"><input type="checkbox" name="offline_enabled" value="1" <?= ckin($of,'enabled') ?>> 启用线下转账（买家转账→店主后台手动发货）</label>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
<div class="fld"><label>收款人姓名</label><input name="offline_name" value="<?= e(ck($of,'account_name')) ?>"></div>
<div class="fld"><label>收款账号（银行卡/支付宝号/微信号）</label><input name="offline_no" value="<?= e(ck($of,'account_no')) ?>"></div>
<div class="fld"><label>开户行/说明</label><input name="offline_bank" value="<?= e(ck($of,'bank')) ?>"></div>
<div class="fld" style="grid-column:1/-1"><label>买家提示语</label><input name="offline_tip" value="<?= e(ck($of,'tip')) ?>" placeholder="转账后把截图发给店主 QQ，确认后秒发"></div>
</div></div>
<?php endif; ?>


<div class="panel" style="margin-bottom:16px"><h2>⑤ 邮件通知（买家收卡密 + 店主收新单提醒）</h2>
<?php $mc = mail_cfg(); $presets = mail_presets(); $mw = mail_warn(); ?>
<?php if (!is_super()): ?>
  <div class="flash ok" style="margin-bottom:14px">
    发信通道由平台统一提供，<b>你无需配置，也无法修改</b>。买家下单后，交付凭证会由平台自动发出；
    新订单提醒会发到你在下方填写的「我的通知邮箱」。
  </div>
  <div class="fld"><label>我的通知邮箱（新订单会发到这里）</label>
    <input name="mail_owner_mail" value="<?= e(merchant()['email'] ?? '') ?>" placeholder="你的邮箱">
    <div class="hint">仅决定「新订单提醒」寄给谁，与发信服务器无关</div></div>
<?php endif; ?>
<?php if (is_super()): ?>
<?php if ($mw): ?><div class="flash err" style="margin-bottom:14px"><?= implode('；', array_map('e', $mw)) ?></div><?php endif; ?>
<label class="sw"><input type="checkbox" name="mail_enabled" value="1" <?= !empty($mc['enabled'])?'checked':'' ?>> 启用邮件通知</label>

<div class="fld"><label>邮箱服务商（选好后自动填服务器，只需填邮箱 + 授权码）</label>
<select name="mail_preset" id="mail_preset" onchange="mailPreset(this.value)">
<?php foreach ($presets as $k=>$p): ?>
<option value="<?= e($k) ?>" data-host="<?= e($p['host']) ?>" data-port="<?= e($p['port']) ?>" data-sec="<?= e($p['secure']) ?>" <?= ($mc['preset']??'')===$k?'selected':'' ?>><?= e($p['name']) ?><?= $p['host']?' · '.e($p['host']):'' ?></option>
<?php endforeach; ?>
</select></div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
<div class="fld"><label>发件邮箱</label><input name="mail_user" id="mail_user" value="<?= e($mc['user']) ?>" placeholder="yourname@163.com"></div>
<div class="fld"><label>授权码 / 应用专用密码</label><input name="mail_pass" type="password" value="" placeholder="<?= !empty($mc['pass']) ? '已配置，留空表示不修改' : '请输入授权码/应用专用密码' ?>" autocomplete="new-password">
  <div class="hint">163/QQ 等必须用「授权码」，不是登录密码</div></div>
<div class="fld"><label>SMTP 服务器</label><input name="mail_host" id="mail_host" value="<?= e($mc['host']) ?>" placeholder="smtp.163.com"></div>
<div class="fld"><label>端口</label><input name="mail_port" id="mail_port" value="<?= e($mc['port']) ?>" placeholder="465"></div>
<div class="fld"><label>加密方式</label><select name="mail_secure" id="mail_secure">
  <option value="ssl" <?= $mc['secure']==='ssl'?'selected':'' ?>>SSL（465，推荐）</option>
  <option value="tls" <?= $mc['secure']==='tls'?'selected':'' ?>>STARTTLS（587）</option>
  <option value="none" <?= $mc['secure']==='none'?'selected':'' ?>>不加密（25）</option></select></div>
<div class="fld"><label>发件人显示名</label><input name="mail_from_name" value="<?= e($mc['from_name']) ?>" placeholder="留空用店铺名"></div>
<div class="fld"><label>发件地址（From）</label><input name="mail_from" value="<?= e($mc['from']) ?>" placeholder="留空 = 发件邮箱">
  <div class="hint">建议与发件邮箱完全一致，否则易被拒或被判垃圾邮件</div></div>
<div class="fld"><label>回复地址（Reply-To，可空）</label><input name="mail_reply_to" value="<?= e($mc['reply_to']) ?>" placeholder="买家回复时寄往的地址"></div>
<div class="fld"><label>店主通知邮箱</label><input name="mail_owner_mail" value="<?= e($mc['owner_mail']) ?>" placeholder="有新订单发这里"></div>
<div class="fld"><label>超时（秒）</label><input name="mail_timeout" value="<?= e($mc['timeout']) ?>" placeholder="20"></div>
</div>
<label class="sw"><input type="checkbox" name="mail_auth" value="1" <?= !empty($mc['auth'])?'checked':'' ?>> 需要 SMTP 认证（绝大多数邮箱都要勾）</label>
<label class="sw"><input type="checkbox" name="mail_notify_to" value="1" <?= !empty($mc['notify_to'])?'checked':'' ?>> 给买家发送交付凭证（含卡密）</label>
<label class="sw"><input type="checkbox" name="mail_notify_owner" value="1" <?= !empty($mc['notify_owner'])?'checked':'' ?>> 有新订单时给店主发通知</label>
<div class="hint">连接失败会自动尝试 SSL:465 → STARTTLS:587 → 25 端口，无需手动切换。</div>

<div style="display:flex;gap:10px;align-items:center;margin-top:12px;flex-wrap:wrap">
  <input id="mailtest_to" placeholder="测试收件邮箱（留空发店主邮箱）" style="max-width:280px">
  <button type="button" class="btn sm ghost" onclick="mailTest(this)">✉ 发送测试邮件</button>
</div>
<div id="mailtest_out" style="font-size:13px;margin-top:8px;line-height:1.7;white-space:pre-wrap"></div>
<details style="margin-top:10px"><summary style="font-size:12.5px;color:var(--tx2);cursor:pointer">各邮箱授权码怎么获取</summary>
<div class="hint" style="line-height:2;margin-top:6px">
<b>163 / 126</b>：登录邮箱网页版 → 设置 → POP3/SMTP/IMAP → 开启 SMTP 服务 → 获取授权码<br>
<b>QQ 邮箱</b>：设置 → 账户 → 开启 POP3/IMAP/SMTP → 生成授权码<br>
<b>Gmail</b>：先开两步验证 → 生成「应用专用密码」（16 位）<br>
<b>Outlook</b>：账户安全 → 高级安全选项 → 创建应用密码<br>
<b>腾讯企业邮</b>：设置 → 客户端设置 → 开启 SMTP<br>
<b>自建 / Postfix</b>：直接填服务器地址 + 账号密码，或取消「需要认证」勾选
</div></details>
<?php endif; ?>
</div>
<?php if (!$__lockedPay): ?>
<?php include __DIR__ . '/_channels.php'; ?>
<?php endif; ?>
<div style="position:sticky;bottom:14px;text-align:right"><button class="btn" style="padding:12px 40px;font-size:15px;box-shadow:0 6px 20px rgba(99,102,241,.4)">💾 保存全部设置</button></div>
</form>

<div class="panel" style="margin-top:16px;max-width:460px"><h2>🔐 修改登录密码</h2>
<form onsubmit="return chgPass(event)">
<div class="fld"><label>当前密码</label><input type="password" name="cur_pass" autocomplete="current-password" required></div>
<div class="fld"><label>新密码（≥8位）</label><input type="password" name="new_pass" autocomplete="new-password" required minlength="8"></div>
<div class="fld"><label>确认新密码</label><input type="password" name="new_pass2" autocomplete="new-password" required minlength="8"></div>
<button class="btn">修改密码</button>
</form></div>
<script>
async function chgPass(ev){ev.preventDefault();
  const d=Object.fromEntries(new FormData(ev.target));d.op='passw';
  const r=await apiPost('/admin/settings',d);
  if(r.ok){toast('✅ 密码已修改，即将重新登录');setTimeout(()=>location='/admin/logout',1200)}else toast(r.msg||'失败',1);
  return false}
</script>
<script>
document.getElementById('sf').onsubmit=async ev=>{ev.preventDefault();
  const fd=Object.fromEntries(new FormData(ev.target));
  ['epay_enabled','epay_use_alipay','epay_use_wxpay','alipay_enabled','wechat_enabled','offline_enabled','mail_enabled','mail_notify_to','mail_notify_owner','mail_auth'].forEach(k=>fd[k]=ev.target.elements[k]?.checked?1:0);
  const r=await apiPost('/admin/settings',fd);toast(r.ok?'✅ 设置已保存':(r.msg||'失败'),!r.ok)};
</script>
<?php if (is_super()): ?>
<div class="panel" style="margin-top:16px"><h2>支付自检 <button class="btn sm ghost" style="margin-left:auto" onclick="selftest(this)">▶ 立即检测</button></h2>
<div class="hint">下单/回调出问题时，先点这里。回调地址请填到易支付商户后台（如有「回调白名单」需加白）：</div>
<div style="font-size:12.5px;font-family:monospace;background:var(--bg2);padding:10px 12px;border-radius:8px;margin:8px 0;word-break:break-all;line-height:1.8">
  异步回调 notify_url：<?= e(base_url()) ?>/pay/notify<br>
  同步跳转 return_url：<?= e(base_url()) ?>/pay/return
</div>
<div id="stlist" style="margin-top:6px"></div>
</div>
<script>
function fkesc(s){return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
function mailPreset(v){
  var sel=document.getElementById('mail_preset');
  var o=sel.options[sel.selectedIndex];
  if(!o) return;
  var h=o.getAttribute('data-host'), p=o.getAttribute('data-port'), s=o.getAttribute('data-sec');
  if(h){document.getElementById('mail_host').value=h;}
  if(p){document.getElementById('mail_port').value=p;}
  if(s){document.getElementById('mail_secure').value=s;}
  // 不预填任何真实邮箱，避免泄露平台账号
}
async function mailTest(b){
  b.disabled=true;var t=b.textContent;b.textContent='发送中…';
  var out=document.getElementById('mailtest_out');
  var r=await apiPost('/admin/settings?act=mailtest',{to:document.getElementById('mailtest_to').value.trim()});
  b.disabled=false;b.textContent=t;
  out.innerHTML=(r.ok?'<span style="color:#16a34a">✓ ':'<span style="color:#dc2626">✗ ')+fkesc(r.msg||'')+'</span>'
    + (r.log? '<div style="margin-top:8px;background:#0f172a;color:#a5f3fc;padding:10px 12px;border-radius:8px;font-size:11.5px;font-family:ui-monospace,monospace;max-height:220px;overflow:auto">'+ fkesc(r.log) +'</div>' : '');
}
async function selftest(b){b.disabled=true;b.textContent='检测中…';
 const r=await fetch('/admin/settings?act=selftest',{headers:{'X-CSRF':window.CSRF}}).then(x=>x.json()).catch(()=>({ok:0,msg:'请求失败'}));
 b.disabled=false;b.textContent='▶ 立即检测';
 if(!r.ok){toast(r.msg||'检测失败',1);return}
 document.getElementById('stlist').innerHTML=r.items.map(function(it){
   const ok=it[2]==1, col=ok?'#16a34a':'#dc2626', ico=ok?'✓':'✗';
   return '<div style="display:flex;gap:10px;padding:9px 0;border-bottom:1px dashed var(--line);font-size:13px;align-items:flex-start">'
     +'<b style="color:'+col+';flex:none;width:14px">'+ico+'</b>'
     +'<div style="flex:none;width:120px;color:var(--tx2)">'+fkesc(it[0])+'</div>'
     +'<div style="flex:1;word-break:break-all">'+fkesc(it[1])+(it[3]?'<div style="color:#b45309;font-size:12px;margin-top:2px">'+fkesc(it[3])+'</div>':'')+'</div></div>';
 }).join('')}
</script>
<?php endif; ?>
<?php admin_footer(); ?>

<script>
/* ===== 我的店铺公告管理 ===== */
var ANNS = <?= json_encode(array_values(array_filter(shop_anns())), JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

var TPL_ANN = {
  t: '虚拟商品购买须知',
  b: '本店所有商品均为虚拟商品，一经售出不支持退款，仅支持更换。\n下单前请确认商品信息无误，如有疑问请先联系商家。',
};

function annRender() {
  var box = document.getElementById('myAnnList');
  if (!box) return;
  if (!ANNS.length) {
    box.innerHTML = '<div class="hint" style="padding:14px;text-align:center;background:#fafbfe;border-radius:10px">还没有发布公告，点下面按钮添加</div>';
    return;
  }
  box.innerHTML = ANNS.map(function (a, i) {
    return '<div style="border:1px solid var(--line);border-radius:11px;padding:11px 13px;background:#fff">'
      + '<div style="display:flex;gap:8px;align-items:center;margin-bottom:7px">'
      + '<input placeholder="标题（可留空）" value="' + esc(a.t || '') + '" oninput="ANNS[' + i + '].t=this.value" style="flex:1;font-size:13px;font-weight:600">'
      + '<label style="display:flex;align-items:center;gap:4px;font-size:11.5px;color:var(--tx2);white-space:nowrap">'
      + '<input type="checkbox" ' + (a.on ? 'checked' : '') + ' onchange="ANNS[' + i + '].on=this.checked?1:0"> 显示</label>'
      + '<button type="button" class="btn sm ghost" onclick="annDel(' + i + ')" style="padding:4px 9px;font-size:11.5px">删除</button>'
      + '</div>'
      + '<textarea rows="2" placeholder="公告内容" oninput="ANNS[' + i + '].b=this.value" style="width:100%;font-size:12.5px">' + esc(a.b || '') + '</textarea>'
      + '</div>';
  }).join('');
}
function esc(s){return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
function annAdd(){ ANNS.push({t:'',b:'',on:1}); annRender(); }
function annDel(i){ ANNS.splice(i,1); annRender(); }
function annUseTpl(){ ANNS.push({t:TPL_ANN.t,b:TPL_ANN.b,on:1}); annRender(); toast('已插入合规模板'); }

/* 提交前把公告塞进隐藏字段 */
document.addEventListener('DOMContentLoaded', function(){
  annRender();
  var f = document.querySelector('form');
  if (f) f.addEventListener('submit', function(){
    var h = document.createElement('input');
    h.type='hidden'; h.name='shop_anns'; h.value = JSON.stringify(ANNS);
    f.appendChild(h);
  });
});
</script>
