<?php
/* 多商户：登录态、数据隔离、店铺上下文、注册与邮箱验证 */

/* 当前登录商户 */
function merchant(): ?array {
  fk_session();
  if (empty($_SESSION['mid'])) return null;
  static $m = false;
  if ($m !== false) return $m;
  $st = db()->prepare('SELECT * FROM merchants WHERE id=? AND status=1');
  $st->execute([$_SESSION['mid']]);
  $m = $st->fetch() ?: null;
  return $m;
}

/* 当前是否为平台管理员（可看全部数据） */
function is_super(): bool {
  $m = merchant();
  return $m && (int)$m['is_admin'] === 1;
}

/* 平台是否已经有管理员账号 */
function has_super_admin(): bool {
  $st = db()->query('SELECT 1 FROM merchants WHERE is_admin=1 LIMIT 1');
  return (bool)$st->fetchColumn();
}

/* 全新安装且一个账号都没有时，允许创建第一位平台管理员。
   注意：只有“空库”才开放；已有商户但缺少管理员时必须用 bin/admin.php 修复，
   避免任意新注册用户被自动提升为管理员。 */
function first_admin_setup_available(): bool {
  if (has_super_admin()) return false;
  return ((int)db()->query('SELECT COUNT(*) FROM merchants')->fetchColumn()) === 0;
}

/* ============ 平台统一收款（1.0.3） ============ */

/* 平台收款通道归属：第一个平台管理员账号（通常即主站/平台方） */
function platform_owner_id(): int {
  $st = db()->query('SELECT id FROM merchants WHERE is_admin=1 ORDER BY id ASC LIMIT 1');
  $row = $st->fetch();
  return $row ? (int)$row['id'] : 0;
}

/* 某商户的收款方式：merchant=自行配置，platform=平台统一收款。
   仅平台管理员可切换，商户自身没有修改入口。 */
function merchant_pay_mode(int $mid): string {
  if ($mid <= 0) return 'merchant';
  $st = db()->prepare('SELECT pay_mode FROM merchants WHERE id=? LIMIT 1');
  $st->execute([$mid]);
  $row = $st->fetch();
  return ($row && (string)$row['pay_mode'] === 'platform') ? 'platform' : 'merchant';
}
function merchant_uses_platform_collect(int $mid): bool {
  return merchant_pay_mode($mid) === 'platform';
}

/* 平台手续费配置：按订单商品金额（优惠后）计算。
   side=buyer 时加收到买家支付金额；side=shop 时从商户结算金额扣除。 */
function platform_fee_cfg(): array {
  $pct = (float)setting('platform_fee_pct', '0');
  if (!is_finite($pct)) $pct = 0.0;
  $pct = max(0.0, min(100.0, $pct));
  $side = setting('platform_fee_side', 'buyer') === 'shop' ? 'shop' : 'buyer';
  return ['pct' => $pct, 'side' => $side];
}

/* 当前订单应使用的收款配置归属商户 */
function payment_owner_for_merchant(int $mid): int {
  if ($mid <= 0) return 0;
  if (merchant_uses_platform_collect($mid)) {
    $owner = platform_owner_id();
    return $owner > 0 ? $owner : 0;
  }
  return $mid;
}

/* 历史订单按快照的 pay_owner_id 走；没有快照（旧订单）时回退到订单所属商户 */
function order_pay_owner_id(array $order): int {
  $owner = (int)($order['pay_owner_id'] ?? 0);
  return $owner > 0 ? $owner : (int)($order['merchant_id'] ?? 0);
}

/* 统一算价：商品金额、网关手续费、平台手续费、买家实付、商户应结算金额。
   所有金额以元为单位，保留 2 位；结算金额不会为负。 */
function payment_pricing(float $goods, string $productFeeMode, float $channelFeePct, bool $platformCollect): array {
  $goods = max(0.0, round($goods, 2));
  $channelFeePct = max(0.0, min(100.0, $channelFeePct));
  $gatewayFee = round($goods * $channelFeePct / 100, 2);
  $pf = $platformCollect ? platform_fee_cfg() : ['pct' => 0.0, 'side' => 'buyer'];
  $platformFee = $platformCollect ? round($goods * $pf['pct'] / 100, 2) : 0.0;

  $amount = $goods;
  if ($productFeeMode === 'buyer') $amount += $gatewayFee;
  if ($platformCollect && $pf['side'] === 'buyer') $amount += $platformFee;

  $settle = 0.0;
  if ($platformCollect) {
    $settle = $goods;
    if ($productFeeMode === 'shop') $settle -= $gatewayFee;
    if ($pf['side'] === 'shop') $settle -= $platformFee;
    $settle = max(0.0, round($settle, 2));
  }

  $amount = round($amount, 2);
  if ($amount <= 0) $amount = 0.01;

  return [
    'goods' => $goods,
    'gateway_fee' => $gatewayFee,
    'platform_fee' => $platformFee,
    'platform_fee_pct' => (float)$pf['pct'],
    'platform_fee_side' => $platformCollect ? $pf['side'] : 'buyer',
    'collect_mode' => $platformCollect ? 1 : 0,
    'amount' => $amount,
    'settle_amount' => $settle,
  ];
}

/* 数据隔离条件：普通商户只看自己；管理员看全部 */
/* 数据归属条件
   严格模式（默认）：所有账号都只看自己的数据，平台管理员也不例外。
   平台管理员要看某个商户的数据，必须显式切换上下文（switch_merchant）。
   这样杜绝「管理员登录后看到全站卡密/商品」的串台问题。 */
function mid_where(string $alias = '', bool $allowSuperAll = false): array {
  $p = $alias !== '' ? $alias . '.' : '';
  $m = merchant();
  // 未登录 / 商户已被删除 → 一条数据都不给
  if (!$m || empty($m['id'])) return ['1=0', []];
  // 只有显式要求时才让超管看全部（极少场景，如全站统计）
  if ($allowSuperAll && (int)$m['is_admin'] === 1) return ['1=1', []];
  // 超管切换查看某商户时，用切换后的 ID
  $mid = effective_mid();
  if ($mid <= 0) return ['1=0', []];
  return ["{$p}merchant_id=?", [$mid]];
}

/* 平台管理员切换「当前正在查看哪个商户」
   null = 回到自己的数据；有值 = 查看指定商户 */
function switch_merchant(?int $mid = null): void {
  if ($mid === null) { unset($_SESSION['view_mid']); return; }
  if (!is_super()) return;
  $st = db()->prepare('SELECT id FROM merchants WHERE id=?');
  $st->execute([$mid]);
  if ($st->fetch()) $_SESSION['view_mid'] = $mid;
}

/* 当前生效的商户 ID（考虑超管的切换态） */
function effective_mid(): int {
  $m = merchant();
  if (!$m) return 0;
  if (is_super() && !empty($_SESSION['view_mid'])) return (int)$_SESSION['view_mid'];
  return (int)$m['id'];
}

/* 强制校验某条商品是否属于当前商户；不属于直接 404，杜绝串台 */
function own_product(int $pid): ?array {
  $mid = shop_mid();
  $acct = function_exists('merchant') ? merchant() : null;
  $isSuper = $acct && (int)$acct['is_admin'] === 1;
  $sql = "SELECT p.*, (SELECT COUNT(*) FROM cards c WHERE c.product_id=p.id AND c.status=0) stock
          FROM products p WHERE p.id=?";
  $args = [$pid];
  if (!$isSuper) { $sql .= ' AND p.merchant_id=?'; $args[] = $mid; }
  $st = db()->prepare($sql);
  $st->execute($args);
  return $st->fetch() ?: null;
}

/* 写入时归属的 merchant_id */
function mid_new(): int {
  // 写入操作用 effective_mid：超管切换商户后，新数据归属被查看的商户
  return effective_mid();
}

/* 前台店铺上下文：按 slug 识别商户，缺省用 main */
function shop_ctx(bool $reset = false): array {
  static $ctx = null;
  if ($reset) $ctx = null;
  if ($ctx !== null) return $ctx;
  // 优先从 /s/{slug}/... 识别；兼容 ?s= 旧链接
  $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
  $path = (string)(parse_url($uri, PHP_URL_PATH) ?? '/');
  $slug = '';
  if (preg_match('#^/s/([^/]+)#', $path, $mch)) $slug = rawurldecode($mch[1]);
  if ($slug === '') $slug = trim((string)($_GET['s'] ?? $_GET['shop'] ?? ''));
  if ($slug === '') $slug = 'main';
  $st = db()->prepare('SELECT * FROM merchants WHERE slug=?');
  $st->execute([$slug]);
  $m = $st->fetch();
  if ($m && (int)$m['status'] !== 1) {
    // 明确指定的店铺被停用：不静默回退到别家，直接标记不可用
    $m['_closed'] = 1;
  }
  if (!$m) {
    // slug 不存在时才回退到默认店铺，避免整站 404
    $m = db()->query('SELECT * FROM merchants WHERE status=1 ORDER BY is_admin DESC, id ASC LIMIT 1')->fetch();
  }
  if (!$m) $m = ['id' => 0, 'shop_name' => setting('shop_name', '梦璃发卡网'), 'slug' => 'main',
                 'logo' => setting('shop_logo', ''), 'notice' => setting('shop_notice', '')];
  $ctx = $m;
  return $ctx;
}
function shop_mid(): int {
  $id = (int)(shop_ctx()['id'] ?? 0);
  // 0 会让 merchant_id=0 的历史脏数据被查到，这里返回 -1 确保匹配不到
  return $id > 0 ? $id : -1;
}

/* 当前店铺的一个设置项（商户优先，回退全局） */
function shop_setting(string $key, string $def = ''): string {
  $c = shop_ctx();
  $mid = (int)($c['id'] ?? 0);
  $isMain = $mid > 0 && (int)($c['is_admin'] ?? 0) === 1;

  /* 严格隔离原则：
     - 每个商户只显示自己的配置
     - 只有「平台主站（超管）」才回退到全局设置
     - 普通商户没配置就是空，绝不借用别人的 */

  if ($key === 'shop_name') {
    $v = (string)($c['shop_name'] ?? '');
    return $v !== '' ? $v : ($isMain ? setting('shop_name', $def ?: '梦璃发卡网') : $def);
  }
  if ($key === 'shop_logo') {
    $v = (string)($c['logo'] ?? '');
    return $v !== '' ? $v : ($isMain ? setting('shop_logo', '') : '');
  }
  if ($key === 'shop_notice') {
    $v = (string)($c['notice'] ?? '');
    return $v !== '' ? $v : ($isMain ? setting('shop_notice', '') : '');
  }

  // 商户级配置项：只读自己的
  if (in_array($key, ['shop_contact','shop_wechat','shop_qqgroup','shop_email','buy_tips','shop_anns','shop_footer'], true)) {
    $v = $mid > 0 ? msetting_for($mid, $key, '') : '';
    if ($v !== '') return $v;
    // 邮箱特殊：没配就用注册邮箱
    if ($key === 'shop_email') return (string)($c['email'] ?? '');
    // 页脚没配 → 自动生成（不借用平台文案）
    if ($key === 'shop_footer') {
      $name = (string)($c['shop_name'] ?? '');
      return $name !== '' ? ('© ' . date('Y') . ' ' . $name) : ('© ' . date('Y'));
    }
    return $isMain ? setting($key, $def) : $def;
  }

  return $isMain ? setting($key, $def) : $def;
}


/* 商户店铺公告列表（存 msetting shop_anns，JSON 数组） */
function shop_anns(?int $mid = null): array {
  $raw = $mid !== null ? msetting_for($mid, 'shop_anns', '') : msetting('shop_anns', '');
  if ($raw === '') return [];
  $a = json_decode($raw, true);
  if (!is_array($a)) return [];
  $out = [];
  foreach ($a as $x) {
    $t = trim((string)($x['t'] ?? ''));
    $b = trim((string)($x['b'] ?? ''));
    if ($t === '' && $b === '') continue;
    $out[] = ['t' => $t, 'b' => $b, 'on' => (int)($x['on'] ?? 1)];
  }
  return $out;
}

/* 联系信息汇总（前台「联系商家」用） */
function shop_contact_info(): array {
  $c = shop_ctx();
  return [
    'qq'      => (string)shop_setting('shop_contact', ''),
    'wechat'  => (string)shop_setting('shop_wechat', ''),
    'qqgroup' => (string)shop_setting('shop_qqgroup', ''),
    'email'   => (string)shop_setting('shop_email', (string)($c['email'] ?? '')),
    'name'    => (string)($c['shop_name'] ?: setting('shop_name', '商家')),
  ];
}

/* 指定商户的设置项（不依赖当前上下文） */
function msetting_for(int $mid, string $key, string $def = ''): string {
  if ($mid <= 0) return $def;
  $st = db()->prepare('SELECT v FROM settings WHERE k=? LIMIT 1');
  $st->execute(['m' . $mid . '_' . $key]);
  $r = $st->fetch();
  return $r ? (string)$r['v'] : $def;
}

/* 商户级配置（收款账号等），存 settings 的 m{id}_ 前缀
   ⚠️ 关键：后台（/admin/*）必须用「登录商户」，不能用 shop_ctx
   否则 shop_ctx 解析不到 slug 会回退到 main，导致小号读到主站的收款配置 */
function msetting(string $key, string $def = ''): string {
  static $cache = [];
  $mid = 0;
  $path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
  $isBackend = str_starts_with($path, '/admin');
  if ($isBackend) {
    // 后台：用当前登录商户身份（超管切换查看时用被查看的商户）
    $m = function_exists('merchant') ? merchant() : null;
    $mid = $m ? (int)$m['id'] : 0;
    if ($mid > 0 && function_exists('is_super') && is_super() && !empty($_SESSION['view_mid'])) {
      $mid = (int)$_SESSION['view_mid'];
    }
  } else {
    // 前台：用店铺上下文
    $m = shop_ctx();
    $mid = (int)($m['id'] ?? 0);
  }
  if ($mid <= 0) return $def;
  $k = 'm' . $mid . '_' . $key;
  if (!isset($cache[$k])) {
    $st = db()->prepare('SELECT v FROM settings WHERE k=?');
    $st->execute([$k]);
    $row = $st->fetch();
    $cache[$k] = $row ? (string)$row['v'] : null;
  }
  return $cache[$k] !== null ? $cache[$k] : $def;
}
function mset_setting(string $key, string $val): void {
  /* 写入必须使用当前登录商户（后台上下文）。
     旧实现误用 shop_ctx()，攻击者只要给 /admin/* 加 ?s=main 就能把配置写到
     主站商户名下，也能让正常商户保存时覆盖主站配置。 */
  $mid = function_exists('effective_mid') ? effective_mid() : (int)(merchant()['id'] ?? 0);
  if ($mid <= 0) return;
  db()->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)')
    ->execute(['m' . $mid . '_' . $key, $val]);
}

/* 商户支付配置
   严格隔离：商户只用自己的配置；只有平台管理员才回退全局配置。
   未配置的商户必须返回空数组，否则买家的钱会进平台账户。 */
function mpay_config(string $method, ?int $mid = null): array {
  // 指定了商户就按 ID 精查（绝不串上下文）
  if ($mid !== null) {
    $raw = msetting_for($mid, 'pay_' . $method, '');
    if ($raw !== '') {
      $a = json_decode($raw, true);
      if (is_array($a) && $a) return $a;
    }
    $q = db()->prepare('SELECT is_admin FROM merchants WHERE id=?');
    $q->execute([$mid]); $mr = $q->fetch();
    if ($mr && (int)$mr['is_admin'] === 1) return pay_config($method);
    return [];
  }
  $raw = msetting('pay_' . $method, '');
  if ($raw !== '') {
    $a = json_decode($raw, true);
    if (is_array($a) && $a) return $a;
  }
  // 只有平台管理员回退到全局默认
  $me = function_exists('merchant') ? merchant() : null;
  if ($me && (int)$me['is_admin'] === 1) return pay_config($method);
  return [];
}

/* 生成唯一 slug */
function slug_make(string $base): string {
  $base = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $base));
  $base = trim($base, '-');
  if ($base === '') $base = 'shop' . random_int(1000, 9999);
  $base = substr($base, 0, 40);
  $try = $base; $i = 1;
  $st = db()->prepare('SELECT 1 FROM merchants WHERE slug=?');
  while (true) {
    $st->execute([$try]);
    if (!$st->fetch()) return $try;
    $try = $base . '-' . (++$i);
    if ($i > 200) return $base . '-' . bin2hex(random_bytes(3));
  }
}

/* 发验证码 */
function code_send(string $email, string $purpose = 'reg'): array {
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['ok' => 0, 'msg' => '邮箱格式不正确'];
  if (!mail_on()) return ['ok' => 0, 'msg' => '站点未配置发信服务，请联系店主'];

  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  // 同一邮箱 60 秒内只能发一次
  $st = db()->prepare("SELECT created_at FROM email_codes WHERE email=? AND purpose=? ORDER BY id DESC LIMIT 1");
  $st->execute([$email, $purpose]);
  if ($row = $st->fetch()) {
    if (strtotime($row['created_at']) > time() - 60) return ['ok' => 0, 'msg' => '发送太频繁，请 60 秒后再试'];
  }
  // 同 IP 每小时最多 10 封
  $st = db()->prepare("SELECT COUNT(*) c FROM email_codes WHERE ip=? AND created_at > NOW() - INTERVAL 1 HOUR");
  $st->execute([$ip]);
  if ((int)$st->fetch()['c'] >= 10) return ['ok' => 0, 'msg' => '操作过于频繁，请稍后再试'];

  $code = (string)random_int(100000, 999999);
  db()->prepare("INSERT INTO email_codes(email,code,purpose,ip,expires_at) VALUES(?,?,?,?,NOW() + INTERVAL 10 MINUTE)")
    ->execute([$email, $code, $purpose, $ip]);

  $name = setting('shop_name', '发卡平台');
  $inner = '<div style="font-size:14px;color:#0f172a;line-height:1.9">你的验证码是</div>'
    . '<div style="font-size:34px;font-weight:800;letter-spacing:9px;color:#6d5efc;'
    . 'background:#f4f3ff;border-radius:12px;padding:16px 0;text-align:center;margin:14px 0;font-family:ui-monospace,monospace">' . $code . '</div>'
    . '<div style="font-size:13px;color:#64748b;line-height:1.9">10 分钟内有效，仅可使用一次。<br>'
    . '如果不是你本人操作，请忽略本邮件。</div>';
  $r = smtp_send($email, '【' . $name . '】验证码 ' . $code, mail_wrap('邮箱验证', $inner));
  if (empty($r['ok'])) return ['ok' => 0, 'msg' => '发送失败：' . ($r['msg'] ?? '未知错误')];
  return ['ok' => 1, 'msg' => '验证码已发送，请查收邮件（含垃圾箱）'];
}

/* 校验验证码 */
function code_check(string $email, string $code, string $purpose = 'reg'): array {
  $code = preg_replace('/\D/', '', $code);
  if (strlen($code) !== 6) return ['ok' => 0, 'msg' => '验证码为 6 位数字'];
  $st = db()->prepare("SELECT * FROM email_codes WHERE email=? AND purpose=? AND used=0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
  $st->execute([$email, $purpose]);
  $row = $st->fetch();
  if (!$row) return ['ok' => 0, 'msg' => '验证码已失效，请重新获取'];
  if ((int)$row['tries'] >= 5) return ['ok' => 0, 'msg' => '尝试次数过多，请重新获取验证码'];
  if (!hash_equals((string)$row['code'], $code)) {
    db()->prepare('UPDATE email_codes SET tries=tries+1 WHERE id=?')->execute([$row['id']]);
    return ['ok' => 0, 'msg' => '验证码不正确'];
  }
  db()->prepare('UPDATE email_codes SET used=1 WHERE id=?')->execute([$row['id']]);
  return ['ok' => 1, 'msg' => '验证通过'];
}

/* 注册商户（普通商户，需要邮箱验证码） */
function merchant_register(string $username, string $email, string $pass, string $shopName, string $code): array {
  if (!has_super_admin()) return ['ok' => 0, 'msg' => '站点尚未初始化管理员，请先完成首次管理员创建'];

  $username = trim($username);
  $email = strtolower(trim($email));
  $shopName = trim($shopName);

  if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) return ['ok' => 0, 'msg' => '账号需为 3-20 位字母、数字或下划线'];
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['ok' => 0, 'msg' => '邮箱格式不正确'];
  if (strlen($pass) < 6) return ['ok' => 0, 'msg' => '密码至少 6 位'];
  if ($shopName === '') $shopName = $username . '的小店';
  if (mb_strlen($shopName) > 30) return ['ok' => 0, 'msg' => '店铺名称最多 30 字'];

  $st = db()->prepare('SELECT 1 FROM merchants WHERE username=?'); $st->execute([$username]);
  if ($st->fetch()) return ['ok' => 0, 'msg' => '该账号已被注册'];
  $st = db()->prepare('SELECT 1 FROM merchants WHERE email=?'); $st->execute([$email]);
  if ($st->fetch()) return ['ok' => 0, 'msg' => '该邮箱已被注册'];

  $c = code_check($email, $code, 'reg');
  if (empty($c['ok'])) return $c;

  $slug = slug_make($username);
  db()->prepare('INSERT INTO merchants(username,pass_hash,email,email_verified,shop_name,slug,status,reg_ip,created_at)
    VALUES(?,?,?,1,?,?,1,?,NOW())')
    ->execute([$username, password_hash($pass, PASSWORD_DEFAULT), $email, $shopName, $slug, $_SERVER['REMOTE_ADDR'] ?? '']);
  $mid = (int)db()->lastInsertId();

  // 新商户：无商品、无分类，只给一条欢迎用的默认分类（便于上手，可删）
  db()->prepare('INSERT INTO categories(merchant_id,name,sort,hidden) VALUES(?,?,?,0)')
    ->execute([$mid, '默认分类', 100]);

  return ['ok' => 1, 'msg' => '注册成功', 'mid' => $mid, 'slug' => $slug];
}

/* 首次安装：创建第一位平台管理员
   - 仅在 merchants 表为空（全新安装）时允许，且不需要邮箱验证码；
     这样即使还没有配置 SMTP，也能先进入后台。
   - 用 MySQL GET_LOCK 串行化，避免两个并发请求同时创建管理员。
   - 已有商户但缺少管理员时不允许走这里，请用 bin/admin.php 修复。 */
function merchant_register_first_admin(string $username, string $email, string $pass, string $shopName): array {
  $username = trim($username);
  $email = strtolower(trim($email));
  $shopName = trim($shopName);

  if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) return ['ok' => 0, 'msg' => '账号需为 3-20 位字母、数字或下划线'];
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['ok' => 0, 'msg' => '邮箱格式不正确'];
  if (strlen($pass) < 8) return ['ok' => 0, 'msg' => '管理员密码至少 8 位'];
  if ($shopName === '') $shopName = $username . '的小店';
  if (mb_strlen($shopName) > 30) return ['ok' => 0, 'msg' => '店铺名称最多 30 字'];

  $lockName = 'fk_setup_' . substr(md5(DB_NAME), 0, 16);
  $got = 0;
  try {
    $g = db()->prepare('SELECT GET_LOCK(?, 10)');
    $g->execute([$lockName]);
    $got = (int)$g->fetchColumn();
  } catch (Throwable $e) {
    $got = 0;
  }
  if ($got !== 1) return ['ok' => 0, 'msg' => '系统繁忙，请稍后重试'];

  try {
    db()->beginTransaction();
    if (!first_admin_setup_available()) {
      db()->rollBack();
      return ['ok' => 0, 'msg' => '站点已经初始化，请直接登录'];
    }

    $st = db()->prepare('SELECT 1 FROM merchants WHERE username=?'); $st->execute([$username]);
    if ($st->fetch()) { db()->rollBack(); return ['ok' => 0, 'msg' => '该账号已被注册']; }
    $st = db()->prepare('SELECT 1 FROM merchants WHERE email=?'); $st->execute([$email]);
    if ($st->fetch()) { db()->rollBack(); return ['ok' => 0, 'msg' => '该邮箱已被注册']; }

    $slug = slug_make($username);
    db()->prepare('INSERT INTO merchants(username,pass_hash,email,email_verified,shop_name,slug,status,is_admin,reg_ip,created_at)
      VALUES(?,?,?,0,?,?,1,1,?,NOW())')
      ->execute([$username, password_hash($pass, PASSWORD_DEFAULT), $email, $shopName, $slug, $_SERVER['REMOTE_ADDR'] ?? '']);
    $mid = (int)db()->lastInsertId();

    db()->prepare('INSERT INTO categories(merchant_id,name,sort,hidden) VALUES(?,?,?,0)')
      ->execute([$mid, '默认分类', 100]);

    db()->commit();
    return ['ok' => 1, 'msg' => '管理员账号创建成功', 'mid' => $mid, 'slug' => $slug];
  } catch (Throwable $e) {
    if (db()->inTransaction()) db()->rollBack();
    error_log('[first-admin] ' . $e->getMessage());
    return ['ok' => 0, 'msg' => '创建管理员失败，请检查数据库权限或查看日志'];
  } finally {
    try { $r = db()->prepare('SELECT RELEASE_LOCK(?)'); $r->execute([$lockName]); } catch (Throwable $e) {}
  }
}

/* 商户前台地址：/s/{slug}/ */
function shop_url(array $m = null): string {
  $m = $m ?: shop_ctx();
  $slug = (string)($m['slug'] ?? 'main');
  return base_url() . '/s/' . rawurlencode($slug);
}

/* 当前店铺的路径前缀（用于所有站内链接） */
function p(): string {
  $c = shop_ctx();
  return '/s/' . rawurlencode((string)($c['slug'] ?? 'main'));
}
/* 生成站内链接：sp('/item?id=1') → /s/xxx/item?id=1 */
function sp(string $path = ''): string {
  return p() . ($path === '' ? '/' : $path);
}
