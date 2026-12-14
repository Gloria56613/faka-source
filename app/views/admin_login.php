<?php ?>
<!doctype html><html lang="zh-CN"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>商家登录 · <?= e(setting('shop_name','梦璃发卡网')) ?></title>
<link rel="stylesheet" href="/shop/assets/shop.css?v=20">
<style>
body{background:#f5f6fb}
.lgn{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px 16px;
  background:radial-gradient(1200px 600px at 20% -10%,#e9e6ff 0%,transparent 55%),
             radial-gradient(900px 500px at 110% 110%,#f3e8ff 0%,transparent 50%),#f5f6fb}
.lgn .card{width:100%;max-width:400px;background:#fff;border-radius:20px;padding:34px 30px 28px;
  box-shadow:0 2px 4px rgba(16,24,40,.03),0 18px 50px rgba(76,86,180,.13);border:1px solid rgba(233,236,244,.9)}
.lgn .brand{display:flex;flex-direction:column;align-items:center;margin-bottom:26px}
.lgn .mark{width:56px;height:56px;border-radius:17px;background:linear-gradient(135deg,#6d5efc,#9b6dff);
  display:flex;align-items:center;justify-content:center;font-size:27px;box-shadow:0 8px 24px rgba(109,94,252,.34);margin-bottom:14px}
.lgn h1{font-size:19px;font-weight:800;letter-spacing:-.02em;margin:0}
.lgn .sub{font-size:12.5px;color:var(--tx2);margin-top:5px}
.lgn .fld{margin-bottom:15px}
.lgn .fld label{font-size:12.5px;color:#5b6479;font-weight:600;margin-bottom:7px;display:block}
.lgn input{height:46px;font-size:15px}
.lgn .err{background:#fef3f2;border:1px solid #fecdc9;color:#b42318;border-radius:11px;
  padding:11px 14px;font-size:13px;margin-bottom:16px;display:flex;gap:8px;align-items:flex-start;line-height:1.55}
.lgn .btn{width:100%;height:47px;font-size:15px;font-weight:700;border-radius:12px;letter-spacing:.03em}
.lgn .ft{margin-top:22px;text-align:center;font-size:12px;color:var(--tx2)}
.lgn .ft a{color:var(--c1);font-weight:600}
@keyframes in{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:none}}
.lgn .card{animation:in .42s cubic-bezier(.22,.61,.36,1) both}
</style></head><body>
<div class="lgn">
  <form class="card" method="post" autocomplete="on">
    <div class="brand">
      <div class="mark">🛍</div>
      <h1><?= e(setting('shop_name','梦璃发卡网')) ?></h1>
      <div class="sub">商家中心 · 请登录后管理你的店铺</div>
    </div>
    <?php if (!empty($err)): ?>
    <div class="err"><span>⚠</span><span><?= e($err) ?></span></div>
    <?php endif; ?>
    <?php if (function_exists('has_super_admin') && !has_super_admin()): ?>
    <div class="err" style="display:block;background:#f8f9ff;border-color:#d9dcf0;color:#3f3a63">
      <?php if (function_exists('first_admin_setup_available') && first_admin_setup_available()): ?>
      首次安装：还没有管理员，<a href="/register" style="color:var(--c1);font-weight:700">点此创建第一位平台管理员</a>（无需邮箱验证码）。
      <?php else: ?>
      站点已有账号但缺少平台管理员，请运行 <code>php bin/admin.php promote &lt;账号&gt;</code> 或 <code>create-admin</code> 修复。
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="fld">
      <label>商家账号</label>
      <input type="text" name="username" autocomplete="username" required autofocus placeholder="请输入账号">
    </div>
    <div class="fld">
      <label>密码</label>
      <input type="password" name="password" autocomplete="current-password" required placeholder="请输入密码">
    </div>
    <button class="btn">登 录</button>
    <?php
    // 已登录商户 → 直接用自己的 slug 拼地址，不依赖 shop_ctx（后台 URI 里没有 /s/ 前缀）
    $__lgShop = '/shop/';
    if (function_exists('merchant') && ($__lm = merchant()) && !empty($__lm['slug'])) {
      $__lgShop = base_url() . '/s/' . rawurlencode((string)$__lm['slug']);
    }
    ?>
    <div class="ft"><a href="/register">🆓 免费开通店铺</a>　·　<a href="<?= e($__lgShop) ?>">返回前台</a></div>
  </form>
</div>
</body></html>
