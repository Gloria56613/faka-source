<?php
/* 后台登录：IP 已被拉黑 */
$until = $b['expires_at'] ?? '';
$isPerm = ($until === null || $until === '' || $until === '0000-00-00 00:00:00');
/* 管理员邮箱：优先取平台超管的注册邮箱，其次取发信配置 */
$adminMail = '';
try {
  $__ad = db()->query("SELECT email FROM merchants WHERE is_admin=1 AND email<>'' ORDER BY id ASC LIMIT 1")->fetch();
  if ($__ad && filter_var($__ad['email'], FILTER_VALIDATE_EMAIL)) $adminMail = (string)$__ad['email'];
} catch (Throwable $e) {}
if ($adminMail === '') {
  $__mc = function_exists('mail_cfg') ? mail_cfg() : [];
  foreach ([$__mc['owner_mail'] ?? '', $__mc['from'] ?? '', $__mc['user'] ?? ''] as $__c) {
    if ($__c !== '' && filter_var($__c, FILTER_VALIDATE_EMAIL)) { $adminMail = (string)$__c; break; }
  }
}
?>
<!doctype html><html lang="zh-CN"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>IP 已被拦截 · <?= e(setting('shop_name','梦璃发卡网')) ?></title>
<link rel="stylesheet" href="/shop/assets/shop.css?v=26">
<style>
body{background:#0f1320;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;
  font-family:-apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",sans-serif}
.blk{background:#fff;border-radius:20px;max-width:520px;width:100%;overflow:hidden;
  box-shadow:0 30px 90px rgba(0,0,0,.5)}
.blk-hd{background:linear-gradient(135deg,#dc2626,#ef4444);padding:30px 26px 26px;text-align:center}
.blk-icon{width:74px;height:74px;margin:0 auto 14px;background:rgba(255,255,255,.2);border-radius:50%;
  display:flex;align-items:center;justify-content:center;font-size:42px;line-height:1;
  animation:blkPulse 1.8s ease-in-out infinite}
@keyframes blkPulse{0%,100%{transform:scale(1);opacity:1}50%{transform:scale(1.06);opacity:.85}}
.blk-title{color:#fff;font-size:21px;font-weight:800;letter-spacing:.02em}
.blk-sub{color:rgba(255,255,255,.88);font-size:13px;margin-top:7px;line-height:1.7}
.blk-bd{padding:24px 26px 8px}
.blk-meta{background:#fef2f2;border:1px solid #fecaca;border-radius:11px;padding:13px 15px;margin-bottom:18px}
.blk-meta div{display:flex;justify-content:space-between;gap:12px;font-size:13px;padding:5px 0}
.blk-meta .k{color:#991b1b;flex:none}
.blk-meta .v{color:#7f1d1d;font-weight:700;word-break:break-all;text-align:right}
.blk-step{font-size:13.5px;color:#374151;line-height:2;margin-bottom:8px}
.blk-step b{color:#111827}
.blk-box{background:#f8fafc;border:1px solid var(--line);border-radius:11px;padding:14px 16px;margin-bottom:16px}
.blk-box .hd{font-size:13.5px;font-weight:800;color:#1f2937;margin-bottom:8px}
.blk-box .bd{font-size:12.8px;color:#4b5563;line-height:1.95}
.blk-box .bd a{color:#4f46e5;font-weight:600;word-break:break-all}
.blk-ft{padding:0 26px 24px;display:flex;gap:9px;flex-wrap:wrap}
.blk-ft .btn{flex:1;min-width:130px;padding:12px;text-align:center;text-decoration:none;font-size:13.5px;border-radius:10px}
.btn-mail{background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;font-weight:700}
.btn-back{background:#fff;color:#4b5563;border:1.5px solid var(--line);font-weight:600}
@media(max-width:560px){.blk-hd{padding:26px 20px 22px}.blk-bd{padding:20px 20px 6px}.blk-ft{padding:0 20px 20px}}
</style>
</head><body>
<div class="blk">
  <div class="blk-hd">
    <div class="blk-icon">⚠️</div>
    <div class="blk-title">你的 IP 已被拉黑</div>
    <div class="blk-sub">检测到多次登录失败，系统已自动拦截该 IP 访问后台</div>
  </div>

  <div class="blk-bd">
    <div class="blk-meta">
      <div><span class="k">你的 IP</span><span class="v"><?= e($ip) ?></span></div>
      <div><span class="k">拦截原因</span><span class="v"><?= e($b['reason'] ?: '多次登录失败') ?></span></div>
      <div><span class="k">拦截时间</span><span class="v"><?= e((string)$b['created_at']) ?></span></div>
      <?php $__lv = (int)($b['level'] ?? 0); ?>
      <?php if ($__lv > 0): ?>
      <div><span class="k">本次为第</span><span class="v"><?= $__lv ?> 次拉黑（<?= function_exists('ip_level_name') ? ip_level_name($__lv) : '' ?>）</span></div>
      <?php endif; ?>
      <div><span class="k">解除时间</span><span class="v"><?= $isPerm ? '永久封禁，需管理员手动解除' : e((string)$until) . ' 后自动解除' ?></span></div>
    </div>

    <div class="blk-step"><b>为什么会被拦？</b><br>
      系统检测到该 IP 连续登录失败：累计 <b>5 次失败</b>算一次锁定，<b>1 小时内出现 2 次锁定</b>即自动拉黑。<br>
      <span style="color:#b42318">惩罚阶梯：30 分钟 → 1 小时 → 5 小时 → 24 小时 → <b>冻结 7 天</b> → 永久。解封后再次触发即升一级。</span>
    </div>

    <div class="blk-box">
      <div class="hd">🔓 怎么解除？</div>
      <div class="bd">
        <b>如果你是商户</b>：<br>
        用你注册后台时的邮箱，写一封邮件到管理员邮箱申请解封：<br>
        <?php if ($adminMail): ?>
        <a href="mailto:<?= e($adminMail) ?>?subject=<?= rawurlencode('申请解除后台 IP 拉黑') ?>&body=<?= rawurlencode("管理员您好：\n\n我的后台登录 IP 被拉黑了，申请解除。\n\n被封 IP：" . $ip . "\n商户账号：" . (string)post('username') . "\n发生时间：" . date('Y-m-d H:i:s')) ?>"><?= e($adminMail) ?></a>
        <?php else: ?>
        管理员邮箱（请在平台公告中查看联系方式）
        <?php endif; ?>
        <br>邮件里请写明：被封 IP、你的商户账号、大概什么时间登录的。
      </div>
    </div>

    <div class="blk-box">
      <div class="hd">🔑 如果是忘记密码</div>
      <div class="bd">
        本平台不提供自助找回密码（防止邮箱被盗后被改密）。<br>
        请同样发邮件给管理员，说明：<br>
        · 你的商户账号<br>
        · 注册时绑定的邮箱<br>
        · 希望重置密码<br>
        管理员核实身份后会协助你重置，并邮件回复新密码。
      </div>
    </div>

    <div class="blk-box">
      <div class="hd">💡 如果你是正常商户被误拦</div>
      <div class="bd">
        可能是你所在网络出口 IP 与他人共用（如公司、学校、公共 WiFi）。<br>
        换用手机流量通常能换一个 IP；也可以直接联系管理员把你的 IP 加入白名单。
      </div>
    </div>
  </div>

  <div class="blk-ft">
    <?php if ($adminMail): ?>
    <a class="btn btn-mail" href="mailto:<?= e($adminMail) ?>?subject=<?= rawurlencode('申请解除后台 IP 拉黑') ?>">📧 发邮件申请解封</a>
    <?php endif; ?>
    <a class="btn btn-back" href="/">← 返回平台首页</a>
  </div>
</div>
</body></html>
