<?php require __DIR__.'/_admin.php'; admin_header('平台代收订单','platform_orders'); ?>
<?php
$__stLabel = [0=>'待支付', 1=>'已付款·待补发', 2=>'已完成', 3=>'已关闭'];
$__payLabel = ['epay'=>'易支付', 'alipay'=>'支付宝', 'wechat'=>'微信', 'offline'=>'线下'];
?>
<div class="panel">
  <h2>平台代收订单</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:10px">
    这里列出所有<b>平台代收</b>订单（买家款项进入平台管理员收款通道）。本页仅平台管理员可见。<br>
    下单时已快照 <code>collect_mode / pay_owner_id / platform_fee / settle_amount</code>；切换商户收款方式或修改平台手续费不会影响这些历史订单。<br>
    <b>“确认收款并发货”</b>会将该订单标记为已付款（<code>paid_verified=1</code>）并发货，从而计入商户可结算余额。<b>请务必先核对平台收款账户确实到账。</b>
  </div>
  <form class="toolbar" method="get" action="/admin/orders">
    <input type="hidden" name="scope" value="platform">
    <select name="status" id="fstatus">
      <option value="">全部状态</option>
      <option value="0" <?= (string)$stf==='0'?'selected':'' ?>>待支付</option>
      <option value="1" <?= (string)$stf==='1'?'selected':'' ?>>已付款·待补发</option>
      <option value="2" <?= (string)$stf==='2'?'selected':'' ?>>已完成</option>
      <option value="3" <?= (string)$stf==='3'?'selected':'' ?>>已关闭</option>
    </select>
    <input name="kw" id="fkw" value="<?= e($kw) ?>" placeholder="订单号 / 交易号 / 邮箱 / 商户">
    <button class="btn sm">筛选</button>
    <a class="btn sm gray" href="/admin/orders?scope=platform">重置</a>
    <a class="btn sm ghost" href="/admin/orders">我的订单</a>
  </form>
  <table class="tbl" style="min-width:1100px">
    <tr><th>订单号</th><th>商户</th><th>商品</th><th>金额 / 平台手续费 / 商户结算</th><th>方式</th><th>状态</th><th>联系方式</th><th>时间</th><th>操作</th></tr>
    <?php foreach($orders as $o): $collect = (int)($o['collect_mode'] ?? 0) === 1; $__mk = ['epay'=>'易支付','alipay'=>'支付宝','wechat'=>'微信','offline'=>'线下'][$o['pay_method']] ?? (string)$o['pay_method']; ?>
    <tr>
      <td style="font-family:monospace;font-size:12px">
        <?= e($o['no']) ?>
        <?php if (!empty($o['trade_no'])): ?><br><span style="color:var(--tx2);font-size:11px">交易号 <?= e($o['trade_no']) ?></span><?php endif; ?>
        <?php if (!empty($o['paid_at'])): ?><br><span style="color:var(--tx2);font-size:11px">付款 <?= e($o['paid_at']) ?></span><?php endif; ?>
      </td>
      <td style="font-size:12px">
        <b><?= e((string)($o['username'] ?? '')) !== '' ? e((string)$o['username']) : ('#' . (int)$o['merchant_id']) ?></b>
        <?php if (!empty($o['shop_name'])): ?><br><span style="color:var(--tx2);font-size:11.5px"><?= e((string)$o['shop_name']) ?></span><?php endif; ?>
      </td>
      <td style="font-size:12px">
        <?php foreach (($itemsMap[$o['id']] ?? []) as $it): ?><?= e((string)$it['title']) ?> ×<?= (int)$it['qty'] ?><br><?php endforeach; ?>
      </td>
      <td style="font-size:12px">
        实付 <b>¥<?= money($o['amount']) ?></b><br>
        <span style="color:var(--tx2)">平台手续费 ¥<?= money($o['platform_fee']) ?></span><br>
        <span style="color:var(--ok)">商户结算 ¥<?= money($o['settle_amount']) ?></span>
      </td>
      <td style="font-size:12px"><?= e($__mk) ?></td>
      <td><span class="st s<?= (int)$o['status'] == 1 ? 0 : (int)$o['status'] ?>"><?= e($__stLabel[(int)$o['status']] ?? '未知') ?></span></td>
      <td style="font-size:12px"><?= e((string)$o['contact']) ?></td>
      <td style="font-size:12px"><?= e((string)$o['created_at']) ?></td>
      <td style="white-space:nowrap">
        <?php if ((int)$o['status'] === 0): ?>
          <button type="button" class="btn sm ok" onclick='man(<?= json_encode((string)$o['no'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>确认收款并发货</button>
          <?= adm_btn('/admin/orders?act=sync',['no'=>$o['no']],'查单补发','btn sm ghost','向支付平台查询该单并尝试补发？') ?>
          <?= adm_btn('/admin/orders?act=close',['no'=>$o['no']],'关闭','btn sm err','关闭该订单？') ?>
        <?php elseif ((int)$o['status'] === 1): ?>
          <?= adm_btn('/admin/orders?act=redeliver',['no'=>$o['no']],'补发/重新发货','btn sm ok','重新为该订单发货（需先补足库存）？') ?>
        <?php elseif ((int)$o['status'] === 2): ?>
          <?= adm_btn('/admin/orders?act=mail',['no'=>$o['no']],'重发邮件','btn sm ghost','重新把交付凭证发到买家邮箱 '.$o['contact'].' ？') ?>
        <?php else: ?>
          <span style="color:var(--tx2);font-size:11.5px">—</span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; if (!$orders): ?>
    <tr><td colspan="9" style="text-align:center;color:var(--tx2);padding:24px">暂无平台代收订单</td></tr>
    <?php endif; ?>
  </table>
  <div class="pager">
    <?php $tp = max(1, (int)ceil($total / $size)); for ($i = 1; $i <= $tp; $i++): if ($i == 1 || $i == $tp || abs($i - $page) <= 2): ?>
      <a class="<?= $i === $page ? 'cur' : '' ?>" href="?scope=platform&page=<?= (int)$i ?>&status=<?= e((string)$stf) ?>&kw=<?= e($kw) ?>"><?= (int)$i ?></a>
    <?php elseif (abs($i - $page) === 3): ?><span>…</span><?php endif; endfor; ?>
  </div>
</div>

<div class="modal-bg" id="mm"><div class="modal" style="max-width:520px">
  <h3>平台确认收款并发货</h3>
  <div class="hint" style="margin-bottom:10px;color:var(--warn)">
    此操作会把订单标记为已付款（paid_verified=1）并发货，结算金额会计入商户可提取余额。<br>
    请先确认买家的款项已经进入平台收款账户；如有线上支付记录，建议优先使用「查单补发」。
  </div>
  <input type="hidden" id="mno">
  <div class="fld"><label>发货内容（卡密/下载链接/说明；留空则记为“已确认收款并发货”）</label><textarea id="mnote" rows="5" placeholder="填写要交付给买家的内容"></textarea></div>
  <div style="display:flex;gap:10px;justify-content:flex-end">
    <button class="btn gray" onclick="closeModal('mm')">取消</button>
    <button class="btn err" onclick="manGo()">确认收款并发货</button>
  </div>
</div></div>

<script>
function man(no){
  document.getElementById('mno').value = no;
  document.getElementById('mnote').value = '';
  openModal('mm');
}
async function manGo(){
  if (!await askConfirm('确认已收到买家付款？此操作会标记为已付款并发货，并计入商户结算余额。')) return;
  var no = document.getElementById('mno').value;
  var note = document.getElementById('mnote').value;
  closeModal('mm');
  act('/admin/orders?act=deliver', {no: no, note: note});
}
</script>
<?php admin_footer(); ?>
