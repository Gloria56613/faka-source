<?php
$isSetup = !empty($setup);
$mailOk = $isSetup || !empty($mailOn);
?>
<!doctype html><html lang="zh-CN"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= $isSetup ? '首次初始化 · 创建平台管理员' : '免费开通店铺' ?> · <?= e(setting('shop_name','发卡平台')) ?></title>
<link rel="stylesheet" href="/shop/assets/shop.css?v=20">
<style>
body{background:#f5f6fb}
.reg{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:26px 16px;
  background:radial-gradient(1100px 560px at 15% -10%,#e9e6ff 0%,transparent 55%),
             radial-gradient(900px 520px at 110% 110%,#f3e8ff 0%,transparent 50%),#f5f6fb}
.reg .card{width:100%;max-width:432px;background:#fff;border-radius:20px;padding:32px 28px 26px;
  box-shadow:0 2px 4px rgba(16,24,40,.03),0 18px 50px rgba(76,86,180,.13);border:1px solid rgba(233,236,244,.9);
  animation:in .42s cubic-bezier(.22,.61,.36,1) both}
.reg .brand{display:flex;flex-direction:column;align-items:center;margin-bottom:22px}
.reg .mark{width:54px;height:54px;border-radius:16px;background:linear-gradient(135deg,#6d5efc,#9b6dff);
  display:flex;align-items:center;justify-content:center;font-size:25px;box-shadow:0 8px 24px rgba(109,94,252,.34);margin-bottom:13px}
.reg h1{font-size:19px;font-weight:800;letter-spacing:-.02em;margin:0}
.reg .sub{font-size:12.5px;color:var(--tx2);margin-top:5px;text-align:center;line-height:1.6}
.reg .fld{margin-bottom:13px}
.reg .fld label{font-size:12.5px;color:#5b6479;font-weight:600;margin-bottom:6px;display:block}
.reg input{height:45px;font-size:14.5px}
.reg .row2{display:grid;grid-template-columns:1fr auto;gap:8px}
.reg .btn.code{height:45px;white-space:nowrap;padding:0 15px;font-size:13px}
.reg .btn.main{width:100%;height:47px;font-size:15px;font-weight:700;border-radius:12px;letter-spacing:.03em;margin-top:6px}
.reg .err{background:#fef3f2;border:1px solid #fecdc9;color:#b42318;border-radius:11px;padding:10px 13px;
  font-size:13px;margin-bottom:14px;display:flex;gap:8px;line-height:1.55}
.reg .ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#047857;border-radius:11px;padding:10px 13px;
  font-size:13px;margin-bottom:14px;display:flex;gap:8px;line-height:1.55}
.reg .ft{margin-top:18px;text-align:center;font-size:12.5px;color:var(--tx2)}
.reg .ft a{color:var(--c1);font-weight:600}
.reg .tips{background:#f8f9ff;border:1px dashed #d9dcf0;border-radius:12px;padding:12px 14px;margin-top:16px}
.reg .tips div{font-size:12px;color:#64748b;line-height:1.9}
@keyframes in{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}
</style></head><body>
<div class="reg">
  <form class="card" id="rf" onsubmit="return doReg(event)">
    <div class="brand">
      <div class="mark"><?= $isSetup ? '🛠' : '🏪' ?></div>
      <h1><?= $isSetup ? '首次初始化：创建平台管理员' : '免费开通你的发卡店铺' ?></h1>
      <div class="sub"><?= $isSetup ? '当前还没有管理员，第一个创建的账号将成为平台管理员' : '邮箱验证后立即开通 · 商品/分类/卡密完全独立' ?></div>
    </div>
    <div id="msg"></div>

    <?php if (!$mailOk): ?>
    <div class="err"><span>⚠</span><span>站点尚未配置发信服务，暂时无法发送邮箱验证码。请管理员先配置 SMTP 后再注册。</span></div>
    <?php endif; ?>

    <div class="fld"><label>登录账号 <span style="color:var(--err)">*</span></label>
      <input name="username" id="username" placeholder="3-20 位字母、数字或下划线" required autocomplete="username"></div>

    <div class="fld"><label>店铺名称</label>
      <input name="shop_name" id="shop_name" placeholder="留空自动生成，如「小明的小店」" maxlength="30"></div>

    <div class="fld"><label>邮箱 <span style="color:var(--err)">*</span></label>
      <div class="row2">
        <input type="email" name="email" id="email" placeholder="用于接收验证码与订单通知" required autocomplete="email">
        <?php if (!$isSetup): ?><button type="button" class="btn ghost code" id="codebtn" onclick="sendCode(this)">获取验证码</button><?php endif; ?>
      </div></div>

    <?php if (!$isSetup): ?>
    <div class="fld"><label>邮箱验证码 <span style="color:var(--err)">*</span></label>
      <input name="code" id="code" placeholder="6 位数字" maxlength="6" inputmode="numeric" required></div>
    <?php endif; ?>

    <div class="fld"><label>设置密码 <span style="color:var(--err)">*</span></label>
      <input type="password" name="password" id="password" placeholder="<?= $isSetup ? '至少 8 位' : '至少 6 位' ?>" required minlength="<?= $isSetup ? 8 : 6 ?>" autocomplete="new-password"></div>

    <button class="btn main" id="subbtn"><?= $isSetup ? '创建管理员并进入后台' : '立即开通店铺' ?></button>

    <div class="tips">
      <?php if ($isSetup): ?>
      <div>🛠 仅全新安装（还没有任何账号）时显示此页面；创建完成后入口自动关闭</div>
      <div>✅ 无需邮箱验证码即可进入后台，随后可配置 SMTP、收款通道和站点信息</div>
      <div>🔒 请务必使用强密码；部署完成后请尽快检查是否有人抢先初始化</div>
      <?php else: ?>
      <div>✅ 注册后自动获得你的专属店铺地址 <b><?= e(base_url()) ?>/s/你的账号/</b></div>
      <div>✅ 可自行上架商品、导入卡密、配置收款通道</div>
      <div>💳 收款走<b>你自己的</b>易支付/虎皮椒账号，货款直接进你的账户</div>
      <div>💰 提现请自行登录对应支付平台后台操作，本站仅提供发卡服务</div>
      <?php endif; ?>
    </div>

    <div class="ft">已有账号？<a href="/admin/login">直接登录</a> · <a href="<?= e(function_exists('shop_url') && (shop_ctx()['id'] ?? 0) ? shop_url() : '/shop/') ?>">返回店铺</a></div>
  </form>
</div>
<script>
window.CSRF='<?= csrf_token() ?>';
var IS_SETUP = <?= $isSetup ? 'true' : 'false' ?>;
function fdOf(o){var f=new FormData();Object.keys(o||{}).forEach(function(k){f.append(k,o[k]==null?'':o[k])});return f}
function tip(msg, ok){
  var m=document.getElementById('msg');
  m.innerHTML='<div class="'+(ok?'ok':'err')+'"><span>'+(ok?'✓':'⚠')+'</span><span></span></div>';
  m.querySelector('div span:last-child').textContent=msg;
  setTimeout(function(){ if(!ok) m.innerHTML=''; }, 6000);
}
var CD=0, T=null;
async function sendCode(b){
  var email=document.getElementById('email').value.trim();
  if(!email){ tip('请先填写邮箱'); return; }
  if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)){ tip('邮箱格式不正确'); return; }
  b.disabled=true; var old=b.textContent;
  try{
    var r=await fetch('/register/code',{method:'POST',body:fdOf({email:email,_csrf:window.CSRF}),headers:{'X-CSRF':window.CSRF}}).then(function(x){return x.json()});
    if(r.ok){
      tip(r.msg, true); CD=60;
      T=setInterval(function(){
        CD--; b.textContent=CD+' 秒后重发';
        if(CD<=0){ clearInterval(T); b.disabled=false; b.textContent='重新获取'; }
      },1000);
    } else { b.disabled=false; b.textContent=old; tip(r.msg||'发送失败'); }
  }catch(e){ b.disabled=false; b.textContent=old; tip('网络异常，请重试'); }
}
async function doReg(e){
  e.preventDefault();
  var b=document.getElementById('subbtn');
  b.disabled=true; var old=b.textContent; b.textContent=IS_SETUP?'初始化中…':'开通中…';
  try{
    var d={};
    ['username','shop_name','email','code','password'].forEach(function(k){
      var el=document.getElementById(k); if(el) d[k]=el.value.trim();
    });
    var r=await fetch(IS_SETUP?'/register/setup':'/register/do',{method:'POST',body:fdOf(d),headers:{'X-CSRF':window.CSRF}}).then(function(x){return x.json()});
    if(r.ok){ tip(r.msg, true); setTimeout(function(){ location=r.redirect||'/admin/'; }, 700); }
    else { b.disabled=false; b.textContent=old; tip(r.msg||'注册失败'); }
  }catch(err){ b.disabled=false; b.textContent=old; tip('网络异常，请重试'); }
  return false;
}
</script>
</body></html>
