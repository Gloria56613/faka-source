<?php ?>
<!doctype html><html lang="zh-CN"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>暂未开放注册</title>
<link rel="stylesheet" href="/shop/assets/shop.css?v=20"></head><body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;
  background:radial-gradient(1100px 560px at 15% -10%,#e9e6ff,transparent 55%),#f5f6fb">
  <div style="max-width:400px;text-align:center;background:#fff;border-radius:20px;padding:40px 30px;
    box-shadow:0 18px 50px rgba(76,86,180,.13)">
    <div style="font-size:48px;margin-bottom:14px"><?= !empty($noAdmin) ? '🛠' : '🔒' ?></div>
    <?php if (!empty($noAdmin)): ?>
    <h1 style="font-size:19px;font-weight:800;margin-bottom:10px">站点尚未初始化管理员</h1>
    <p style="font-size:13.5px;color:#7b8496;line-height:1.9;margin-bottom:22px">
      数据库里已有账号，但没有平台管理员，为避免他人抢注，前台已暂停自动初始化。<br>
      请在服务器上运行 <code>php bin/admin.php promote &lt;已有账号&gt;</code>，
      或执行 <code>php bin/admin.php create-admin</code> 创建一个管理员。
    </p>
    <?php else: ?>
    <h1 style="font-size:19px;font-weight:800;margin-bottom:10px">暂未开放注册</h1>
    <p style="font-size:13.5px;color:#7b8496;line-height:1.9;margin-bottom:22px">
      平台目前未开放自助开店。<br>如需入驻，请联系平台方开通。
    </p>
    <?php endif; ?>
    <a class="btn" href="/shop/">返回平台首页</a>
  </div>
</div></body></html>
