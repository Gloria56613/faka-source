<?php require __DIR__.'/_admin.php'; admin_header('环境诊断','settings'); ?>
<div class="panel">
  <h2>点击这里 →「运行诊断」</h2>
  <div class="hint">在你自己的手机/浏览器上实测 JS 能力，结果会回传到服务器，方便定位「按键点不动」到底是 JS 报错、网络被拦、还是弹窗被禁。</div>
  <div style="margin:12px 0"><button class="btn" id="runbtn" onclick="runDiag()">▶ 运行诊断</button>
  <button class="btn sm ghost" onclick="location.reload()">刷新</button></div>
  <div id="out" style="font-size:13px;line-height:1.9"></div>
</div>

<?php if ($last): ?>
<div class="panel" style="margin-top:16px"><h2>上次回传结果</h2>
<div class="hint" style="word-break:break-all">时间 <?= e($last['time'] ?? '') ?> · IP <?= e($last['ip'] ?? '') ?></div>
<div class="hint" style="word-break:break-all;margin-bottom:8px">UA <?= e($last['ua'] ?? '') ?></div>
<?php foreach (($last['items'] ?? []) as $it): $ok = !empty($it['ok']); ?>
  <div style="display:flex;gap:10px;padding:7px 0;border-bottom:1px dashed var(--line)">
    <b style="color:<?= $ok?'#16a34a':'#dc2626' ?>;flex:none;width:14px"><?= $ok?'✓':'✗' ?></b>
    <div style="flex:none;width:130px;color:var(--tx2)"><?= e((string)($it['name'] ?? '')) ?></div>
    <div style="flex:1;word-break:break-all"><?= e((string)($it['detail'] ?? '')) ?></div>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<script>
function add(name,ok,detail){
  var o=document.getElementById('out');
  var d=document.createElement('div');
  d.style.cssText='display:flex;gap:10px;padding:7px 0;border-bottom:1px dashed var(--line)';
  d.innerHTML='<b style="color:'+(ok?'#16a34a':'#dc2626')+';flex:none;width:14px">'+(ok?'✓':'✗')+'</b>'
    +'<div style="flex:none;width:130px;color:var(--tx2)"></div><div style="flex:1;word-break:break-all"></div>';
  d.children[1].textContent=name; d.children[2].textContent=detail;
  o.appendChild(d);
  RES.push({name:name,ok:ok?1:0,detail:String(detail)});
}
var RES=[];
async function runDiag(){
  var btn=document.getElementById('runbtn'); btn.disabled=true; btn.textContent='诊断中…';
  document.getElementById('out').innerHTML=''; RES=[];
  add('浏览器标识', true, navigator.userAgent.slice(0,90));
  add('页面内 CSRF', !!window.CSRF, window.CSRF? (window.CSRF.slice(0,10)+'…') : '缺失');
  add('Cookie 可用', navigator.cookieEnabled, navigator.cookieEnabled?'是':'否（登录态会丢）');
  // FormData 基本构造
  try{ var t=new FormData(); t.append('a','1'); add('FormData.append', t.get('a')==='1', 'ok'); }
  catch(e){ add('FormData.append', false, e.message); }
  // 旧 bug 复现：数组构造
  try{ new FormData([['a','1']]); add('FormData(数组) 构造', false, '竟然没报错（异常环境）'); }
  catch(e){ add('FormData(数组) 构造', true, '按预期抛错 → 已改用 append 写法'); }
  // fdOf 是否可用
  try{ add('页面 fdOf()', typeof fdOf==='function', typeof fdOf==='function' ? '存在（修复已生效）' : '缺失（可能是旧缓存页面，请强刷）'); }
  catch(e){ add('页面 fdOf()', false, '缺失，请强制刷新页面'); }
  // confirm 行为（WebView 常见静默 false）
  try{ add('window.confirm 存在', typeof confirm==='function', typeof confirm==='function'?'存在（但不一定弹窗，已改用自绘弹窗）':'不存在'); }
  catch(e){ add('window.confirm', false, e.message); }
  add('askConfirm 自绘弹窗', typeof window.askConfirm==='function', typeof window.askConfirm==='function'?'可用':'缺失，请强刷');
  // fetch GET
  try{
    var r=await fetch('/api/csrf',{cache:'no-store'});
    var j=await r.json();
    add('fetch GET /api/csrf', !!(j&&j.token), 'HTTP '+r.status+' token='+(j&&j.token?j.token.slice(0,8)+'…':'无'));
  }catch(e){ add('fetch GET /api/csrf', false, e.name+': '+e.message); }
  // fetch POST multipart（真实后台按钮用的方式）
  try{
    var fd=new FormData(); fd.append('_csrf',window.CSRF||''); fd.append('data',JSON.stringify(RES));
    var r2=await fetch('/admin/diag?act=report',{method:'POST',body:fd,headers:{'X-CSRF':window.CSRF||''}});
    var j2=await r2.json();
    add('fetch POST multipart', !!j2.ok, 'HTTP '+r2.status+' '+JSON.stringify(j2).slice(0,80));
  }catch(e){ add('fetch POST multipart', false, e.name+': '+e.message); }
  // 同源 POST 到真实接口（不落库，用 del id=0 试探，只会返回失败提示）
  try{
    var fd3=new FormData(); fd3.append('_csrf',window.CSRF||''); fd3.append('id','0');
    var r3=await fetch('/admin/coupons?act=del',{method:'POST',body:fd3,headers:{'X-CSRF':window.CSRF||''}});
    var j3=await r3.json();
    add('后台写接口连通', !!j3.ok, 'HTTP '+r3.status+' '+JSON.stringify(j3).slice(0,80));
  }catch(e){ add('后台写接口连通', false, e.name+': '+e.message); }
  // 回传第二次（把完整结果带上）
  try{
    var fd4=new FormData(); fd4.append('_csrf',window.CSRF||''); fd4.append('data',JSON.stringify(RES));
    await fetch('/admin/diag?act=report',{method:'POST',body:fd4,headers:{'X-CSRF':window.CSRF||''}});
    add('结果回传服务器', true, '已保存，可直接告诉店主');
  }catch(e){ add('结果回传服务器', false, e.message); }
  btn.disabled=false; btn.textContent='▶ 重新诊断';
}
</script>
<?php admin_footer(); ?>
