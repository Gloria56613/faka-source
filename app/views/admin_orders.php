<?php require __DIR__.'/_admin.php'; admin_header('订单管理','orders'); ?>
<div class="panel">
<form class="toolbar" onsubmit="return goF(event)">
<select name="status" id="fstatus">
<option value="">全部状态</option>
<option value="0">待支付</option>
<option value="1">已付款·待补发</option>
<option value="2">已完成</option>
<option value="3">已关闭</option></select>
<input name="kw" id="fkw" placeholder="订单号 / 交易号 / 邮箱">
<button class="btn sm">筛选</button>
<a class="btn sm gray" href="/admin/orders">重置</a>
<?php if (is_super()): ?><a class="btn sm ghost" href="/admin/orders?scope=platform">平台代收订单</a><?php endif; ?>
</form>
<table class="tbl"><tr><th>订单号</th><th>商品</th><th>金额</th><th>方式</th><th>状态</th><th>联系方式</th><th>时间</th><th>操作</th></tr>
<?php
$ids = array_column($orders,'id');
$itemsMap = []; $cardMap = [];
if ($ids) {
  $in = implode(',', array_map('intval',$ids));
  foreach (db()->query("SELECT * FROM order_items WHERE order_id IN ($in)") as $it) $itemsMap[$it['order_id']][] = $it;
  foreach (db()->query("SELECT c.order_id,GROUP_CONCAT(c.content SEPARATOR '␟') cs FROM cards c WHERE c.order_id IN ($in) GROUP BY c.order_id") as $cr) $cardMap[$cr['order_id']] = $cr['cs'];
}
foreach($orders as $o): ?>
<tr><td style="font-family:monospace;font-size:12px"><?= e($o['no']) ?></td>
<td style="font-size:12px"><?php foreach(($itemsMap[$o['id']]??[]) as $it) echo e($it['title']).' ×'.$it['qty'].'<br>'; ?></td>
<td>¥<?= money($o['amount']) ?><?= (float)$o['discount']>0?'<br><s style="color:var(--ok);font-size:11px">券-'.money($o['discount']).'</s>':'' ?></td>
<td><?= e(['epay'=>'易支付','alipay'=>'支付宝','wechat'=>'微信','offline'=>'线下'][$o['pay_method']] ?? $o['pay_method']) ?></td>
<td><span class="st s<?= (int)$o['status']==1?0:(int)$o['status'] ?>"><?= ['待支付','已付款·待补发','已完成','已关闭'][(int)$o['status']] ?></span></td>
<td style="font-size:12px"><?= e($o['contact']) ?></td>
<td style="font-size:12px"><?= e($o['created_at']) ?></td>
<td style="white-space:nowrap">
<?php if($o['status']==0): ?>
<button class="btn sm ghost" onclick='poll(<?= json_encode((string)$o['no'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>,this)'>查单</button>
<?php if ((int)($o['collect_mode'] ?? 0) !== 1 || is_super()): ?>
<button class="btn sm ok" onclick='man(<?= json_encode((string)$o['no'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>)'>手动发货</button>
<?php else: ?>
<div class="hint" style="margin-top:4px">平台代收订单：需平台管理员确认收款后发货，商户不能自行标记已付款。</div>
<?php endif; ?>
<?= adm_btn('/admin/orders?act=close',['no'=>$o['no']],'关闭','btn sm err','关闭该订单？') ?>
<?= adm_btn('/admin/orders?act=sync',['no'=>$o['no']],'查单补发','btn sm ghost','向支付平台查询该单并尝试补发？') ?>
<?php elseif($o['status']==1): ?>
<?= adm_btn('/admin/orders?act=redeliver',['no'=>$o['no']],'补发卡密','btn sm ok','重新为该订单发卡（需先补足库存）？') ?>
<button class="btn sm ghost" onclick="showRes(<?= json_encode($o['result_html'], JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG) ?>)">缺货说明</button>
<?php elseif($o['result_html']): ?><button class="btn sm ghost" onclick="showRes(<?= json_encode($o['result_html'], JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG) ?>)">发货内容</button>
<?= adm_btn('/admin/orders?act=mail',['no'=>$o['no']],'重发邮件','btn sm ghost','重新把交付凭证发到买家邮箱 '.$o['contact'].' ？') ?><?php endif; ?>
</td></tr>
<?php endforeach; if(!$orders): ?><tr><td colspan="8" style="text-align:center;color:var(--tx2)">无订单</td></tr><?php endif; ?>
</table>
<div class="pager"><?php $tp=max(1,(int)ceil($total/$size)); for($i=1;$i<=$tp;$i++): if($i==1||$i==$tp||abs($i-$page)<=2): ?>
<a class="<?= $i===$page?'cur':'' ?>" href="?page=<?= $i ?>&status=<?= e($stf) ?>&kw=<?= e($kw) ?>"><?= $i ?></a>
<?php elseif(abs($i-$page)===3): ?><span>…</span><?php endif; endfor; ?></div>
</div>
<div class="modal-bg" id="mm"><div class="modal" style="max-width:520px"><h3>手动发货</h3>
<input type="hidden" id="mno"><div class="fld"><label>发货内容（卡密/下载链接/说明）</label><textarea id="mnote" rows="5" placeholder="留空=标记为已处理"></textarea></div>
<div style="display:flex;gap:10px;justify-content:flex-end"><button class="btn gray" onclick="closeModal('mm')">取消</button><button class="btn" onclick="manGo()">确认发货</button></div></div></div>
<div class="modal-bg" id="mr"><div class="modal" style="max-width:520px"><h3>发货内容</h3><div class="cardbox" id="mrb"></div>
<div style="text-align:right"><button class="btn sm ghost" onclick="copyTxt(document.getElementById('mrb').innerText,'已复制')">复制</button> <button class="btn gray sm" onclick="closeModal('mr')">关闭</button></div></div></div>
<script>
function goF(e){location='?status='+document.getElementById('fstatus').value+'&kw='+encodeURIComponent(document.getElementById('fkw').value);return false}
document.getElementById('fstatus').value='<?= e($stf) ?>';document.getElementById('fkw').value='<?= e($kw) ?>';
function man(no){document.getElementById('mno').value=no;openModal('mm')}
async function poll(no,btn){
  btn.disabled=true;
  let r=null;
  try{ r=await fetch('/pay/check?no='+encodeURIComponent(no)).then(x=>x.json()); }
  catch(e){ btn.disabled=false; toast('查询失败：网络异常，请重试',1); return; }
  btn.disabled=false;
  if(!r||!r.ok){ toast((r&&r.msg)||'仍未查询到支付记录',1); return; }
  const st=Number(r.status)||0;
  if(st===2){ toast('✅ 已确认付款并完成发货'); setTimeout(()=>location.reload(),600); return; }
  if(st===1){ toast('✅ 已确认付款，订单为「已付款·待补发」，请补货后补发'); setTimeout(()=>location.reload(),900); return; }
  if(st===3){ toast('订单已关闭（未完成支付/发货）'); setTimeout(()=>location.reload(),900); return; }
  toast('仍未查询到支付记录');
}
function manGo(){act('/admin/orders?act=deliver',{no:document.getElementById('mno').value,note:document.getElementById('mnote').value});closeModal('mm')}
function showRes(t){document.getElementById('mrb').innerText=t;openModal('mr')}
</script>
<?php admin_footer(); ?>
