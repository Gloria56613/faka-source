<?php require __DIR__.'/_admin.php'; admin_header('商户管理','merchants');
$__pf = function_exists('platform_fee_cfg') ? platform_fee_cfg() : ['pct'=>(float)setting('platform_fee_pct','0'), 'side'=>(string)setting('platform_fee_side','buyer')];
$__pfPct = (float)($__pf['pct'] ?? 0);
$__pfSide = (($__pf['side'] ?? 'buyer') === 'shop') ? 'shop' : 'buyer';
?>
<div class="stat">
  <div class="b hl">
    <div class="t">入驻商户</div>
    <div class="v"><?= (int)$sum['m'] ?></div>
    <div style="font-size:12px;margin-top:6px;color:rgba(255,255,255,.85)">正常 <?= (int)$sum['m_on'] ?> · 停用 <?= (int)$sum['m'] - (int)$sum['m_on'] ?></div>
  </div>
  <div class="b"><div class="t">全平台商品</div><div class="v"><?= (int)$sum['p'] ?></div></div>
  <div class="b"><div class="t">已完成订单</div><div class="v"><?= (int)$sum['o'] ?></div></div>
  <div class="b"><div class="t">全平台成交额</div><div class="v">¥<?= money((float)$sum['gmv']) ?></div></div>
</div>


<div class="panel" style="margin-bottom:16px">
  <h2>🔍 查询商户</h2>
  <form method="get" action="/admin/merchants" style="display:flex;gap:9px;flex-wrap:wrap;align-items:flex-end">
    <div class="fld" style="margin:0;flex:1;min-width:220px">
      <label>账号 / 邮箱 / 店铺名</label>
      <input name="q" value="<?= e($kw ?? '') ?>" placeholder="输入关键词搜索，如邮箱地址或商户账号">
    </div>
    <button class="btn">搜索</button>
    <?php if (!empty($kw)): ?>
    <a class="btn ghost" href="/admin/merchants">清除</a>
    <?php endif; ?>
  </form>
  <?php if (!empty($kw)): ?>
  <div class="hint" style="margin-top:9px">找到 <b><?= count($rows) ?></b> 个匹配「<?= e($kw) ?>」的商户</div>
  <?php endif; ?>
</div>

<div class="panel" style="margin-bottom:16px;border-left:4px solid #f79009;background:linear-gradient(135deg,#fffbeb,#fff)">
  <h2>💳 平台代收说明（仅平台管理员可切换）</h2>
  <div style="font-size:13px;line-height:2;color:#7c4a03">
    <b>平台代收</b> = 使用<b>平台管理员收款通道</b>、按平台手续费结算、该商户后台<b>不能修改支付配置</b>、提现走<b>余额申请</b>；取消平台代收后，恢复该商户自行配置收款。<br>
    当前平台手续费：<b><?= e(number_format($__pfPct, 2, '.', '')) ?>%</b>，由 <b><?= $__pfSide === 'shop' ? '商户（从结算金额扣除）' : '买家（加到应付金额）' ?></b> 承担。
  </div>
  <div class="hint" style="margin-top:8px">切换只影响之后的订单；历史订单按创建时的收款方式快照结算，历史平台代收余额仍可在「余额与提现」申请。平台管理员账号不能切换为平台代收，始终自行配置收款。</div>
</div>

<div class="panel" style="margin-bottom:16px;background:#f7f9ff;border:1px solid #dbe4ff">
  <h2>📌 商户配置支付时要填的回调地址</h2>
  <div style="font-size:13px;line-height:2;color:#3b4a6b">
    所有商户共用同一个回调入口（系统按订单号自动识别归属，无需为每个商户单独配置）：
    <div style="margin-top:6px;font-family:ui-monospace,monospace;background:#fff;border:1px solid #dbe4ff;border-radius:8px;padding:9px 12px;word-break:break-all">
      notify_url：<?= e(base_url()) ?>/pay/notify<br>
      return_url：<?= e(base_url()) ?>/pay/return
    </div>
    <div class="hint" style="margin-top:8px;color:#7c4a03">
      商户去易支付/虎皮椒后台时，<b>回调地址填上面这两条</b>（不是他们各自的店铺地址，也不是支付平台的地址）。
    </div>
  </div>
</div>
<div class="panel" style="margin-bottom:16px">
  <h2>开放注册</h2>
  <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
    <span style="font-size:13.5px">当前状态：
      <b style="color:<?= $regOpen ? 'var(--ok)' : 'var(--err)' ?>"><?= $regOpen ? '已开放（任何人可自助开店）' : '已关闭（仅邀请）' ?></b>
    </span>
    <form method="post" action="/admin/merchants?act=apps" class="ifm">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="_form" value="1"><input type="hidden" name="_back" value="/admin/merchants">
      <input type="hidden" name="on" value="<?= $regOpen ? '0' : '1' ?>">
      <button class="btn sm <?= $regOpen ? 'err' : 'ok' ?>"><?= $regOpen ? '关闭注册' : '开放注册' ?></button>
    </form>
    <a class="btn sm ghost" href="/register" target="_blank">查看注册页</a>
  </div>
  <div class="hint" style="margin-top:8px">关闭后 /register 会提示「暂未开放注册」，已注册商户不受影响。</div>
</div>

<div class="panel">
  <h2>全部商户（<?= count($rows) ?>）</h2>
  <div style="overflow-x:auto">
  <table class="tbl" style="min-width:1040px">
    <tr><th>ID</th><th>商户</th><th>店铺</th><th>商品</th><th>卡密</th><th>成交</th><th>收款方式</th><th>状态</th><th>注册时间</th><th>操作</th></tr>
    <?php foreach ($rows as $m):
      $isMe = (int)$m['id'] === (int)(merchant()['id'] ?? 0);
      $__isAdminRow = (int)($m['is_admin'] ?? 0) === 1;
      $__pm = (($m['pay_mode'] ?? 'merchant') === 'platform') ? 'platform' : 'merchant';
    ?>
    <tr>
      <td><?= (int)$m['id'] ?><?= $m['is_admin'] ? ' <span class="st s1" style="font-size:10px">平台</span>' : '' ?></td>
      <td>
        <div style="font-weight:700"><?= e($m['username']) ?><?= $isMe ? ' <span class="st s2" style="font-size:10px">我</span>' : '' ?></div>
        <div style="font-size:11.5px;color:var(--tx2)"><?= e($m['email']) ?></div>
      </td>
      <td style="max-width:190px">
        <div style="font-size:13px"><?= e($m['shop_name']) ?></div>
        <a href="<?= e(shop_url($m)) ?>" target="_blank" style="font-size:11px;color:var(--c1);word-break:break-all">/s/<?= e($m['slug']) ?>/</a>
      </td>
      <td><?= (int)$m['prods'] ?></td>
      <td><?= (int)$m['stock'] ?></td>
      <td><b>¥<?= money((float)$m['gmv']) ?></b><div style="font-size:11px;color:var(--tx2)"><?= (int)$m['sold'] ?> 单</div></td>
      <td>
        <?php if ($__isAdminRow): ?>
          <span class="st s1">平台管理员</span><div style="font-size:11px;color:var(--tx2);margin-top:3px">自行配置收款</div>
        <?php elseif ($__pm === 'platform'): ?>
          <span class="st s0">平台代收</span><div style="font-size:11px;color:var(--tx2);margin-top:3px">使用平台通道</div>
        <?php else: ?>
          <span class="st s2">商户自收</span><div style="font-size:11px;color:var(--tx2);margin-top:3px">自行配置收款</div>
        <?php endif; ?>
      </td>
      <td><span class="st <?= (int)$m['status']===1?'s2':'s3' ?>"><?= (int)$m['status']===1?'正常':'已停用' ?></span></td>
      <td style="font-size:11.5px;color:var(--tx2);white-space:nowrap"><?= e(substr($m['created_at'],0,10)) ?></td>
      <td style="white-space:nowrap">
        <?php if (!$isMe): ?>
          <?php if (!$__isAdminRow): ?>
          <?= adm_btn('/admin/merchants?act=paymode', ['id'=>(int)$m['id'], 'mode'=>$__pm === 'platform' ? 'merchant' : 'platform'], $__pm === 'platform' ? '恢复商户自收' : '改为平台代收', 'btn sm '.($__pm === 'platform' ? 'ok' : 'ghost'), $__pm === 'platform' ? '恢复商户自收？恢复后该商户可自行配置收款通道；历史平台代收订单与余额不受影响。' : '开启平台代收？该商户将使用平台管理员收款通道、按平台手续费结算，后台不能修改支付配置，提现走余额申请。') ?>
          <?php endif; ?>
          <?php if (!$__isAdminRow): ?>
            <?= adm_btn('/admin/merchants?act=toggle',['id'=>(int)$m['id']], (int)$m['status']===1?'停用':'启用', 'btn sm '.((int)$m['status']===1?'err':'ok'), ((int)$m['status']===1?'停用':'启用').'商户「'.$m['username'].'」？') ?>
          <?php endif; ?>
          <button class="btn sm ghost" onclick="pwReset(<?= (int)$m['id'] ?>,'<?= e(addslashes($m['username'])) ?>')">改密</button>
          <?php if (!$__isAdminRow && (int)$m['prods'] === 0): ?>
            <?= adm_btn('/admin/merchants?act=del',['id'=>(int)$m['id']],'删除','btn sm gray','彻底删除商户「'.$m['username'].'」？不可恢复。') ?>
          <?php endif; ?>
          <?php if ($__isAdminRow): ?><div class="hint" style="margin-top:4px">平台管理员账号受保护，不可停用/删除</div><?php endif; ?>
        <?php else: ?>
          <span style="font-size:11.5px;color:var(--tx2)">当前登录</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
</div>

<div class="modal-bg" id="pwbox"><div class="modal" style="max-width:380px">
  <h3>重置商户密码</h3>
  <div class="fld"><label>商户</label><input id="pwname" readonly></div>
  <div class="fld"><label>新密码（≥8位）</label><input id="pwnew" type="password" minlength="8" autocomplete="new-password" placeholder="给商户设置一个新密码"></div>
  <div style="display:flex;gap:10px;justify-content:flex-end">
    <button class="btn gray" onclick="closeModal('pwbox')">取消</button>
    <button class="btn" onclick="pwDo()">确认重置</button>
  </div>
</div></div>

<script>
var PWID = 0;
function pwReset(id, name){
  PWID = id;
  document.getElementById('pwname').value = name;
  document.getElementById('pwnew').value = '';
  openModal('pwbox');
}
async function pwDo(){
  var pw = document.getElementById('pwnew').value.trim();
  if (pw.length < 8) return toast('密码至少 8 位', 1);
  var r = await apiPost('/admin/merchants?act=resetpw', {id: PWID, newpw: pw});
  if (r.ok) { toast('✅ ' + r.msg + '（请通过安全渠道告知商户）'); closeModal('pwbox'); }
  else toast(r.msg || '失败', 1);
}
</script>
<?php admin_footer(); ?>
