<?php function admin_header(string $title, string $nav='dashboard'): void {
  $f = admin_flash();
?>
<!doctype html><html lang="zh-CN"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title><?= e($title) ?> · 管理后台</title>
<link rel="stylesheet" href="/shop/assets/shop.css?v=21"></head><body>
<div class="al" id="al">
<aside class="side" id="fkside">
  <div class="b"><span>🛍 <?= e(mb_substr((string)(merchant()['shop_name'] ?? '梦璃发卡网'), 0, 10)) ?></span>
    <button type="button" class="side-x" onclick="navClose()" aria-label="收起菜单">✕</button>
  </div>
  <?php $__mu = merchant() ? shop_url(merchant()) : ''; ?>
  <?php if ($__mu): ?>
  <a href="<?= e($__mu) ?>" target="_blank" class="side-shop">
    <span style="font-size:11.5px">🔗 我的店铺</span>
    <span style="font-size:10.5px;opacity:.7;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e(preg_replace('#^https?://#', '', $__mu)) ?></span>
  </a>
  <?php endif; ?>
  <div class="side-grp">核心运营</div>
  <a href="/admin/" class="<?= $nav==='dashboard'?'on':'' ?>">📊 <span>仪表盘</span></a>
  <a href="/admin/orders" class="<?= $nav==='orders'?'on':'' ?>">🧾 <span>订单管理</span></a>
  <a href="/admin/products" class="<?= $nav==='products'?'on':'' ?>">📦 <span>商品管理</span></a>
  <a href="/admin/cards" class="<?= $nav==='cards'?'on':'' ?>">🎫 <span>卡密库存</span></a>

  <div class="side-grp">营销工具</div>
  <a href="/admin/coupons" class="<?= $nav==='coupons'?'on':'' ?>">🏷 <span>优惠券</span></a>
  <a href="/admin/categories" class="<?= $nav==='categories'?'on':'' ?>">🗂 <span>商品分类</span></a>

  <div class="side-grp">店铺设置</div>
  <a href="/admin/settings" class="<?= $nav==='settings'?'on':'' ?>">⚙️ <span>支付与店铺</span></a>
  <a href="/admin/guide" class="<?= $nav==='guide'?'on':'' ?>">📖 <span>收款配置指引</span></a>
  <a href="/admin/extend" class="<?= $nav==='extend'?'on':'' ?>">🧩 <span>扩展中心</span></a>

  <div class="side-grp">公告通知</div>
  <a href="/admin/announce" class="<?= $nav==='announce'?'on':'' ?>">📢 <span><?= is_super() ? '平台公告' : '平台公告（只读）' ?></span></a>

  <div class="side-grp">资金</div>
  <a href="/admin/withdraws" class="<?= $nav==='withdraw'?'on':'' ?>">💰 <span>余额提现</span></a>

  <?php if (is_super()): ?>
  <div class="side-grp">平台管理</div>
  <a href="/admin/orders?scope=platform" class="<?= $nav==='platform_orders'?'on':'' ?>">💳 <span>平台代收订单</span></a>
  <a href="/admin/merchants" class="<?= $nav==='merchants'?'on':'' ?>">🏪 <span>商户管理</span></a>
  <a href="/admin/logs" class="<?= $nav==='logs'?'on':'' ?>">🔐 <span>登录记录</span></a>
  <a href="/admin/ipblock" class="<?= $nav==='ipblock'?'on':'' ?>">🛡 <span>IP 拉黑管理</span></a>
  <a href="/admin/trash" class="<?= $nav==='trash'?'on':'' ?>">♻️ <span>回收站</span></a>
  <a href="/admin/diag" class="<?= $nav==='diag'?'on':'' ?>">🩺 <span>环境诊断</span></a>
  <?php else: ?>
  <div class="side-grp">其他</div>
  <a href="/admin/logs" class="<?= $nav==='logs'?'on':'' ?>">🔐 <span>登录记录</span></a>
  <a href="/admin/diag" class="<?= $nav==='diag'?'on':'' ?>">🩺 <span>环境诊断</span></a>
  <?php endif; ?>

  <?php $__fbEmail = function_exists('feedback_email') ? feedback_email() : ''; ?>
  <?php if ($__fbEmail !== ''): ?>
  <?php
    $__fbM = merchant() ?: [];
    $__fbBody = "店铺：" . (string)($__fbM['shop_name'] ?? '')
      . "\n账号：" . (string)($__fbM['username'] ?? '')
      . "\n版本：" . FK_VERSION
      . "\n\n我的建议 / 问题：\n\n（请勿在邮件中发送支付密钥、密码、SMTP 授权码、数据库密码或买家隐私信息）";
    $__fbHref = 'mailto:' . $__fbEmail
      . '?subject=' . rawurlencode('发卡网源码 建议反馈')
      . '&body=' . rawurlencode($__fbBody);
  ?>
  <div class="side-grp">帮助与反馈</div>
  <a href="<?= e($__fbHref) ?>" title="发送邮件至 <?= e($__fbEmail) ?>" aria-label="建议反馈（发送邮件）">💡 <span>建议反馈</span></a>
  <?php endif; ?>

  <div class="side-foot">
    <?php
    $__mm = merchant();
    $__myShop = ($__mm && !empty($__mm['slug']))
      ? base_url() . '/s/' . rawurlencode((string)$__mm['slug'])
      : '/shop/';
    ?>
    <a href="<?= e($__myShop) ?>" target="_blank">🌐 <span>查看店铺</span></a>
    <a href="/admin/logout" class="out">🚪 <span>退出登录</span></a>
  </div>
</aside>
<div class="scrim" id="fkscrim" onclick="navClose()"></div>

<div class="ac">
  <div class="top">
    <button type="button" class="burger" onclick="navToggle()" aria-label="打开菜单"><i></i><i></i><i></i></button>
    <h1><?= e($title) ?></h1>
    <?php $__tm = merchant(); $__topShop = ($__tm && !empty($__tm['slug'])) ? base_url() . '/s/' . rawurlencode((string)$__tm['slug']) : '/shop/'; ?>
    <div class="r"><a class="btn sm ghost" href="<?= e($__topShop) ?>" target="_blank" title="前台预览">🌐 前台</a></div>
  </div>
  <?php if ($f): ?><div class="flash <?= $f['ok']?'ok':'err' ?>"><?= e((string)($f['msg'] ?? ($f['ok']?'操作成功':'操作失败'))) ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['login_alert'])): ?>
  <div class="flash err" style="display:flex;gap:9px;align-items:flex-start">
    <span>⚠️</span><span style="flex:1"><?= e($_SESSION['login_alert']) ?></span>
    <span class="copy" onclick="this.parentElement.remove()">知道了</span>
  </div>
  <?php unset($_SESSION['login_alert']); endif; ?>
<?php require_once __DIR__ . '/_announce.php'; admin_announce_gate(); ?>
<?php } function admin_footer(): void { ?>
</div></div>
<div id="toast"></div>
<script>
window.CSRF='<?= csrf_token() ?>';

/* ===== 抽屉导航 ===== */
function navToggle(){ document.body.classList.toggle('nav-open'); }
function navClose(){ document.body.classList.remove('nav-open'); }
(function(){
  document.addEventListener('keydown',function(e){ if(e.key==='Escape') navClose(); });
  // 点菜单项后自动收起
  document.addEventListener('click',function(e){
    var a=e.target.closest && e.target.closest('.side a');
    if(a) setTimeout(navClose,140);
  });
})();


function toast(m,err){var t=document.getElementById('toast');if(!t)return;
  t.textContent=m;t.className=err?'show err':'show';clearTimeout(t._h);t._h=setTimeout(function(){t.className=''},3000)}

/* 关键修复：FormData 构造器不接受数组，必须 append（旧写法会直接抛 TypeError，按钮全哑） */
function fdOf(data){
  var fd=new FormData();
  if(data instanceof FormData)return data;
  Object.keys(data||{}).forEach(function(k){
    var v=data[k];
    fd.append(k,(v===undefined||v===null)?'':v);
  });
  return fd;
}

async function apiPost(url,data){
  var r=await fetch(url,{method:'POST',body:fdOf(data),headers:{'X-CSRF':window.CSRF}})
    .then(function(x){return x.json()}).catch(function(){return {ok:0,msg:'网络异常'}});
  if(!r.ok&&String(r.msg||'').indexOf('过期')>=0){
    var t=await fetch('/api/csrf').then(function(x){return x.json()}).catch(function(){return null});
    if(t&&t.token){window.CSRF=t.token;
      r=await fetch(url,{method:'POST',body:fdOf(data),headers:{'X-CSRF':window.CSRF}})
        .then(function(x){return x.json()}).catch(function(){return {ok:0,msg:'网络异常'}});}
  }
  return r;
}

async function act(url,data,cb){
  try{
    var r=await apiPost(url,data);
    if(r.ok){toast(r.msg||'操作成功');cb?cb(r):setTimeout(function(){location.reload()},600)}
    else toast(r.msg||'操作失败',1);
  }catch(e){toast('操作失败：'+e.message,1)}
}

/* WebView 里 window.confirm 会静默返回 false，改用自绘弹窗 */
function askConfirm(msg){
  return new Promise(function(res){
    var m=document.getElementById('fkask');
    if(!m){
      m=document.createElement('div');m.id='fkask';
      m.style.cssText='position:fixed;left:0;top:0;right:0;bottom:0;background:rgba(0,0,0,.45);z-index:99999;display:none;align-items:center;justify-content:center;padding:24px';
      var box=document.createElement('div');
      box.style.cssText='background:#fff;border-radius:14px;padding:20px;max-width:360px;width:100%;box-shadow:0 12px 40px rgba(0,0,0,.28);font-size:14px;line-height:1.65;color:#111;box-sizing:border-box';
      box.innerHTML='<div id="fkaskmsg" style="margin-bottom:16px"></div>'
        +'<div style="display:flex;gap:10px;justify-content:flex-end">'
        +'<button type="button" class="btn sm gray" id="fkaskno">取消</button>'
        +'<button type="button" class="btn sm err" id="fkaskyes">确定</button></div>';
      m.appendChild(box);document.body.appendChild(m);
      m.querySelector('#fkaskno').onclick=function(){m.style.display='none';if(m._r)m._r(false)};
      m.querySelector('#fkaskyes').onclick=function(){m.style.display='none';if(m._r)m._r(true)};
    }
    m._r=res;m.querySelector('#fkaskmsg').textContent=msg;m.style.display='flex';
  });
}
window.askConfirm=askConfirm;

function copyTxt(s,m){
  if(navigator.clipboard&&navigator.clipboard.writeText){
    navigator.clipboard.writeText(s).then(function(){toast(m||'已复制')}).catch(function(){fb(s,m)});
  }else fb(s,m);
  function fb(txt,msg){var ta=document.createElement('textarea');ta.value=txt;document.body.appendChild(ta);
    ta.select();try{document.execCommand('copy');toast(msg||'已复制')}catch(e){toast('复制失败',1)}ta.remove()}
}
function openModal(id){var e=document.getElementById(id);if(e)e.classList.add('show')}
function closeModal(id){var e=document.getElementById(id);if(e)e.classList.remove('show')}

/* 原生行内表单增强：有 JS 时弹自绘确认+无刷新；JS 失效时浏览器原生提交照样生效 */
document.addEventListener('submit',async function(ev){
  var f=ev.target;
  if(!f||!f.classList||!f.classList.contains('ifm'))return;
  ev.preventDefault();
  var c=f.dataset.confirm;
  if(c){var ok=await askConfirm(c);if(!ok)return;}
  var btn=f.querySelector('button');
  if(btn){btn.disabled=true;btn._t=btn.textContent;btn.textContent='处理中…'}
  /* 关键：把 _form 去掉，服务端才回 JSON；否则会返回 302→HTML，json() 抛错后
     又退化成原生提交，等于一次点击发出两次删除请求（会误删第二条记录） */
  var fd=new FormData(f);
  fd.delete('_form');
  fd.delete('_back');
  var r=null;
  try{
    var resp=await fetch(f.action,{method:'POST',body:fd,headers:{'X-CSRF':window.CSRF,'Accept':'application/json'}});
    r=await resp.json();
  }catch(e){r={ok:0,msg:'网络异常或页面已过期，请刷新后重试'}}
  if(r&&r.ok){toast(r.msg||'操作成功');setTimeout(function(){location.reload()},500)}
  else{toast((r&&r.msg)||'操作失败',1);if(btn){btn.disabled=false;btn.textContent=btn._t}}
},false);

/* ===== 图片上传组件 ===== */
async function upOnPick(inp, id){
  if(!inp.files || !inp.files[0]) return;
  await upSend(inp.files[0], id);
  inp.value='';
}
function upSetPrev(id, url){
  var prev=document.getElementById(id+'_prev'), urlEl=document.getElementById(id+'_url'), del=document.getElementById(id+'_del');
  if(!prev) return;
  var img=prev.querySelector('img');
  if(url){
    if(!img){prev.innerHTML='<img alt="">';img=prev.querySelector('img')}
    img.src=url;
    if(urlEl) urlEl.value=url;
    if(del) del.style.display='';
  }else{
    prev.innerHTML='<span class="upempty">🖼</span>';
    if(urlEl) urlEl.value='';
    if(del) del.style.display='none';
  }
}
function upClear(id){ upSetPrev(id, ''); }
async function upSend(file, id){
  if(!file) return;
  if(!/^image\//.test(file.type)){ toast('请选择图片文件', 1); return; }
  if(file.size > 8*1024*1024){ toast('图片不能超过 8MB', 1); return; }
  var prog=document.getElementById(id+'_prog');
  if(prog){ prog.classList.add('on'); prog.querySelector('i').style.width='12%'; }
  var fd=new FormData(); fd.append('file', file);
  try{
    var t=setInterval(function(){ var b=prog&&prog.querySelector('i');
      if(b){ var w=parseFloat(b.style.width)||12; b.style.width=Math.min(88, w + Math.random()*18)+'%'; } }, 220);
    var r=await fetch('/admin/upload',{method:'POST',body:fd,headers:{'X-CSRF':window.CSRF}}).then(function(x){return x.json()});
    clearInterval(t);
    if(prog){ prog.querySelector('i').style.width='100%'; }
    if(r && r.ok){
      upSetPrev(id, r.url);
      toast('图片已上传' + (r.kb ? '（' + r.kb + 'KB）' : ''));
    }else{
      toast((r&&r.msg)||'上传失败', 1);
    }
  }catch(e){ toast('上传失败：'+e.message, 1); }
  finally{ setTimeout(function(){ if(prog){ prog.classList.remove('on'); prog.querySelector('i').style.width='0'; } }, 420); }
}
function upPaste(id){
  toast('按 Ctrl+V 粘贴剪贴板里的图片');
  window._upTarget = id;
  navigator.clipboard && navigator.clipboard.read && navigator.clipboard.read().then(function(items){
    for(var i=0;i<items.length;i++){
      var types=items[i].types||[];
      for(var j=0;j<types.length;j++){
        if(/^image\//.test(types[j])){
          items[i].getType(types[j]).then(function(blob){
            upSend(new File([blob], 'pasted.png', {type: blob.type}), window._upTarget);
          });
          return;
        }
      }
    }
    toast('剪贴板里没有图片', 1);
  }).catch(function(){ toast('浏览器不允许读取剪贴板，请用「选择图片」或直接 Ctrl+V', 1); });
}
(function(){
  // 全局粘贴：粘贴图片到当前聚焦的上传组件
  document.addEventListener('paste', function(e){
    var id = window._upTarget;
    if(!id) return;
    var items = (e.clipboardData && e.clipboardData.items) || [];
    for(var i=0;i<items.length;i++){
      if(/^image\//.test(items[i].type)){
        e.preventDefault();
        upSend(items[i].getAsFile(), id);
        return;
      }
    }
  });
  // 拖拽上传
  document.addEventListener('dragover', function(e){
    var b=e.target.closest && e.target.closest('.upbox');
    if(b){ e.preventDefault(); b.classList.add('drag'); }
  });
  document.addEventListener('dragleave', function(e){
    var b=e.target.closest && e.target.closest('.upbox');
    if(b) b.classList.remove('drag');
  });
  document.addEventListener('drop', function(e){
    var b=e.target.closest && e.target.closest('.upbox');
    if(!b) return;
    e.preventDefault(); b.classList.remove('drag');
    var id=b.querySelector('.upprev');
    if(!id) return;
    id=id.id.replace(/_prev$/,'');
    var f=e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
    if(f) upSend(f, id);
  });
  // 点击预览图也可直接选图
  document.querySelectorAll('.upprev').forEach(function(p){
    p.style.cursor='pointer';
    p.addEventListener('click', function(){
      var id=p.id.replace(/_prev$/,'');
      window._upTarget = id;
      var box=p.closest('.upbox');
      var inp=box && box.querySelector('input[type=file]');
      if(inp) inp.click();
    });
  });
})();

/* ===== 后台增强交互 ===== */
(function(){
  // 顶栏右侧实时时钟
  var top = document.querySelector('.ac .top .r');
  if (top && !document.getElementById('fclock')) {
    var c = document.createElement('span');
    c.id = 'fclock';
    c.style.cssText = 'font-size:12px;color:var(--tx2);font-variant-numeric:tabular-nums;white-space:nowrap;margin-right:2px';
    top.insertBefore(c, top.firstChild);
    var tick = function(){
      var d = new Date(), p = function(n){ return String(n).padStart(2,'0'); };
      c.textContent = p(d.getMonth()+1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    };
    tick(); setInterval(tick, 1000);
  }

  // 键盘快捷键：/ 聚焦搜索，g d 回仪表盘
  var last = 0;
  document.addEventListener('keydown', function(e){
    if (/^(INPUT|TEXTAREA|SELECT)$/.test((e.target.tagName || ''))) return;
    if (e.key === '/') {
      var inp = document.querySelector('input[type=search], .toolbar input, input[name=kw]');
      if (inp) { e.preventDefault(); inp.focus(); }
    }
    if (e.key === 'g') { last = Date.now(); return; }
    if (e.key === 'd' && Date.now() - last < 800) location = '/admin/';
  });

  // 长表格行点击高亮（防误点）
  document.querySelectorAll('.tbl tbody tr, .tbl tr').forEach(function(tr){
    tr.addEventListener('click', function(ev){
      if (ev.target.closest('button, a, input, form')) return;
      document.querySelectorAll('.tbl tr.sel').forEach(function(x){ x.classList.remove('sel'); });
      tr.classList.add('sel');
    });
  });
})();
</script></body></html>
<?php }
