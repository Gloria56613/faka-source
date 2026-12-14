<?php require __DIR__.'/_admin.php'; admin_header('优惠券','coupons'); ?>
<div class="panel">
<button class="btn sm" onclick="editC(0)" style="margin-bottom:14px">＋ 新增优惠券</button>
<table class="tbl"><tr><th>券码</th><th>类型</th><th>面值</th><th>门槛</th><th>已用/库存</th><th>过期</th><th>状态</th><th></th></tr>
<?php foreach($list as $c): ?>
<tr><td style="font-family:monospace"><b><?= e($c['code']) ?></b> <span class="copy" onclick="copyTxt('<?= e($c['code']) ?>','券码已复制')">复制</span></td>
<td><?= $c['type']==='discount'?'折扣券':'满减/立减券' ?></td>
<td><?= $c['type']==='discount' ? e($c['value']).' 折' : '减 ¥'.money($c['value']) ?></td>
<td><?= (float)$c['min_amount']>0?'满 ¥'.money($c['min_amount']):'无门槛' ?></td>
<td><?= (int)$c['used'] ?> / <?= $c['stock']>0?(int)$c['stock']:'不限' ?></td>
<td style="font-size:12px"><?= e($c['expires_at'] ?: '长期有效') ?></td>
<td><?= $c['enabled']?'<span class="st s2">启用</span>':'<span class="st s3">停用</span>' ?></td>
<td><button class="btn sm ghost" onclick='editC(<?= json_encode($c, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE) ?>)'>编辑</button>
<?= adm_btn('/admin/coupons?act=del',['id'=>(int)$c['id']],'删除','btn sm err','删除该优惠券？') ?></td></tr>
<?php endforeach; if(!$list): ?><tr><td colspan="8" style="text-align:center;color:var(--tx2)">暂无优惠券</td></tr><?php endif; ?>
</table></div>
<div class="modal-bg" id="mm"><div class="modal" style="max-width:480px"><h3>优惠券</h3>
<input type="hidden" name="id" id="cid">
<div class="fld"><label>券码 <span class="req">*</span></label><input id="code" placeholder="VIP2026"></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 12px">
<div class="fld"><label>类型</label><select id="type"><option value="reduce">立减金额</option><option value="discount">打折</option></select></div>
<div class="fld"><label>面值（减¥ / 折）</label><input id="value" type="number" step="0.01" value="5"></div>
<div class="fld"><label>使用门槛 ¥（0=无门槛）</label><input id="min_amount" type="number" step="0.01" value="0"></div>
<div class="fld"><label>库存（0=不限）</label><input id="stock" type="number" value="0"></div>
<div class="fld"><label>过期时间（可空）</label><input id="expires_at" placeholder="2026-12-31 23:59:59"></div>
<div class="fld"><label>启用</label><select id="enabled"><option value="1">是</option><option value="0">否</option></select></div>
</div>
<div style="display:flex;gap:10px;justify-content:flex-end"><button class="btn gray" onclick="closeModal('mm')">取消</button><button class="btn" onclick="saveC()">保存</button></div>
</div></div>
<script>
function editC(c){['code','type','value','min_amount','stock','expires_at','enabled'].forEach(k=>document.getElementById(k).value=c&&c[k]!==undefined?(c[k]??''):(k==='enabled'||k==='value'||k==='min_amount'||k==='stock'?(k==='value'?5:''):k==='type'?'reduce':''));
  if(!c){document.getElementById('code').value='VIP'+Math.random().toString(36).slice(2,8).toUpperCase()}openModal('mm')}
async function saveC(){const d={};['code','type','value','min_amount','stock','expires_at','enabled'].forEach(k=>d[k]=document.getElementById(k).value);
  const r=await apiPost('/admin/coupons?act=save',d);if(r.ok){toast('已保存');closeModal('mm');setTimeout(()=>location.reload(),500)}else toast(r.msg,1)}
</script>
<?php admin_footer(); ?>
