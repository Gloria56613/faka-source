<?php require __DIR__.'/_admin.php'; admin_header('商品分类','categories'); ?>
<div class="panel">
<form class="sw" onsubmit="return saveCat(event)" style="margin-bottom:18px">
<input type="hidden" name="id" id="cid" value="0">
<input name="name" id="cname" placeholder="新分类名称" style="max-width:220px" required>
<input name="sort" id="csort" type="number" value="0" style="width:90px" title="排序">
<button class="btn sm" id="csave">添加</button>
<button type="button" class="btn gray sm" id="ccancel" style="display:none" onclick="editCat(0,'',0)">取消编辑</button>
</form>
<table class="tbl"><tr><th>ID</th><th>名称</th><th>排序</th><th>商品数</th><th>显示</th><th></th></tr>
<?php foreach($list as $c): ?>
<tr><td><?= (int)$c['id'] ?></td><td><b><?= e($c['name']) ?></b></td><td><?= (int)$c['sort'] ?></td><td><?= (int)$c['n'] ?></td>
<td><?= $c['hidden']?'<span class="st s3">隐藏</span>':'<span class="st s2">显示</span>' ?></td>
<td><button class="btn sm ghost" onclick="editCat(<?= (int)$c['id'] ?>,'<?= e(addslashes($c['name'])) ?>',<?= (int)$c['sort'] ?>)">编辑</button>
<?= adm_btn('/admin/categories?act=save',['id'=>(int)$c['id'],'name'=>$c['name'],'sort'=>(int)$c['sort'],'hidden'=>$c['hidden']?0:1], $c['hidden']?'显示':'隐藏', 'btn sm gray') ?>
<?= adm_btn('/admin/categories?act=del',['id'=>(int)$c['id']],'删除','btn sm err','删除分类「'.$c['name'].'」？其下商品不会被删除。') ?></td></tr>
<?php endforeach; ?>
</table></div>
<script>
function editCat(id,name,sort){document.getElementById('cid').value=id;document.getElementById('cname').value=name;document.getElementById('csort').value=sort;
  document.getElementById('csave').textContent=id?'保存修改':'添加';document.getElementById('ccancel').style.display=id?'':'none';document.getElementById('cname').focus()}
async function saveCat(ev){ev.preventDefault();
  const r=await apiPost('/admin/categories?act=save',{id:document.getElementById('cid').value,name:document.getElementById('cname').value,sort:document.getElementById('csort').value,hidden:0});
  if(r.ok){toast('已保存');setTimeout(()=>location.reload(),500)}else toast(r.msg,1);return false}
</script>
<?php admin_footer(); ?>
