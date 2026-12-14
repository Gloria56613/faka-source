<?php require __DIR__ . '/_admin.php'; admin_header('IP 拉黑管理', 'ipblock'); ?>

<div class="panel" style="margin-bottom:16px">
  <h2>🛡 IP 拉黑管理</h2>
  <div class="hint" style="line-height:1.9">
    后台登录连续失败 <b>2 次</b>，系统会自动拉黑该 IP（默认 30 分钟）。<br>
    被拉黑的 IP 打开后台会看到红色感叹号拦截页，页面会引导他用绑定邮箱发邮件申请解封。
  </div>
</div>

<div class="panel" style="margin-bottom:16px;background:#f0fdf4;border-color:#bbf7d0">
  <h2>✅ 你的当前 IP：<?= e($myIp ?? '未知') ?></h2>
  <div class="hint" style="line-height:1.9;margin-bottom:11px">
    把自己常用 IP 加进白名单，<b>永远不会被自动拉黑</b>，避免自己锁自己门外。
  </div>
  <?php if (!in_array($myIp ?? '', $whitelist ?? [], true)): ?>
  <form method="post" action="/admin/ipblock?act=whitelist" class="ifm" data-confirm="把当前 IP 加入白名单？" style="display:inline">
    <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="_form" value="1">
    <input type="hidden" name="ip" value="<?= e($myIp ?? '') ?>">
    <button class="btn sm ok">+ 把当前 IP 加入白名单</button>
  </form>
  <?php else: ?>
  <span class="st s1">✅ 当前 IP 已在白名单中</span>
  <?php endif; ?>
</div>

<?php if (!empty($whitelist)): ?>
<div class="panel" style="margin-bottom:16px">
  <h2>⚪ 白名单（永不拉黑）</h2>
  <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
    <?php foreach ($whitelist as $w): ?>
    <span style="display:inline-flex;align-items:center;gap:7px;background:#f0fdf4;border:1px solid #bbf7d0;
      border-radius:9px;padding:7px 11px;font-size:12.5px;font-family:ui-monospace,monospace">
      <?= e($w) ?>
      <form method="post" action="/admin/ipblock?act=unwhitelist" class="ifm" data-confirm="把 <?= e($w) ?> 移出白名单？" style="display:inline;margin:0">
        <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="_form" value="1">
        <input type="hidden" name="ip" value="<?= e($w) ?>">
        <button style="border:0;background:none;color:#dc2626;cursor:pointer;font-size:14px;padding:0" title="移出白名单">✕</button>
      </form>
    </span>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="panel" style="margin-bottom:16px">
  <h2>➕ 手动拉黑</h2>
  <form method="post" action="/admin/ipblock?act=add" class="ifm" data-confirm="确定按所选时长拉黑该 IP？" style="display:flex;gap:9px;flex-wrap:wrap;align-items:flex-end">
    <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="_form" value="1">
    <div class="fld" style="margin:0;flex:1;min-width:200px">
      <label>IP 地址</label>
      <input name="ip" placeholder="如 1.2.3.4" required>
    </div>
    <div class="fld" style="margin:0;width:150px">
      <label>时长（分钟，0=永久）</label>
      <input name="minutes" type="number" min="0" value="0">
    </div>
    <button class="btn">🚫 拉黑</button>
  </form>
</div>

<div class="panel" style="margin-bottom:16px">
  <h2>🔴 当前生效的黑名单（<?= count($active) ?>）</h2>
  <?php if (!$active): ?>
    <div class="empty"><div class="ic">✅</div>当前没有被拉黑的 IP</div>
  <?php else: ?>
  <div style="overflow:auto">
  <table>
    <tr><th>IP</th><th>档位</th><th>原因</th><th>失败次数</th><th>拉黑时间</th><th>解除时间</th><th>操作</th></tr>
    <?php foreach ($active as $b):
      $perm = empty($b['expires_at']); ?>
    <tr>
      <td style="font-family:ui-monospace,monospace;font-size:12.5px"><?= e($b['ip']) ?></td>
      <td style="font-size:12px;color:var(--tx2);max-width:220px;word-break:break-all"><?= e($b['reason']) ?></td>
      <td style="text-align:center"><?php $__lv=(int)($b['level']??0);
        $__names = function_exists('ip_level_name') ? [1=>ip_level_name(1),2=>ip_level_name(2),3=>ip_level_name(3),4=>ip_level_name(4),5=>ip_level_name(5),6=>ip_level_name(6)]
          : [1=>'30分钟',2=>'1小时',3=>'5小时',4=>'24小时',5=>'冻结7天',6=>'永久'];
        echo $__lv>0 ? '<b style="color:#dc2626">第'.$__lv.'次<br><span style="font-size:11px;font-weight:400">'.$__names[$__lv].'</span></b>' : '<span style="color:#9ca3af">手动</span>'; ?></td>
      <td style="text-align:center"><?= (int)$b['hits'] ?></td>
      <td style="font-size:12px"><?= e((string)$b['created_at']) ?></td>
      <td style="font-size:12px"><?= $perm ? '<span class="st s4">永久</span>' : e((string)$b['expires_at'])
        . '<br><span style="color:#9ca3af">剩 ' . (function_exists('ip_left_text') ? ip_left_text((string)$b['expires_at']) : '') . '</span>' ?></td>
      <td>
        <form method="post" action="/admin/ipblock?act=unblock" class="ifm" data-confirm="确定解除 <?= e($b['ip']) ?> 的拉黑？" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="_form" value="1">
          <input type="hidden" name="ip" value="<?= e($b['ip']) ?>">
          <button class="btn sm ok">✅ 解除</button>
        </form>
        <form method="post" action="/admin/ipblock?act=whitelist" class="ifm" data-confirm="将 <?= e($b['ip']) ?> 加入白名单并解封？" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="_form" value="1">
          <input type="hidden" name="ip" value="<?= e($b['ip']) ?>">
          <button class="btn sm ghost" title="永久放行">⚪ 白名单</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php endif; ?>
</div>

<div class="panel" style="margin-bottom:16px">
  <h2>⚠️ 疑似爆破的 IP（近 7 天失败≥2 次）</h2>
  <?php if (!$suspects): ?>
    <div class="empty"><div class="ic">🛡</div>没有可疑 IP，一切正常</div>
  <?php else: ?>
  <div class="hint" style="margin-bottom:10px">这些 IP 有过多次登录失败，可一键拉黑</div>
  <div style="overflow:auto">
  <table>
    <tr><th>IP</th><th>归属地</th><th>失败次数</th><th>最后尝试</th><th>操作</th></tr>
    <?php foreach ($suspects as $s):
      $isBlocked = false;
      foreach ($active as $b) if ($b['ip'] === $s['ip']) { $isBlocked = true; break; } ?>
    <tr>
      <td style="font-family:ui-monospace,monospace;font-size:12.5px"><?= e($s['ip']) ?></td>
      <td style="font-size:12px;color:var(--tx2)"><?= e((string)($s['reg'] ?: '—')) ?></td>
      <td style="text-align:center"><b style="color:#dc2626"><?= (int)$s['c'] ?></b></td>
      <td style="font-size:12px"><?= e((string)$s['last_t']) ?></td>
      <td>
        <?php if ($isBlocked): ?>
          <span class="st s4">已拉黑</span>
        <?php else: ?>
        <form method="post" action="/admin/ipblock?act=add" class="ifm" data-confirm="确定永久拉黑 <?= e($s['ip']) ?>？" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="_form" value="1">
          <input type="hidden" name="ip" value="<?= e($s['ip']) ?>">
          <input type="hidden" name="minutes" value="0">
          <button class="btn sm err">🚫 拉黑</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php endif; ?>
</div>

<?php if (!empty($offenders)): ?>
<div class="panel" style="margin-bottom:16px">
  <h2>🚨 惯犯榜（永久计数，不受清理影响）</h2>
  <div class="hint" style="margin-bottom:10px">
    失败次数 <b>≥20 次</b> 的 IP 视为明确攻击者，<b>清理时永不删除</b>。
  </div>
  <div style="overflow:auto">
  <table>
    <tr><th>IP</th><th>累计失败</th><th>被拉黑次数</th><th>最后尝试</th><th>操作</th></tr>
    <?php foreach ($offenders as $o): ?>
    <tr>
      <td style="font-family:ui-monospace,monospace;font-size:12.5px"><?= e($o['ip']) ?></td>
      <td style="text-align:center"><b style="color:<?= (int)$o['fails'] >= 20 ? '#dc2626' : '#b45309' ?>"><?= (int)$o['fails'] ?></b></td>
      <td style="text-align:center"><?= (int)$o['blocks'] ?></td>
      <td style="font-size:12px"><?= e((string)$o['last_at']) ?></td>
      <td>
        <?php
          $__ob = null;
          foreach ($active as $__a) { if ($__a['ip'] === $o['ip']) { $__ob = $__a; break; } }
          $__frozen = $__ob && (int)$__ob['level'] === 5;
          $__ip = (string)$o['ip'];
        ?>
        <?php if ($__frozen): ?>
          <form method="post" action="/admin/ipblock?act=promote" class="ifm" data-confirm="把 <?= e($__ip) ?> 升级为永久拉黑？" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="_form" value="1">
            <input type="hidden" name="ip" value="<?= e($__ip) ?>">
            <button class="btn sm err">🚫 升级永久</button>
          </form>
        <?php elseif ($__ob): ?>
          <span class="st s4">已拉黑 lv<?= (int)$__ob['level'] ?></span>
        <?php else: ?>
          <form method="post" action="/admin/ipblock?act=freeze" class="ifm" data-confirm="冻结 <?= e($__ip) ?> 7 天？（到期自动解冻，再犯才永久）" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="_form" value="1">
            <input type="hidden" name="ip" value="<?= e($__ip) ?>">
            <input type="hidden" name="days" value="7">
            <button class="btn sm" style="background:#0ea5e9;border-color:#0ea5e9">❄️ 冻结7天</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
</div>
<?php endif; ?>

<div class="panel" style="margin-bottom:16px">
  <h2>🧹 安全清理</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:11px">
    清理「已解封/已过期」的拉黑记录和低风险计数。<br>
    <b style="color:#b42318">失败次数 ≥20 次的惯犯会被自动跳过，永不清理。</b>
  </div>
  <form method="post" action="/admin/ipblock?act=cleanup" class="ifm" data-confirm="确定清理低风险记录？（≥20 次的惯犯会保留）">
    <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
    <input type="hidden" name="_form" value="1">
    <button class="btn sm">🧹 执行清理</button>
  </form>
</div>

<div class="panel">
  <h2>📜 历史记录</h2>
  <?php if (!$history): ?>
    <div class="empty"><div class="ic">📭</div>暂无历史记录</div>
  <?php else: ?>
  <div style="overflow:auto">
  <table>
    <tr><th>IP</th><th>原因</th><th>拉黑时间</th><th>解除时间</th><th>操作</th></tr>
    <?php foreach ($history as $b): ?>
    <tr>
      <td style="font-family:ui-monospace,monospace;font-size:12.5px"><?= e($b['ip']) ?></td>
      <td style="font-size:12px;color:var(--tx2);max-width:240px;word-break:break-all"><?= e($b['reason']) ?></td>
      <td style="font-size:12px"><?= e((string)$b['created_at']) ?></td>
      <td style="font-size:12px"><?= e((string)($b['unblocked_at'] ?: $b['expires_at'] ?: '—')) ?></td>
      <td>
        <form method="post" action="/admin/ipblock?act=del" class="ifm" data-confirm="删除 <?= e($b['ip']) ?> 的这条历史记录？" style="display:inline">
          <input type="hidden" name="_csrf" value="<?= csrf_token() ?>">
          <input type="hidden" name="_form" value="1">
          <input type="hidden" name="ip" value="<?= e($b['ip']) ?>">
          <button class="btn sm ghost">删除</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php endif; ?>
</div>

<?php admin_footer(); ?>
