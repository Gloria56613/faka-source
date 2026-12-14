<?php
/* 三大支付通道：易支付(聚合) / 支付宝当面付+电脑网站 / 微信 V2 */

/* ---------- 易支付（含支付宝/微信扫码，免签约通道也可用） ---------- */
function epay_sign(array $params, string $key): string {
  ksort($params);
  $qs = '';
  foreach ($params as $k => $v) {
    if ($v === '' || $v === null || $k === 'sign' || $k === 'sign_type') continue;
    $qs .= ($qs ? '&' : '') . $k . '=' . $v;
  }
  return md5($qs . $key);
}
function epay_build_url(string $no, float $amount, string $method, string $title, ?int $mid = null): string {
  /* 按订单所属商户读配置，绝不使用平台全局 */
  if ($mid === null) {
    $q = db()->prepare('SELECT merchant_id FROM orders WHERE no=? LIMIT 1');
    $q->execute([$no]); $row = $q->fetch();
    $mid = $row ? (int)$row['merchant_id'] : 0;
  }
  $cfg = function_exists('mpay_config') ? mpay_config('epay', $mid) : [];
  $type = $method === 'epay_wxpay' ? 'wxpay' : 'alipay';
  $p = [
    'pid' => (int)$cfg['pid'],
    'type' => $type,
    'out_trade_no' => $no,
    'notify_url' => base_url() . '/pay/notify',
    'return_url' => base_url() . '/pay/return',
    'name' => mb_substr($title, 0, 60),
    'money' => money($amount),
  ];
  $p['sign'] = epay_sign($p, $cfg['key']);
  $p['sign_type'] = 'MD5';
  return rtrim($cfg['api'], '/') . '/submit.php?' . http_build_query($p);
}
function epay_verify(array $p, array $cfg): bool {
  if (empty($p['sign'])) return false;
  $type = strtoupper((string)($p['sign_type'] ?? 'MD5'));
  if ($type === 'RSA' || $type === 'RSA2') {
    if (empty($cfg['pubkey'])) return false;
    require_once FK_APP . '/app/lib/alipay.sign.php';
    ksort($p); $qs = '';
    foreach ($p as $k => $v) {
      // 平台规范：仅排除 sign / sign_type，空值也参与签名（跳过空值会导致验签失败）
      if ($k === 'sign' || $k === 'sign_type') continue;
      $qs .= ($qs ? '&' : '') . $k . '=' . $v;
    }
    $pub = openssl_pkey_get_public(normalize_key($cfg['pubkey'], 'PUBLIC'));
    if (!$pub) return false;
    return openssl_verify($qs, base64_decode((string)$p['sign']), $pub, OPENSSL_ALGO_SHA256) === 1;
  }
  $s = epay_sign(array_intersect_key($p, array_flip(['pid','trade_no','out_trade_no','type','name','money','trade_status'])), $cfg['key']);
  return hash_equals($s, (string)$p['sign']);
}

/* ---------- 支付宝（开放平台 RSA2；兼容电脑网站/当面付扫码） ---------- */
function alipay_build(string $no, float $amount, string $title, ?int $mid = null): string {
  require_once FK_APP . '/app/lib/alipay.sign.php';
  if ($mid === null) {
    $q = db()->prepare('SELECT merchant_id FROM orders WHERE no=? LIMIT 1');
    $q->execute([$no]); $r0 = $q->fetch(); $mid = $r0 ? (int)$r0['merchant_id'] : 0;
  }
  $cfg = function_exists('mpay_config') ? mpay_config('alipay', $mid) : [];
  if (($cfg['mode'] ?? 'qrpay') === 'pagepay') {
    $biz = json_encode(['out_trade_no'=>$no,'total_amount'=>money($amount),'subject'=>mb_substr($title,0,60)], JSON_UNESCAPED_UNICODE);
  } else {
    $biz = json_encode(['out_trade_no'=>$no,'total_amount'=>money($amount),'subject'=>mb_substr($title,0,60),'product_code'=>'FACE_TO_FACE_PAYMENT'], JSON_UNESCAPED_UNICODE);
  }
  $params = [
    'app_id' => $cfg['app_id'],
    'method' => ($cfg['mode'] ?? 'qrpay') === 'pagepay' ? 'alipay.trade.page.pay' : 'alipay.trade.precreate',
    'format' => 'JSON', 'charset' => 'utf-8', 'sign_type' => 'RSA2',
    'timestamp' => date('Y-m-d H:i:s'), 'version' => '1.0',
    'notify_url' => base_url() . '/pay/notify?method=alipay',
    'biz_content' => $biz,
  ];
  $params['sign'] = alipay_sign($params, $cfg['private_key']);
  $gateway = $cfg['gateway'] ?? 'https://openapi.alipay.com/gateway.do';
  if (($cfg['mode'] ?? 'qrpay') === 'pagepay') return $gateway . '?' . http_build_query($params);
  // 当面付 precreate：走 API 拿 qr_code
  $resp = json_decode(http_get($gateway . '?' . http_build_query($params), 15, false), true);
  $r = $resp['alipay_trade_precreate_response'] ?? [];
  if (($r['code'] ?? '') === '10000' && !empty($r['qr_code'])) {
    // 存下二维码，跳中转扫码页
    db()->prepare("UPDATE orders SET trade_no=CONCAT('QR|', ?) WHERE no=?")->execute([$r['qr_code'], $no]);
    return (function_exists('sp') ? sp('/done?no=' . $no . '&qr=1') : '/shop/done?no=' . $no . '&qr=1');
  }
  error_log('[alipay] precreate fail: ' . json_encode($resp, JSON_UNESCAPED_UNICODE));
  return (function_exists('sp') ? sp('/') : '/shop/');
}

/* ---------- 微信 V2 统一下单（NATIVE 扫码） ---------- */
function wechat_build(string $no, float $amount, string $title, ?int $mid = null): string {
  if ($mid === null) {
    $q = db()->prepare('SELECT merchant_id FROM orders WHERE no=? LIMIT 1');
    $q->execute([$no]); $r0 = $q->fetch(); $mid = $r0 ? (int)$r0['merchant_id'] : 0;
  }
  $cfg = function_exists('mpay_config') ? mpay_config('wechat', $mid) : [];
  $p = [
    'appid' => $cfg['appid'], 'mch_id' => $cfg['mch_id'], 'nonce_str' => md5(uniqid((string)mt_rand(), true)),
    'out_trade_no' => $no, 'body' => mb_substr($title, 0, 60),
    'total_fee' => (int)round($amount * 100),
    'spbill_create_ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
    'notify_url' => base_url() . '/pay/notify?method=wechat',
    'trade_type' => 'NATIVE',
  ];
  $p['sign'] = wechat_sign($p, $cfg['api_key']);
  $xml = arr2xml($p);
  $resp = xml2arr(http_post_raw('https://api.mch.weixin.qq.com/pay/unifiedorder', $xml, ['Content-Type: text/xml']));
  if (($resp['return_code'] ?? '') === 'SUCCESS' && ($resp['result_code'] ?? '') === 'SUCCESS' && !empty($resp['code_url'])) {
    db()->prepare("UPDATE orders SET trade_no=CONCAT('WX|', ?) WHERE no=?")->execute([$resp['code_url'], $no]);
    return (function_exists('sp') ? sp('/done?no=' . $no . '&qr=1') : '/shop/done?no=' . $no . '&qr=1');
  }
  error_log('[wechat] unifiedorder fail: ' . json_encode($resp, JSON_UNESCAPED_UNICODE));
  return (function_exists('sp') ? sp('/') : '/shop/');
}
function wechat_sign(array $p, string $key): string {
  ksort($p); $qs = '';
  foreach ($p as $k=>$v) if ($v !== '' && $v !== null && $k !== 'sign') $qs .= ($qs?'&':'')."$k=$v";
  return strtoupper(md5($qs . '&key=' . $key));
}
function wechat_verify(array $d, array $cfg): bool {
  if (empty($d['sign']) || empty($cfg['api_key'])) return false;
  return hash_equals(wechat_sign(array_diff_key($d, ['sign'=>1]), $cfg['api_key']), (string)$d['sign']);
}
function wechat_orderquery(string $no, array $cfg): array {
  $p = ['appid'=>$cfg['appid'],'mch_id'=>$cfg['mch_id'],'out_trade_no'=>$no,'nonce_str'=>md5(uniqid((string)mt_rand(),true))];
  $p['sign'] = wechat_sign($p, $cfg['api_key']);
  return xml2arr(http_post_raw('https://api.mch.weixin.qq.com/pay/orderquery', arr2xml($p), ['Content-Type: text/xml']));
}
function arr2xml(array $a): string {
  $x = '<xml>';
  foreach ($a as $k=>$v) $x .= is_numeric($v) ? "<$k>$v</$k>" : "<$k><![CDATA[$v]]></$k>";
  return $x . '</xml>';
}

/* ---------- ezfp 易支付 V2 API（MD5 请求签名 + RSA 响应验签） ---------- */
function epay_api(string $path, array $extra = [], ?int $mid = null): array {
  /* 不传 mid 时按平台管理员自己的配置（余额查询/代付是平台方功能） */
  if ($mid === null) {
    $adm = db()->query('SELECT id FROM merchants WHERE is_admin=1 ORDER BY id ASC LIMIT 1')->fetch();
    $mid = $adm ? (int)$adm['id'] : 0;
  }
  $cfg = function_exists('mpay_config') ? mpay_config('epay', $mid) : [];
  if (empty($cfg['enabled']) || empty($cfg['api']) || empty($cfg['pid']) || empty($cfg['key']))
    return ['code' => -99, 'msg' => '未启用或未配置易支付'];
  $p = array_merge(['pid' => (string)$cfg['pid'], 'timestamp' => (string)time()], $extra);
  $p['sign'] = epay_sign($p, $cfg['key']);
  $p['sign_type'] = 'MD5';
  $raw = http_post_raw(rtrim($cfg['api'], '/') . $path, http_build_query($p), ['Content-Type: application/x-www-form-urlencoded']);
  $r = json_decode($raw, true);
  return is_array($r) ? $r : ['code' => -98, 'msg' => '网关无有效响应: ' . mb_substr($raw, 0, 100)];
}
/* 商户可用余额 */
/* 平台管理员的易支付配置（代付/提现是平台方功能） */
function epay_platform_cfg(): array {
  $adm = db()->query('SELECT id FROM merchants WHERE is_admin=1 ORDER BY id ASC LIMIT 1')->fetch();
  return function_exists('mpay_config') ? mpay_config('epay', $adm ? (int)$adm['id'] : 0) : [];
}
function epay_balance(): array {
  $r = epay_api('/api/transfer/balance');
  return ['ok' => ($r['code'] ?? -1) == 0, 'money' => $r['money'] ?? null, 'raw' => $r];
}
/* 发起提现（需平台开通代付） */
function epay_transfer(string $type, string $account, string $name, float $money, string $out_biz_no, string $remark = ''): array {
  $r = epay_api('/api/transfer/submit', [
    'type' => $type, 'account' => $account, 'name' => $name ?: '', 'money' => money($money),
    'out_biz_no' => $out_biz_no, 'remark' => $remark ?: '梦璃发卡网提现',
  ]);
  if (($r['sign_type'] ?? '') === 'RSA' && !empty($r['sign']) && !epay_verify($r, epay_platform_cfg()))
    return ['code' => -97, 'msg' => '转账响应验签失败'];
  return $r;
}
function epay_transfer_query(string $out_biz_no): array {
  $r = epay_api('/api/transfer/query', ['out_biz_no' => $out_biz_no]);
  if (($r['sign_type'] ?? '') === 'RSA' && !empty($r['sign']) && !epay_verify($r, epay_platform_cfg()))
    return ['code' => -97, 'msg' => '查询响应验签失败'];
  return $r;
}
