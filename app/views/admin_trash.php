<?php require __DIR__.'/_admin.php'; admin_header('回收站','trash'); ?>
<div class="panel">
  <h2>回收站：删除留档 <button class="btn sm err" style="margin-left:auto" onclick="purgeAll()">清空全部留档</button></h2>
  <div class="hint">删除商品 / 分类 / 卡密 / 优惠券时会自动留档，误删可在这里一键还原。还原后原始 ID 和卡密都会回来。</div>
</div>
<div class="panel" style="margin-top:16px">
<table class="tbl"><tr><th>ID</th><th>类型</th><th style="width:40%">内容</th><th>操作人</th><th>时间</th><th>操作</th></tr>
<?php
$kindMap = ['product'=>'商品','card'=>'卡密','card_clear'=>'批量卡密','category'=>'分类','coupon'=>'优惠券'];
foreach ($items as $it):
?>
<tr><td><?= (int)$it['id'] ?></td>
<td><span class="st s0"><?= e($kindMap[$it['kind']] ?? $it['kind']) ?></span></td>
<td style="word-break:break-all"><?= e($it['label']) ?></td>
<td><?= e($it['by'] ?: '—') ?></td>
<td style="font-size:12px;white-space:nowrap"><?= e($it['at']) ?></td>
<td style="white-space:nowrap">
  <?= adm_btn('/admin/trash?act=restore',['id'=>(int)$it['id']],'↩ 恢复','btn sm ok','把这条记录还原回数据库？') ?>
  <?= adm_btn('/admin/trash?act=purge',['id'=>(int)$it['id']],'彻底删除','btn sm gray','彻底删除这条留档（不可再恢复）？') ?>
</td></tr>
<?php endforeach; if(!$items): ?>
<tr><td colspan="6" style="text-align:center;color:var(--tx2);padding:24px">暂无留档记录</td></tr>
<?php endif; ?>
</table>
</div>
<script>
async function purgeAll(){
  if(!await askConfirm('确定清空全部留档？清空后就无法再恢复了。'))return;
  var r=await apiPost('/admin/trash?act=purge_all',{});
  if(r.ok){toast('✅ '+r.msg);setTimeout(function(){location.reload()},800)}else toast(r.msg||'失败',1);
}
</script>
<?php admin_footer(); ?>
