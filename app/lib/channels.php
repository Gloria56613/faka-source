<?php
/* 多聚合支付通道
   每个商户可配置最多 5 条通道，各自独立（pid/key/网关），互不影响。
   通道种类：
     epay     易支付 V1（彩虹易支付、XArrPay、皓臻、蓝兔 等绝大多数聚合平台）
     epayv2   易支付 V2（RSA 双密钥，如 ezfp.cn 新版）
     xunhupay 虎皮椒（hash 签名，微信/支付宝）

   存储：settings 表 k = m{mid}_pay_channels（JSON 数组），平台管理员为 m0_ 或全局 pay_channels。
*/

function channel_kinds(): array {
  return [
    'epay' => [
      'name' => '易支付 V1（彩虹/蓝兔/皓臻/XArr 等）',
      'sign' => 'MD5',
      'api_ph' => 'https://pay.example.com',
      'apply' => [
        ['label' => '易支付（彩虹官方站）', 'url' => 'https://www.cccyun.com/'],
        ['label' => '蓝兔支付', 'url' => 'https://www.ltzf.cn/'],
        ['label' => '皓臻支付', 'url' => 'https://www.haozpay.com/'],
        ['label' => 'XArrPay', 'url' => 'https://www.xarr.cn/'],
      ],
      'tip' => '国内绝大多数聚合支付都兼容此协议：后台拿 pid + 密钥，网关填你平台的域名（不含 /submit.php）。',
    ],
    'epayv2' => [
      'name' => '易支付 V2（RSA 双密钥，如 ezfp.cn）',
      'sign' => 'MD5+RSA',
      'api_ph' => 'https://www.ezfp.cn',
      'apply' => [
        ['label' => 'ezfp 易支付', 'url' => 'https://www.ezfp.cn/'],
      ],
      'tip' => '下单用 MD5 签名，回调/响应额外用平台 RSA 公钥验签，更安全。没有公钥可留空（退化为 V1）。',
    ],
    'xunhupay' => [
      'name' => '虎皮椒 XunHuPay',
      'sign' => 'MD5(hash)',
      'api_ph' => 'https://api.xunhupay.com',
      'apply' => [
        ['label' => '虎皮椒开放平台', 'url' => 'https://www.xunhupay.com/'],
      ],
      'tip' => '个人可申请的微信/支付宝通道，后台「APPID」填 appid，「密钥」填 APPSECRET，网关固定 https://api.xunhupay.com。',
    ],
  ];
}

/* 读取某商户的全部通道（未配置则回退全局） */
function channels_all(?int $mid = null): array {
  if ($mid === null) $mid = function_exists('mid_new') ? mid_new() : 0;

  /* 直接按商户 ID 精确读取，不经过 msetting（避免前台/后台上下文串味） */
  $raw = '';
  if ($mid > 0) {
    $st = db()->prepare('SELECT v FROM settings WHERE k=?');
    $st->execute(['m' . $mid . '_pay_channels']);
    $row = $st->fetch();
    $raw = $row ? (string)$row['v'] : '';
  }

  /* 只有「该商户本身就是平台超管」时才回退全局通道
     普通商户没配就是没配，绝不借用平台通道收款（钱会进平台账户） */
  if ($raw === '' && $mid > 0) {
    $q = db()->prepare('SELECT is_admin FROM merchants WHERE id=?');
    $q->execute([$mid]);
    $mr = $q->fetch();
    if ($mr && (int)$mr['is_admin'] === 1) $raw = setting('pay_channels', '');
  }
  $a = json_decode($raw, true);
  if (!is_array($a)) return [];
  // 兼容老的单条配置：自动从 pay_epay 迁移
  return array_values(array_filter($a, fn($c) => is_array($c) && !empty($c['enabled'])));
}

/* 判断一个 IP 是否为可公网访问地址（用于网关 SSRF 防护） */
function channel_ip_public(string $ip): bool {
  $ip = trim($ip, '[]');
  if (filter_var($ip, FILTER_VALIDATE_IP) === false) return false;
  // IPv4-mapped IPv6（如 ::ffff:127.0.0.1）直接拒绝，避免绕过私网判断
  if (stripos($ip, '::ffff:') === 0) return false;
  if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) return false;
  if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
    $long = ip2long($ip);
    if ($long === false) return false;
    $long = $long & 0xFFFFFFFF;
    // 覆盖 filter_var 未涵盖的保留/内部控制段
    $blocked = [
      ['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10], ['127.0.0.0', 8],
      ['169.254.0.0', 16], ['172.16.0.0', 12], ['192.0.0.0', 24], ['192.0.2.0', 24],
      ['192.168.0.0', 16], ['198.18.0.0', 15], ['198.51.100.0', 24], ['203.0.113.0', 24],
      ['224.0.0.0', 4], ['240.0.0.0', 4],
    ];
    foreach ($blocked as [$net, $bits]) {
      $n = ip2long($net);
      if ($n === false) continue;
      $mask = $bits === 0 ? 0 : ((0xFFFFFFFF << (32 - $bits)) & 0xFFFFFFFF);
      if (($long & $mask) === (($n & 0xFFFFFFFF) & $mask)) return false;
    }
    return true;
  }
  // IPv6：拒绝未指定/回环/ULA/链路本地/组播/文档段/NAT64/6to4
  if ($ip === '::' || $ip === '::1') return false;
  $packed = @inet_pton($ip);
  if ($packed === false || strlen($packed) !== 16) return false;
  // 任意写法的 IPv4-mapped IPv6（::ffff:0:0/96）都拒绝
  if (substr($packed, 0, 12) === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") return false;
  $b0 = ord($packed[0]);
  if (($b0 & 0xFE) === 0xFC) return false;                               // fc00::/7
  if ($b0 === 0xFE && (ord($packed[1]) & 0xC0) === 0x80) return false;     // fe80::/10
  if ($b0 === 0xFF) return false;                                          // ff00::/8
  if (substr($packed, 0, 4) === "\x20\x01\x0d\xb8") return false;         // 2001:db8::/32
  if (substr($packed, 0, 12) === "\x00\x64\xff\x9b\x00\x00\x00\x00\x00\x00\x00\x00") return false; // 64:ff9b::/96
  if (substr($packed, 0, 2) === "\x20\x02") return false;                 // 2002::/16
  return true;
}

/* 网关地址校验：仅允许可公网访问的 https 地址（保存/连通性测试用），防止被当作 SSRF 跳板 */
function channel_url_ok(string $url): bool {
  $url = trim($url);
  if ($url === '' || strlen($url) > 255) return false;
  if (preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, '\\')) return false;
  $u = @parse_url($url);
  if (!is_array($u) || empty($u['scheme']) || empty($u['host'])) return false;
  if (strtolower((string)$u['scheme']) !== 'https') return false;
  if (isset($u['user']) || isset($u['pass'])) return false;
  if (isset($u['query']) || isset($u['fragment'])) return false;
  if (isset($u['port']) && (int)$u['port'] !== 443) return false;
  $host = strtolower((string)$u['host']);
  $host = rtrim(trim($host, '[]'), '.');
  if ($host === '' || strlen($host) > 253) return false;
  // 拒绝本机/内网短名及单标签主机名
  if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')
      || str_ends_with($host, '.internal') || str_ends_with($host, '.lan') || str_ends_with($host, '.home.arpa')) return false;
  $ips = [];
  if (filter_var($host, FILTER_VALIDATE_IP)) {
    $ips[] = $host;
  } else {
    if (!str_contains($host, '.')) return false;
    if (!preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $host)) return false;
    if (function_exists('gethostbynamel')) {
      $v4 = @gethostbynamel($host);
      if (is_array($v4)) $ips = array_merge($ips, $v4);
    }
    if (function_exists('dns_get_record')) {
      $v6 = @dns_get_record($host, DNS_AAAA);
      if (is_array($v6)) foreach ($v6 as $rr) { if (!empty($rr['ipv6'])) $ips[] = (string)$rr['ipv6']; }
    }
    // 解析不出地址的域名不允许保存，避免内部名/占位域名
    if (!$ips) return false;
  }
  foreach (array_unique($ips) as $ip) {
    if (!channel_ip_public((string)$ip)) return false;
  }
  return true;
}

/* 平台代收商户的收款配置锁：
   平台代收商户使用平台管理员收款通道，不能自行保存/测试收款通道；
   平台管理员自有账号始终保留访问权（即使数据异常也不锁）。 */
function channels_platform_locked(?int $mid = null): bool {
  $mid = $mid !== null ? (int)$mid : (function_exists('mid_new') ? (int)mid_new() : 0);
  if ($mid <= 0) return false;
  if (!function_exists('merchant_uses_platform_collect') || !merchant_uses_platform_collect($mid)) return false;
  if (function_exists('is_super') && is_super() && function_exists('platform_owner_id')
      && $mid === (int)platform_owner_id()) return false;
  return true;
}

/* 保存通道；返回 false 表示平台代收商户被锁定，未保存 */
function channels_save(array $list): bool {
  $mid = function_exists('mid_new') ? mid_new() : 0;
  if (channels_platform_locked($mid)) return false;
  $clean = [];
  foreach ($list as $c) {
    if (!is_array($c)) continue;
    $kind = in_array($c['kind'] ?? '', array_keys(channel_kinds()), true) ? $c['kind'] : 'epay';
    $row = [
      'kind' => $kind,
      'name' => mb_substr(trim((string)($c['name'] ?? '')), 0, 20) ?: channel_kinds()[$kind]['name'],
      'api'  => rtrim(trim((string)($c['api'] ?? '')), '/'),
      'pid'  => trim((string)($c['pid'] ?? '')),
      'key'  => trim((string)($c['key'] ?? '')),
      'pubkey' => trim((string)($c['pubkey'] ?? '')),
      'use_alipay' => (int)!empty($c['use_alipay']),
      'use_wxpay'  => (int)!empty($c['use_wxpay']),
      'fee_alipay' => (float)($c['fee_alipay'] ?? 0),
      'fee_wxpay'  => (float)($c['fee_wxpay'] ?? 0),
      'enabled' => (int)!empty($c['enabled']),
    ];
    if ($row['api'] === '' || $row['pid'] === '' || $row['key'] === '') continue;
    // 纵深防御：只落库通过公网 https 校验的网关地址（chsave 会先给出明确报错）
    if (!channel_url_ok($row['api'])) continue;
    $clean[] = $row;
    if (count($clean) >= 5) break;
  }
  $j = json_encode($clean, JSON_UNESCAPED_UNICODE);
  $st = db()->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)');
  $st->execute(['m' . $mid . '_pay_channels', $j]);
  // 平台管理员同时写全局默认
  if (function_exists('is_super') && is_super()) set_setting('pay_channels', $j);
  return true;
}

/* 把「通道列表」摊平成可选项：pay_ch{n}_alipay / pay_ch{n}_wxpay */
function channels_methods(?int $mid = null): array {
  $list = []; $i = 0;
  foreach (channels_all($mid) as $c) {
    $i++;
    $label = $c['name'] ?: channel_kinds()[$c['kind']]['name'];
    if (!empty($c['use_alipay']))
      $list['ch' . $i . '_alipay'] = ['name' => $label . ' · 支付宝', 'icon' => 'alipay',
        'fee' => (float)($c['fee_alipay'] ?? 0), 'ch' => $i, 'chtype' => 'alipay', 'kind' => $c['kind']];
    if (!empty($c['use_wxpay']))
      $list['ch' . $i . '_wxpay'] = ['name' => $label . ' · 微信', 'icon' => 'wechat',
        'fee' => (float)($c['fee_wxpay'] ?? 0), 'ch' => $i, 'chtype' => 'wxpay', 'kind' => $c['kind']];
  }
  return $list;
}

/* 取第 n 条通道（1 起） */
function channel_get(int $n, ?int $mid = null): ?array {
  $all = channels_all($mid);
  return $all[$n - 1] ?? null;
}

/* 易支付 V1 下单 */
function ch_epay_build(array $c, string $no, float $amount, string $type, string $title): string {
  $p = [
    'pid' => (string)$c['pid'],
    'type' => $type === 'wxpay' ? 'wxpay' : 'alipay',
    'out_trade_no' => $no,
    'notify_url' => base_url() . '/pay/notify',
    'return_url' => base_url() . '/pay/return',
    'name' => mb_substr($title, 0, 60),
    'money' => money($amount),
  ];
  $p['sign'] = epay_sign($p, $c['key']);
  $p['sign_type'] = 'MD5';
  $api = rtrim($c['api'], '/');
  // 兼容只填了根域名的平台
  if (!preg_match('#/xpay/epay$#', $api) && !str_ends_with($api, 'epay')) $api .= '';
  return $api . '/submit.php?' . http_build_query($p);
}

/* 虎皮椒下单 */
function ch_xunhupay_build(array $c, string $no, float $amount, string $type, string $title, bool $wap = false): array {
  $p = [
    'version' => '1.1',
    'appid' => (string)$c['pid'],
    'trade_order_id' => $no,
    'total_fee' => money($amount),
    'title' => mb_substr($title, 0, 60),
    'time' => (string)time(),
    'notify_url' => base_url() . '/pay/notify?method=xunhupay',
    'nonce_str' => bin2hex(random_bytes(8)),
    'plugins' => 'faka',
  ];
  if ($type === 'wxpay') {
    $p['type'] = $wap ? 'WAP' : 'WAP';
    $p['wap_url'] = base_url();
    $p['wap_name'] = mb_substr(setting('shop_name', '商城'), 0, 30);
  }
  $p['hash'] = xunhupay_sign($p, $c['key']);
  $api = rtrim($c['api'], '/');
  // 运行时再次校验网关地址，并禁止跟随重定向，避免公网网关 302 到内网造成 SSRF
  if (function_exists('channel_url_ok') && !channel_url_ok($api)) return ['ok' => 0, 'msg' => '支付网关地址无效'];
  $url = $api . '/payment/do.html?' . http_build_query($p);
  $raw = http_get($url, 15, false);
  $r = json_decode($raw, true);
  if (!is_array($r)) {
    $raw2 = http_post_raw($api . '/payment/do.html', http_build_query($p), ['Content-Type: application/x-www-form-urlencoded']);
    $r = json_decode($raw2, true);
  }
  if (!is_array($r)) return ['ok' => 0, 'msg' => '虎皮椒无有效响应'];
  if ((string)($r['errcode'] ?? '1') !== '0') return ['ok' => 0, 'msg' => (string)($r['errmsg'] ?? '下单失败')];
  $pay = (string)($r['url'] ?? '');
  $qr  = (string)($r['url_qrcode'] ?? '');
  return ['ok' => 1, 'url' => $pay ?: $qr, 'qrcode' => $qr];
}

function xunhupay_sign(array $p, string $key): string {
  ksort($p);
  $qs = [];
  foreach ($p as $k => $v) {
    if ($k === 'hash' || $v === '' || $v === null) continue;
    $qs[] = $k . '=' . $v;
  }
  return md5(implode('&', $qs) . $key);
}
function xunhupay_verify(array $p, array $c): bool {
  if (empty($p['hash'])) return false;
  return hash_equals(xunhupay_sign($p, (string)$c['key']), (string)$p['hash']);
}


/* 通道配置防错校验：钱能不能进商户自己账户，取决于 pid/key 归属 */
function channels_audit(array $list): array {
  $issues = [];
  $platPid = '';
  $platKey = '';
  $g = pay_config('epay');
  if (!empty($g['pid'])) $platPid = (string)$g['pid'];
  if (!empty($g['key'])) $platKey = (string)$g['key'];
  $me = function_exists('merchant') ? merchant() : null;

  foreach ($list as $i => $c) {
    $n = $i + 1;
    $pid = (string)($c['pid'] ?? '');
    $key = (string)($c['key'] ?? '');
    $api = (string)($c['api'] ?? '');

    if ($pid === '') $issues[] = "第 {$n} 条：商户号没填，钱会进不了你的账户";
    if ($key === '') $issues[] = "第 {$n} 条：密钥没填，无法签名，支付会失败";
    if ($api === '') $issues[] = "第 {$n} 条：网关地址没填";
    if ($api !== '' && !channel_url_ok($api))
      $issues[] = "第 {$n} 条：网关地址无效，必须是可公网访问的 https:// 域名（不能指向本机/内网/回环/链路本地地址，不支持自定义端口）";
    if ($api !== '' && preg_match('#/(submit|mapi|api)\.php#i', $api))
      $issues[] = "第 {$n} 条：网关只能填域名，不能带 /submit.php";

    // 填成平台自己的商户号 = 钱会进平台账户，这是必须拦的
    if ($platPid !== '' && $pid === $platPid && (!function_exists('is_super') || !is_super()))
      $issues[] = "第 {$n} 条：你填的是平台商户号 {$platPid}，钱会进平台账户而不是你的！请换成你自己的商户号";
    if ($platKey !== '' && $key === $platKey && (!function_exists('is_super') || !is_super()))
      $issues[] = "第 {$n} 条：你填的是平台密钥，请换成你自己在支付平台拿到的密钥";

    if (empty($c['use_alipay']) && empty($c['use_wxpay']))
      $issues[] = "第 {$n} 条：支付宝和微信都没勾，这条通道不会显示给买家";

    // 网关与协议类型明显不匹配的提醒
    if (($c['kind'] ?? '') === 'xunhupay' && stripos($api, 'xunhupay') === false && $api !== '')
      $issues[] = "第 {$n} 条：选了虎皮椒协议但网关不是虎皮椒地址，请确认";
    if (($c['kind'] ?? '') === 'epay' || ($c['kind'] ?? '') === 'epayv2') {
      if (stripos($api, 'xunhupay') !== false)
        $issues[] = "第 {$n} 条：易支付协议配了虎皮椒网关，请把协议类型改成「虎皮椒」";
    }
  }
  return $issues;
}
