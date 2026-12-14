<?php require __DIR__.'/_admin.php'; admin_header('登录记录','logs'); ?>
<div class="stat">
  <div class="b hl">
    <div class="t">累计登录</div>
    <div class="v"><?= (int)$stat['total'] ?></div>
    <div style="font-size:12px;margin-top:6px;color:rgba(255,255,255,.85)">成功 <?= (int)$stat['okc'] ?> · 失败 <?= (int)$stat['failc'] ?></div>
  </div>
  <div class="b"><div class="t">独立 IP</div><div class="v"><?= (int)$stat['ips'] ?></div></div>
  <div class="b"><div class="t">失败次数</div>
    <div class="v" style="color:<?= (int)$stat['failc'] > 0 ? 'var(--warn)' : 'var(--tx)' ?>"><?= (int)$stat['failc'] ?></div>
    <div style="font-size:12px;margin-top:6px;color:var(--tx2)"><?= (int)$stat['failc'] > 5 ? '⚠ 失败偏多，留意异常' : '正常' ?></div>
  </div>
</div>

<?php if ($topIP): ?>
<div class="panel" style="margin-bottom:16px">
  <h2>常用登录地点</h2>
  <div style="display:grid;gap:10px">
    <?php foreach ($topIP as $t): ?>
    <div style="display:flex;gap:10px;align-items:center;font-size:13px;padding:8px 0;border-bottom:1px dashed var(--line)">
      <code style="font-size:12px;background:#f1f3f9;padding:2px 8px;border-radius:6px;flex:none"><?= e($t['ip']) ?></code>
      <span style="color:var(--tx2);flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e($t['ip_region'] ?: '未知') ?></span>
      <b style="color:var(--c1)"><?= (int)$t['c'] ?> 次</b>
      <span style="font-size:11.5px;color:var(--tx2);white-space:nowrap"><?= e(substr($t['last'], 5, 11)) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="panel">
  <h2>登录明细（共 <?= (int)$total ?> 条）</h2>
  <form class="toolbar" onsubmit="return goLogs(event)">
    <input name="kw" placeholder="搜索 IP / 账号 / 地区" value="<?= e(get('kw')) ?>">
    <select name="only_fail">
      <option value="">全部记录</option>
      <option value="1" <?= get('only_fail')==='1'?'selected':'' ?>>只看失败</option>
    </select>
    <button class="btn sm">筛选</button>
    <a class="btn sm gray" href="/admin/logs">重置</a>
  </form>

  <div style="overflow-x:auto">
  <table class="tbl" style="min-width:760px">
    <tr>
      <?php if ($super): ?><th>商户</th><?php endif; ?>
      <th>时间</th><th>IP</th><th>归属地</th><th>设备</th><th>结果</th>
    </tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <?php if ($super): ?><td style="font-size:12.5px"><?= e($r['username']) ?></td><?php endif; ?>
      <td style="font-size:12px;white-space:nowrap;color:var(--tx2)"><?= e(substr($r['created_at'], 0, 16)) ?></td>
      <td><code style="font-size:11.5px;user-select:all"><?= e($r['ip']) ?></code></td>
      <td style="font-size:12.5px"><?= e($r['ip_region'] ?: '—') ?></td>
      <td style="font-size:12px;color:var(--tx2)"><?= e($r['device']) ?></td>
      <td>
        <?php if ((int)$r['ok'] === 1): ?>
          <span class="st s2">成功</span>
        <?php else: ?>
          <span class="st s3" style="background:#fef3f2;color:#b42318">失败</span>
          <span style="font-size:11.5px;color:var(--tx2)"><?= e($r['reason']) ?></span>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; if (!$rows): ?>
    <tr><td colspan="<?= $super ? 6 : 5 ?>"><div class="empty"><div class="ic">🔐</div>暂无登录记录</div></td></tr>
    <?php endif; ?>
  </table></div>

  <?php $tp = max(1, (int)ceil($total / $size)); if ($tp > 1): ?>
  <div class="pager">
    <?php for ($i = 1; $i <= $tp; $i++): if ($i == 1 || $i == $tp || abs($i - $page) <= 2): ?>
      <a class="<?= $i === $page ? 'cur' : '' ?>" href="?page=<?= $i ?>&kw=<?= e(get('kw')) ?>&only_fail=<?= e(get('only_fail')) ?>"><?= $i ?></a>
    <?php elseif (abs($i - $page) === 3): ?><span>…</span><?php endif; endfor; ?>
  </div>
  <?php endif; ?>
</div>

<script>
function goLogs(e){
  e.preventDefault();
  var f = e.target;
  location = '?kw=' + encodeURIComponent(f.elements['kw'].value) + '&only_fail=' + f.elements['only_fail'].value;
  return false;
}
</script>
<?php admin_footer(); ?>
