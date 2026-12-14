<?php require __DIR__ . '/_admin.php'; admin_header('平台公告', 'announce'); ?>
<div class="panel">
  <h2>📢 平台公告（只读）</h2>
  <div class="hint" style="line-height:1.9;margin-bottom:14px">
    这里显示<b>平台方</b>发布的公告，所有商户都能看到。<br>
    想发布<b>你自己店铺</b>的公告给买家看，请到 <a href="/admin/settings" style="color:var(--c1);font-weight:600">⚙️ 支付与店铺 → 📢 我的店铺公告</a>。
  </div>
  <?php if (!$list): ?>
    <div class="empty"><div class="ic">📭</div>暂无平台公告</div>
  <?php else: ?>
  <div style="display:grid;gap:12px">
    <?php foreach ($list as $a):
      $m = ann_meta($a['level']); ?>
    <div style="border:1px solid var(--line);border-radius:12px;overflow:hidden;background:#fff">
      <div style="padding:12px 15px;background:<?= $m['bg'] ?>;border-bottom:1px solid <?= $m['border'] ?>;display:flex;gap:9px;align-items:center">
        <span style="font-size:18px"><?= $m['icon'] ?></span>
        <div style="flex:1">
          <div style="font-size:11.5px;font-weight:700;color:<?= $m['color'] ?>"><?= $m['label'] ?></div>
          <div style="font-size:14.5px;font-weight:800;color:#111827;margin-top:2px"><?= e($a['title']) ?></div>
        </div>
        <span class="st" style="font-size:11px"><?= substr((string)$a['created_at'], 0, 10) ?></span>
      </div>
      <div style="padding:14px 16px;font-size:13.5px;line-height:2;color:#374151;white-space:pre-wrap;max-height:340px;overflow:auto"><?= e($a['body']) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php admin_footer(); ?>
