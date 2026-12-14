<?php require __DIR__.'/_admin.php'; admin_header('商品管理','products'); ?>
<div class="panel">
<div class="toolbar" style="border:0;background:none;box-shadow:none;padding:0"><button class="btn sm" onclick="editProd(0)">＋ 新增商品</button>
<a class="btn sm ghost" href="/admin/cards">管理卡密</a></div>
<table class="tbl"><tr><th>ID</th><th>商品</th><th>价格</th><th>库存</th><th>销量</th><th>发货</th><th>状态</th><th>操作</th></tr>
<?php foreach($prods as $p): ?>
<tr><td><?= (int)$p['id'] ?></td>
<td><b><?= e($p['title']) ?></b><br><span style="color:var(--tx2);font-size:12px"><?= e($p['cat_name']) ?> · <?= e($p['subtitle']) ?></span></td>
<td>¥<?= money($p['price']) ?><?= (float)$p['orig_price']>0?'<br><s style="color:var(--tx2);font-size:11px">¥'.money($p['orig_price']).'</s>':'' ?></td>
<td><?= $p['delivery_type']==='card' ? ((int)$p['stock']<=3?'<span style="color:var(--warn)">'.(int)$p['stock'].'</span>':(int)$p['stock']) : '—' ?></td>
<td><?= (int)$p['sales'] ?></td>
<td><?= ['card'=>'自动','template'=>'模板','manual'=>'人工'][$p['delivery_type']] ?></td>
<td><?= $p['status']==1?'<span class="st s2">上架</span>':($p['status']==2?'<span class="st s0">维护</span>':'<span class="st s3">下架</span>') ?></td>
<td><button class="btn sm ghost" onclick='editProd(<?= json_encode($p, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'>编辑</button>
<?= adm_btn('/admin/products?act=del',['id'=>(int)$p['id']],'删除','btn sm err','删除商品「'.$p['title'].'」及其全部未售卡密？不可恢复。') ?></td></tr>
<?php endforeach; if(!$prods): ?><tr><td colspan="8" style="text-align:center;color:var(--tx2)">还没有商品，点右上角新增</td></tr><?php endif; ?>
</table></div>

<div class="modal-bg" id="mm"><div class="modal">
<h3 id="mtitle">新增商品</h3>
<form id="pf" onsubmit="return saveProd(event)">
<input type="hidden" name="id" value="0">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:0 14px">
<div class="fld"><label>商品名称 <span class="req">*</span></label><input name="title" required></div>
<div class="fld"><label>分类</label><select name="cat_id" id="catsel"></select></div>
<div class="fld"><label>副标题（卖点一句话）</label><input name="subtitle"></div>
<div style="grid-column:1/-1"><?= img_field('image', '', ['label'=>'商品图片','hint'=>'建议 4:3 或 16:9，展示在商品卡片上；可点击/拖拽/粘贴上传','ratio'=>'4/3','id'=>'u_prodimg']) ?></div>
<div class="fld"><label>售价 ¥ <span class="req">*</span></label><input name="price" type="number" step="0.01" min="0.01" required></div>
<div class="fld"><label>划线原价 ¥（0=不显示）</label><input name="orig_price" type="number" step="0.01" min="0" value="0"></div>
<div class="fld"><label>发货方式</label><select name="delivery_type"><option value="card">卡密自动发货</option><option value="template">固定内容自动发货</option><option value="manual">人工发货</option></select></div>
<div class="fld"><label>手续费承担</label><select name="fee_mode"><option value="buyer">买家承担</option><option value="shop">商家承担</option></select></div>
<div class="fld"><label>总量限购（0=不限）</label><input name="limit_total" type="number" min="0" value="0"></div>
<div class="fld"><label>每日限购（0=不限）</label><input name="limit_daily" type="number" min="0" value="0"></div>
<div class="fld"><label>下单要求</label><select name="contact_type"><option value="none">无需联系方式</option><option value="phone">手机号</option><option value="email">邮箱</option></select></div>
<div class="fld"><label>需要查单密码</label><select name="need_query_pw"><option value="1">是（推荐）</option><option value="0">否</option></select></div>
<div class="fld"><label>状态</label><select name="status"><option value="1">上架</option><option value="2">维护</option><option value="0">下架</option></select></div>
<div class="fld"><label>排序（大在前）</label><input name="sort" type="number" value="0"></div>
</div>
<div class="fld"><label>自动发货内容模板（{card}=卡密 {count}=数量 {title}=商品名）</label><textarea name="template_text" placeholder="【<?= e(shop_setting('shop_name','')) ?>】您的订单 {no}&#10;{card}&#10;售后联系店主 QQ"></textarea></div>
<div class="fld"><label>购买须知/发货说明（显示在详情页）</label><textarea name="delivery_text"></textarea></div>
<div style="display:flex;gap:10px;justify-content:flex-end"><button type="button" class="btn gray" onclick="closeModal('mm')">取消</button><button class="btn">保存</button></div>
</form></div></div>
<?php
// 只取当前商户自己的分类，避免把其他租户的分类名带到页面/下拉框
$__catsSt = db()->prepare('SELECT id,name FROM categories WHERE merchant_id=? ORDER BY sort, id DESC');
$__catsSt->execute([mid_new()]);
$__cats = $__catsSt->fetchAll();
?>
<script>
const CATS=<?= json_encode($__cats, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>;
function fillCats(sel){
  const box=document.getElementById('catsel');
  box.textContent='';
  const o0=document.createElement('option'); o0.value='0'; o0.textContent='未分类'; box.appendChild(o0);
  CATS.forEach(function(c){
    const o=document.createElement('option');
    o.value=String(c.id);
    o.textContent=String(c.name==null?'':c.name);
    if(Number(c.id)===Number(sel)) o.selected=true;
    box.appendChild(o);
  });
}
fillCats(0);
function editProd(p){document.getElementById('mtitle').textContent=p.id?'编辑商品 #'+p.id:'新增商品';
  const f=document.getElementById('pf');
  ['id','title','subtitle','image','price','orig_price','delivery_type','fee_mode','limit_total','limit_daily','contact_type','need_query_pw','status','sort','template_text','delivery_text','cat_id'].forEach(k=>{
    const el=f.elements[k]; if(el) el.value = p[k]!==undefined? p[k] : (el.tagName==='SELECT'? el.options[0].value : (el.type==='number'?0:''));});
  if(window.upSetPrev) upSetPrev('u_prodimg', f.elements['image'] ? f.elements['image'].value : '');
  fillCats(p.cat_id||0);openModal('mm')}
async function saveProd(ev){ev.preventDefault();
  const r=await apiPost('/admin/products?act=save',Object.fromEntries(new FormData(ev.target)));
  if(r.ok){toast('已保存');closeModal('mm');setTimeout(()=>location.reload(),500)}else toast(r.msg||'失败',1);return false}
</script>
<?php admin_footer(); ?>
