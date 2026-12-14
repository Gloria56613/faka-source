<?php
/* 公告系统 + 买家免责确认 */

/* 买家免责声明的版本号：改文案就改这里，会强制所有人重新确认 */
function disclaimer_ver(): string { return 'v1'; }

/* 买家是否已确认过免责声明 */
function disclaimer_ok(): bool {
  fk_session();
  if (!empty($_SESSION['disc_ok_' . disclaimer_ver()])) return true;
  // cookie 兜底（换 session 后仍在有效期内）
  $ck = $_COOKIE['fk_disc'] ?? '';
  if ($ck === disclaimer_ver()) { $_SESSION['disc_ok_' . disclaimer_ver()] = 1; return true; }
  return false;
}
function disclaimer_accept(): void {
  fk_session();
  $_SESSION['disc_ok_' . disclaimer_ver()] = 1;
  $days = 7;
  setcookie('fk_disc', disclaimer_ver(), [
    'expires' => time() + 86400 * $days, 'path' => '/',
    'secure' => str_starts_with(base_url(), 'https'), 'httponly' => true, 'samesite' => 'Lax',
  ]);
  try {
    db()->prepare('INSERT INTO disclaimer_ok(sid,ip,ua) VALUES(?,?,?)')->execute([
      session_id(), (string)($_SERVER['REMOTE_ADDR'] ?? ''), mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
    ]);
  } catch (Throwable $e) { error_log('[disc] ' . $e->getMessage()); }
}

/* 该商户需要阅读的未读公告
   两种来源：
     ① 平台公告（merchant_id=0）→ 所有商户都必须看
     ② 商户自己发的公告（merchant_id=自己）→ 只有自己看
   并按「平台优先」排序 */
function anns_pending(): array {
  $m = function_exists('merchant') ? merchant() : null;
  if (!$m) return [];
  $mid = (int)$m['id'];
  $aud = (int)$m['is_admin'] === 1 ? ['all','super'] : ['all','merchants'];
  $in = implode(',', array_map(fn($x) => "'" . $x . "'", $aud));
  $st = db()->prepare("SELECT a.* FROM announcements a
    WHERE a.enabled=1
      AND a.audience IN ($in)
      AND (a.merchant_id=0 OR a.merchant_id=?)
      AND NOT EXISTS (SELECT 1 FROM ann_reads r WHERE r.ann_id=a.id AND r.merchant_id=?)
    ORDER BY (a.merchant_id=0) DESC, a.id ASC");
  $st->execute([$mid, $mid]);
  return $st->fetchAll();
}

/* 取全部生效公告（含已读），用于上下滑动切换展示 */
function anns_visible(): array {
  $m = function_exists('merchant') ? merchant() : null;
  if (!$m) return [];
  $mid = (int)$m['id'];
  $aud = (int)$m['is_admin'] === 1 ? ['all','super'] : ['all','merchants'];
  $in = implode(',', array_map(fn($x) => "'" . $x . "'", $aud));
  $st = db()->prepare("SELECT a.*,
      (SELECT COUNT(*) FROM ann_reads r WHERE r.ann_id=a.id AND r.merchant_id=?) AS is_read
    FROM announcements a
    WHERE a.enabled=1 AND a.audience IN ($in)
      AND (a.merchant_id=0 OR a.merchant_id=?)
    ORDER BY (a.merchant_id=0) DESC, a.id ASC");
  $st->execute([$mid, $mid]);
  return $st->fetchAll();
}

function ann_mark_read(int $annId): void {
  $m = function_exists('merchant') ? merchant() : null;
  if (!$m) return;
  try {
    db()->prepare('INSERT IGNORE INTO ann_reads(ann_id,merchant_id) VALUES(?,?)')
      ->execute([$annId, (int)$m['id']]);
  } catch (Throwable $e) { error_log('[ann] ' . $e->getMessage()); }
}

/* 公告等级样式 */
function ann_meta(string $level): array {
  return match ($level) {
    'danger' => ['color' => '#b42318', 'bg' => '#fef3f2', 'border' => '#fecdc9', 'icon' => '⛔', 'label' => '红线禁令'],
    'warn'   => ['color' => '#b54708', 'bg' => '#fffaeb', 'border' => '#fedf89', 'icon' => '⚠️', 'label' => '重要提醒'],
    default  => ['color' => '#175cd3', 'bg' => '#eff8ff', 'border' => '#b2ddff', 'icon' => '📢', 'label' => '平台公告'],
  };
}


/* ===== 买家购买说明：强制阅读 5 秒后才可进入店铺 ===== */
function notice_read(): bool {
  fk_session();
  return !empty($_SESSION['notice_ok']);
}
function notice_accept(): void {
  fk_session();
  $_SESSION['notice_ok'] = 1;
}
