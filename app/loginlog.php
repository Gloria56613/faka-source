<?php
/* 登录记录 + IP 归属地 */

function login_logs_table(): void {
  static $done = false;
  if ($done) return;
  $done = true;
  try {
    db()->exec("CREATE TABLE IF NOT EXISTS login_logs (
      id INT AUTO_INCREMENT PRIMARY KEY,
      merchant_id INT NOT NULL DEFAULT 0,
      username VARCHAR(64) DEFAULT '',
      ip VARCHAR(64) DEFAULT '',
      ip_region VARCHAR(120) DEFAULT '',
      ua VARCHAR(255) DEFAULT '',
      device VARCHAR(40) DEFAULT '',
      ok TINYINT DEFAULT 1,
      reason VARCHAR(60) DEFAULT '',
      created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
      KEY idx_mid_time (merchant_id, created_at),
      KEY idx_ip (ip)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
  } catch (Throwable $e) { error_log('[loginlog] ' . $e->getMessage()); }
}

/* IP 归属地查询
   数据源优先级（国内 IP 更准）：
     1. 太平洋电脑网 whois.pconline.com.cn  ← 国内库，省市区准确
     2. ip-api.com                          ← 国际库，兜底
     3. ipapi.co                            ← 最后兜底
   结果缓存 7 天，避免频繁请求 */
function ip_region(string $ip): string {
  if ($ip === '' || $ip === 'unknown') return '未知';
  if (str_starts_with($ip, '127.') || $ip === '::1') return '本机';
  if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return '内网';

  $cacheDir = FK_APP . '/data/cache';
  if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
  // 缓存键带版本，换库后可自动失效
  $cacheFile = $cacheDir . '/ip_v2_' . md5($ip) . '.txt';
  if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 86400 * 7) {
    $v = trim((string)@file_get_contents($cacheFile));
    if ($v !== '' && $v !== '未知') return $v;
  }

  $region = '';

  /* ① 太平洋电脑网（国内最准，GBK 编码需转码） */
  $r1 = @http_get('https://whois.pconline.com.cn/ipJson.jsp?ip=' . rawurlencode($ip) . '&json=true', 6);
  if ($r1 !== '') {
    // 接口返回 GBK，转成 UTF-8
    $u = @mb_convert_encoding($r1, 'UTF-8', 'GBK,GB18030,UTF-8');
    if (is_string($u) && $u !== '') $r1 = $u;
    $j = json_decode($r1, true);
    if (is_array($j) && empty($j['err'])) {
      $pro  = trim((string)($j['pro'] ?? ''));
      $city = trim((string)($j['city'] ?? ''));
      $addr = trim((string)($j['addr'] ?? ''));
      if ($pro !== '' || $city !== '') {
        // 省和市相同时只显示一个（如「北京市 北京市」）
        $region = ($pro !== '' && $pro !== $city) ? $pro . ' ' . $city : ($pro ?: $city);
      } elseif ($addr !== '') {
        $region = $addr;
      }
    }
  }

  /* ② ip-api.com 兜底 */
  if ($region === '') {
    $r2 = @http_get('http://ip-api.com/json/' . rawurlencode($ip) . '?lang=zh-CN&fields=status,country,regionName,city', 6);
    $j2 = json_decode((string)$r2, true);
    if (is_array($j2) && ($j2['status'] ?? '') === 'success') {
      $p = array_filter([$j2['country'] ?? '', $j2['regionName'] ?? '', $j2['city'] ?? '']);
      $region = implode(' ', $p);
    }
  }

  /* ③ ipapi.co 最后兜底 */
  if ($region === '') {
    $r3 = @http_get('https://ipapi.co/' . rawurlencode($ip) . '/json/', 6);
    $j3 = json_decode((string)$r3, true);
    if (is_array($j3) && empty($j3['error'])) {
      $p = array_filter([$j3['country_name'] ?? '', $j3['region'] ?? '', $j3['city'] ?? '']);
      $region = implode(' ', $p);
    }
  }

  if ($region === '') $region = '未知';
  if ($region !== '未知') @file_put_contents($cacheFile, $region);
  return $region;
}

/* 从 UA 判断设备 */
function ua_device(string $ua): string {
  $u = strtolower($ua);
  $os = '未知系统';
  if (str_contains($u, 'windows nt')) $os = 'Windows';
  elseif (str_contains($u, 'iphone')) $os = 'iPhone';
  elseif (str_contains($u, 'ipad')) $os = 'iPad';
  elseif (str_contains($u, 'android')) $os = 'Android';
  elseif (str_contains($u, 'mac os x')) $os = 'macOS';
  elseif (str_contains($u, 'linux')) $os = 'Linux';

  $br = '';
  if (str_contains($u, 'edga') || str_contains($u, 'edg/')) $br = 'Edge';
  elseif (str_contains($u, 'micromessenger')) $br = '微信';
  elseif (str_contains($u, 'qqbrowser')) $br = 'QQ浏览器';
  elseif (str_contains($u, 'ucbrowser')) $br = 'UC';
  elseif (str_contains($u, 'chrome')) $br = 'Chrome';
  elseif (str_contains($u, 'safari')) $br = 'Safari';
  elseif (str_contains($u, 'firefox')) $br = 'Firefox';
  return $os . ($br ? ' · ' . $br : '');
}

/* 写一条登录记录 */
function login_log(?array $merchant, string $username, bool $ok, string $reason = ''): void {
  login_logs_table();
  $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
  $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
  try {
    db()->prepare('INSERT INTO login_logs(merchant_id,username,ip,ip_region,ua,device,ok,reason)
      VALUES(?,?,?,?,?,?,?,?)')
      ->execute([
        $merchant ? (int)$merchant['id'] : 0,
        mb_substr($username, 0, 60),
        $ip,
        $ok ? ip_region($ip) : '',
        $ua,
        ua_device($ua),
        $ok ? 1 : 0,
        mb_substr($reason, 0, 60),
      ]);
  } catch (Throwable $e) { error_log('[loginlog] ' . $e->getMessage()); }
}

/* ============ 后台登录防护：IP 黑名单 ============ */

/* 取真实客户端 IP
   安全要点：只有在前置代理可信时才采信 X-Forwarded-For，
   否则攻击者伪造该头就能绕过 IP 拉黑。默认直接用 REMOTE_ADDR。 */
function client_ip(): string {
  $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
  // 只有来自本机/内网反代时才看转发头（本站 nginx 与 php-fpm 同机）
  $trusted = ($remote === '127.0.0.1' || $remote === '::1' || str_starts_with($remote, '10.')
    || str_starts_with($remote, '192.168.') || str_starts_with($remote, '172.'));
  if ($trusted) {
    foreach (['HTTP_CF_CONNECTING_IP','HTTP_X_REAL_IP','HTTP_X_FORWARDED_FOR'] as $k) {
      $v = $_SERVER[$k] ?? '';
      if ($v !== '') {
        $ip = trim(explode(',', $v)[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return $ip;
      }
    }
  }
  return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

/* IP 白名单（超管自己的 IP，永不拉黑）
   存 settings 的 ip_whitelist，逗号分隔 */
function ip_whitelist(): array {
  $raw = function_exists('setting') ? setting('ip_whitelist', '') : '';
  if ($raw === '') return [];
  return array_filter(array_map('trim', explode(',', $raw)), fn($x) => $x !== '');
}
function ip_is_whitelisted(string $ip): bool {
  return in_array($ip, ip_whitelist(), true);
}

/* 该 IP 是否被拉黑；返回 null 表示未拉黑，否则返回记录 */
function ip_block_info(string $ip): ?array {
  if (ip_is_whitelisted($ip)) return null;   // 白名单直接放行
  try {
    $st = db()->prepare('SELECT * FROM ip_blocks WHERE ip=? AND unblocked=0
      AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1');
    $st->execute([$ip]);
    $r = $st->fetch();
    return $r ?: null;
  } catch (Throwable $e) { return null; }
}

/* 拉黑档位：1→30分钟 2→1小时 3→5小时 4→24小时 5→永久 */
function ip_block_levels(): array {
  /* 阶梯：30分钟 → 1小时 → 5小时 → 24小时 → 冻结7天 → 永久
     注意：第 5 档是「冻结」（自动到期），只有第 6 档才是永久 */
  return [1 => 30, 2 => 60, 3 => 300, 4 => 1440, 5 => 10080, 6 => null];
}

/* 档位名称（用于界面展示） */
function ip_level_name(int $lv): string {
  $names = [1 => '30分钟', 2 => '1小时', 3 => '5小时', 4 => '24小时', 5 => '冻结7天', 6 => '永久'];
  return $names[$lv] ?? '手动';
}

/* 拉黑一个 IP（手动，不改等级）
   $minutes = null 表示永久，直到管理员手动解除 */
function ip_block(string $ip, string $reason, ?int $minutes = null, int $hits = 0): void {
  if (ip_is_whitelisted($ip)) { error_log('[ip_block] skip whitelisted ' . $ip); return; }
  try {
    $exp = $minutes === null ? null : date('Y-m-d H:i:s', time() + $minutes * 60);
    db()->prepare('INSERT INTO ip_blocks(ip,reason,hits,created_at,expires_at,unblocked)
      VALUES(?,?,?,NOW(),?,0)
      ON DUPLICATE KEY UPDATE reason=VALUES(reason), hits=hits+VALUES(hits),
        expires_at=VALUES(expires_at), unblocked=0, unblocked_at=NULL, created_at=NOW()')
      ->execute([$ip, mb_substr($reason, 0, 200), $hits, $exp]);
    error_log('[ip_block] ' . $ip . ' reason=' . $reason . ' until=' . ($exp ?: 'forever'));
  } catch (Throwable $e) { error_log('[ip_block] fail ' . $e->getMessage()); }
}

/* 累进拉黑：等级 +1，按时长递增
   1→30分钟  2→1小时  3→5小时  4→24小时  5→永久 */
function ip_block_escalate(string $ip, string $reason, int $hits = 0): array {
  if (ip_is_whitelisted($ip)) { error_log('[ip_block_escalate] skip whitelisted ' . $ip); return ['level'=>0,'minutes'=>0]; }
  try {
    $st = db()->prepare('SELECT level FROM ip_blocks WHERE ip=?');
    $st->execute([$ip]);
    $row = $st->fetch();
    $lv = min(6, (int)($row['level'] ?? 0) + 1);
    $mins = ip_block_levels()[$lv];
    $exp = $mins === null ? null : date('Y-m-d H:i:s', time() + $mins * 60);
    db()->prepare('INSERT INTO ip_blocks(ip,reason,hits,created_at,expires_at,unblocked,level)
      VALUES(?,?,?,NOW(),?,0,?)
      ON DUPLICATE KEY UPDATE reason=VALUES(reason), hits=hits+VALUES(hits),
        expires_at=VALUES(expires_at), unblocked=0, unblocked_at=NULL, created_at=NOW(),
        level=VALUES(level)')
      ->execute([$ip, mb_substr($reason, 0, 200), $hits, $exp, $lv]);
    try { db()->prepare('UPDATE ip_offense SET blocks=blocks+1 WHERE ip=?')->execute([$ip]); } catch (Throwable $e) {}
    error_log('[ip_block_escalate] ' . $ip . ' level=' . $lv . ' minutes=' . ($mins ?? 'forever') . ' reason=' . $reason);
    return ['level'=>$lv,'minutes'=>$mins];
  } catch (Throwable $e) {
    error_log('[ip_block_escalate] fail ' . $e->getMessage());
    return ['level'=>0,'minutes'=>0];
  }
}

/* 解除拉黑 */
function ip_unblock(string $ip): bool {
  try {
    $st = db()->prepare('UPDATE ip_blocks SET unblocked=1, unblocked_at=NOW() WHERE ip=?');
    $st->execute([$ip]);
    return $st->rowCount() > 0;
  } catch (Throwable $e) { return false; }
}

/* 判断该 IP 的失败次数，决定是否拉黑
   规则：3 分钟内失败 >= 2 次 → 临时拉黑 30 分钟（可调） */
/* 登录失败后的防护判定
   规则：
     ① 失败累计满 5 次 = 1 次「锁定事件」（锁定 5 分钟，由 rate_check 执行）
     ② 1 小时窗口内出现 2 次锁定事件 = 拉黑
     ③ 拉黑时长按历史累进：30分钟 → 1小时 → 5小时 → 24小时 → 永久 */
function ip_guard_after_fail(string $ip, string $username): void {
  if (ip_is_whitelisted($ip)) return;

  /* 永久累犯记录：不随日志清理丢失，用于识别「惯犯」
     fails 累计失败次数；>=20 次视为明确攻击者 */
  try {
    db()->prepare('INSERT INTO ip_offense(ip,fails,first_at,last_at) VALUES(?,1,NOW(),NOW())
      ON DUPLICATE KEY UPDATE fails=fails+1, last_at=NOW()')->execute([$ip]);
  } catch (Throwable $e) { /* 表不存在时忽略 */ }

  /* ① 失败计数：1 小时滑动窗口 */
  $fk = 'login_fail:' . $ip;
  db()->prepare('INSERT INTO rate(rk,n,ts) VALUES(?,1,NOW())
    ON DUPLICATE KEY UPDATE n=IF(ts < NOW() - INTERVAL 3600 SECOND, 1, n+1), ts=NOW()')->execute([$fk]);
  $st = db()->prepare('SELECT n FROM rate WHERE rk=?'); $st->execute([$fk]);
  $fails = (int)($st->fetch()['n'] ?? 0);

  if ($fails < 5) return;              // 未满 5 次，继续累计

  /* ② 满 5 次 → 记为一次锁定事件，失败计数清零 */
  db()->prepare('DELETE FROM rate WHERE rk=?')->execute([$fk]);

  $lk = 'login_lock:' . $ip;
  db()->prepare('INSERT INTO rate(rk,n,ts) VALUES(?,1,NOW())
    ON DUPLICATE KEY UPDATE n=IF(ts < NOW() - INTERVAL 3600 SECOND, 1, n+1), ts=NOW()')->execute([$lk]);
  $st->execute([$lk]);
  $locks = (int)($st->fetch()['n'] ?? 0);
  error_log('[guard] ip=' . $ip . ' 第 ' . $locks . ' 次锁定事件（1小时窗口）');

  if ($locks < 2) return;              // 1 小时内第 1 次锁定：只锁 5 分钟，不拉黑

  /* ③ 1 小时内第 2 次锁定 → 累进拉黑 */
  db()->prepare('DELETE FROM rate WHERE rk=?')->execute([$lk]);
  ip_block_escalate($ip, '1小时内连续2次登录锁定（账号：' . mb_substr($username, 0, 30) . '）', $fails);
}


/* 清理拉黑/累犯记录
   规则：失败次数 >= 20 的「惯犯」永不清理（fails 取自永久表 ip_offense）
   $minFails = 20 为保护阈值 */
function ip_cleanup(int $keepFails = 20, bool $includeActive = false): array {
  $removed = ['blocks'=>0, 'offense'=>0, 'skipped'=>0];
  try {
    // 找出受保护的 IP（fails >= 阈值）
    $prot = [];
    foreach (db()->query("SELECT ip FROM ip_offense WHERE fails >= " . (int)$keepFails) as $r) {
      $prot[$r['ip']] = 1;
    }
    $removed['skipped'] = count($prot);

    // 清理 ip_blocks：跳过受保护 IP；未指定 includeActive 时只删已解封/已过期的
    $where = $includeActive ? '1=1' : '(unblocked=1 OR (expires_at IS NOT NULL AND expires_at <= NOW()))';
    $rows = db()->query("SELECT ip FROM ip_blocks WHERE $where")->fetchAll();
    $del = db()->prepare('DELETE FROM ip_blocks WHERE ip=?');
    foreach ($rows as $r) {
      if (isset($prot[$r['ip']])) continue;
      $del->execute([$r['ip']]); $removed['blocks']++;
    }

    // 清理 ip_offense 里的小号记录（< 阈值）
    $n = db()->exec("DELETE FROM ip_offense WHERE fails < " . (int)$keepFails);
    $removed['offense'] = (int)$n;
  } catch (Throwable $e) { error_log('[ip_cleanup] ' . $e->getMessage()); }
  return $removed;
}

/* 剩余时间友好文本 */
function ip_left_text(string $expires): string {
  $left = strtotime($expires) - time();
  if ($left <= 0) return '已到期';
  if ($left >= 86400) return round($left / 86400, 1) . ' 天';
  if ($left >= 3600) return round($left / 3600, 1) . ' 小时';
  return max(1, (int)round($left / 60)) . ' 分钟';
}
