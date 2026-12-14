<?php require __DIR__.'/_admin.php'; admin_header('卡密库存','cards'); ?>
<div class="panel" style="margin-bottom:16px">
<h2>批量导入卡密</h2>
<div class="fld"><label>选择商品</label><select id="tsel" onchange="location='/admin/cards?p='+this.value">
<option value="0">— 请选择 —</option>
<?php foreach($prods as $p): ?><option value="<?= (int)$p['id'] ?>" <?= $pid===$p['id']?'selected':'' ?>><?= e($p['title']) ?>（在售 <?= (int)$p['stock'] ?> / 已售 <?= (int)$p['sold'] ?>）</option><?php endforeach; ?>
</select></div>
<?php if($pid): ?>
<div class="fld"><label>粘贴卡密（一个换行 = 一张卡密，无需填数量；自动去重）</label>
<textarea id="cards" rows="8" placeholder="ABC123-DEF456&#10;XXXX-YYYY&#10;……直接粘贴，下面会自动识别张数" oninput="upd()" onchange="upd()" onpaste="setTimeout(upd,30)"></textarea></div>
<div id="cnt" style="font-size:13.5px;margin:6px 0 12px;color:var(--tx2)">还没粘贴内容</div>
<label style="font-size:12.5px;color:var(--tx2);display:flex;align-items:center;gap:6px;margin-bottom:12px">
  <input type="checkbox" id="merge" onchange="upd()" style="width:auto"> 卡密被换行截断时合并成一张（从聊天窗口复制常出现，勾上更准）
</label>
<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
  <button class="btn" id="impbtn" onclick="imp()" disabled>导入</button>
  <label class="btn gray sm" style="cursor:pointer">从 .txt 文件<input type="file" hidden accept=".txt,text/plain" onchange="rd(this)"></label>
  <button class="btn ghost sm" onclick="document.getElementById('cards').value='';upd()">清空输入框</button>
  <?php if($stockN>0): ?><button class="btn sm err" onclick="clearAll()">清空该商品未售卡密（<?= (int)$stockN ?> 张）</button><?php endif; ?>
</div>
<details style="margin-top:14px"><summary style="font-size:13px;color:var(--tx2);cursor:pointer">随机生成卡密（可选）</summary>
<div style="display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap">
  <input id="gennum" type="number" value="10" min="1" max="1000" style="width:90px">
  <span style="font-size:12.5px;color:var(--tx2)">条 · 12位（XXXX-XXXX-XXXX）</span>
  <button class="btn ghost sm" onclick="gen()">生成并填入输入框</button>
</div>
</details>
<?php endif; ?>
</div>

<?php if($pid): ?>
<div class="panel"><h2>卡密列表（第 <?= $page ?> / <?= max(1,(int)ceil($total/$size)) ?> 页 · 共 <?= $total ?> 条 · 在售 <?= (int)$stockN ?> · 已售 <?= (int)$soldN ?>）</h2>
<table class="tbl"><tr><th>ID</th><th>内容</th><th>状态</th><th>售出订单</th><th>入库时间</th><th></th></tr>
<?php foreach($cards as $c): ?>
<tr><td><?= (int)$c['id'] ?></td>
<td style="font-family:monospace;word-break:break-all"><?= e($c['content']) ?>
  <span class="copy" data-c="<?= e($c['content']) ?>" onclick="copyTxt(this.dataset.c,'已复制')">复制</span></td>
<td><?= $c['status']==1?'<span class="st s3">已售</span>':'<span class="st s2">在售</span>' ?></td>
<td><?= $c['order_id']?(int)$c['order_id']:'—' ?></td><td><?= e($c['created_at']) ?></td>
<td><?php if($c['status']==0): ?><?= adm_btn('/admin/cards?act=del',['id'=>(int)$c['id']],'删除','btn sm err','删除这条未售卡密？') ?><?php endif; ?></td></tr>
<?php endforeach; if(!$cards): ?><tr><td colspan="6" style="text-align:center;color:var(--tx2)">还没有卡密，先在上面粘贴导入</td></tr><?php endif; ?>
</table>
<div class="pager"><?php $tp=max(1,(int)ceil($total/$size)); for($i=1;$i<=$tp;$i++): if($i==1||$i==$tp||abs($i-$page)<=2): ?>
<a class="<?= $i===$page?'cur':'' ?>" href="/admin/cards?p=<?= $pid ?>&page=<?= $i ?>"><?= $i ?></a>
<?php elseif(abs($i-$page)===3): ?><span>…</span><?php endif; endfor; ?></div>
</div>
<script>
var PID=<?= (int)$pid ?>, LAST=0, TM=null;
function lines(s){
  s=(s||'').replace(/\uFEFF/g,'');
  var a=s.split(/\r\n|\r|\n/), o=[];
  for(var i=0;i<a.length;i++){var t=a[i].trim(); if(t)o.push(t)}
  return o;
}
function mergeWrapped(a){
  if(a.length<2)return a;
  var lens=a.map(function(x){return x.length}), f={}, mode=0, best=-1;
  lens.forEach(function(n){f[n]=(f[n]||0)+1});
  Object.keys(f).forEach(function(k){var n=+k,c=f[k];
    if(c>best||(c===best&&n>mode)){best=c;mode=n}});
  if(mode<8)return a;
  var out=[];
  a.forEach(function(l){
    if(out.length&&l.length<mode*0.6) out[out.length-1]+=l;
    else out.push(l);
  });
  return out;
}
function localCount(){
  var a=lines(document.getElementById('cards').value);
  if(document.getElementById('merge').checked) a=mergeWrapped(a);
  var seen={},c=0,dup=0;
  a.forEach(function(x){ if(x.length>1000)return; if(seen[x]){dup++;return} seen[x]=1;c++ });
  return {count:c,dup:dup};
}
function upd(){
  var ta=document.getElementById('cards'), box=document.getElementById('cnt'), btn=document.getElementById('impbtn');
  if(!ta.value.trim()){box.textContent='还没粘贴内容';btn.disabled=true;btn.textContent='导入';return}
  var lc=localCount();
  box.innerHTML='识别到 <b style="color:var(--ok);font-size:15px">'+lc.count+'</b> 张卡密'
    +(lc.dup?'，粘贴内重复 '+lc.dup+' 张已自动忽略':'')
    +' <span style="color:var(--tx2)">（以服务器最终校验为准）</span>';
  btn.disabled=lc.count===0; btn.textContent='导入 '+lc.count+' 张';
  clearTimeout(TM);
  TM=setTimeout(async function(){
    try{
      var r=await apiPost('/admin/cards?act=parse',{cards:ta.value,merge:document.getElementById('merge').checked?1:0});
      if(r.ok){
        box.innerHTML='识别到 <b style="color:var(--ok);font-size:15px">'+r.count+'</b> 张卡密'
          +(r.dup?'，粘贴内重复 '+r.dup+' 张已忽略':'')
          +(r.too_long?'，超长 '+r.too_long+' 张将丢弃':'');
        btn.disabled=r.count===0; btn.textContent='导入 '+r.count+' 张';
      }
    }catch(e){}
  },450);
}
async function doImp(text){
  if(!text.trim())return toast('卡密为空',1);
  var btn=document.getElementById('impbtn'); btn.disabled=true;
  var r=await apiPost('/admin/cards?act=import',{product_id:PID,cards:text,merge:document.getElementById('merge').checked?1:0});
  if(r.ok){toast('✅ '+r.msg);setTimeout(function(){location.reload()},800)}
  else{toast(r.msg||'导入失败',1);btn.disabled=false;upd()}
}
function imp(){doImp(document.getElementById('cards').value)}
function gen(){
  var n=Math.min(1000,Math.max(1,parseInt(document.getElementById('gennum').value)||1));
  var c='ABCDEFGHJKLMNPQRSTUVWXYZ23456789', arr=[];
  for(var i=0;i<n;i++){var s='';for(var j=0;j<12;j++)s+=c[Math.floor(Math.random()*c.length)];
    arr.push(s.slice(0,4)+'-'+s.slice(4,8)+'-'+s.slice(8))}
  document.getElementById('cards').value=arr.join('\n'); upd(); toast('已生成 '+n+' 张，点导入入库');
}
function rd(inp){
  var f=inp.files[0]; if(!f)return;
  var r=new FileReader();
  r.onload=function(){document.getElementById('cards').value=String(r.result);upd();toast('已读取，检查张数后点导入')};
  r.readAsText(f);
}
async function clearAll(){
  if(!await askConfirm('确认清空该商品全部「未售」卡密？已售的记录不受影响；删除会留档可恢复。'))return;
  var r=await apiPost('/admin/cards?act=clear',{product_id:PID});
  if(r.ok){toast('✅ '+r.msg);setTimeout(function(){location.reload()},800)}else toast(r.msg||'失败',1);
}
upd();
</script>
<?php endif; ?>
<?php admin_footer(); ?>
