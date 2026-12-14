<?php
/* 支付宝 RSA2 签名/验签 */
function alipay_sign(array $params, string $privateKey): string {
  $key = normalize_key($privateKey, 'PRIVATE');
  ksort($params); $qs = '';
  foreach ($params as $k=>$v) { if ($v === '' || $v === null || $k === 'sign') continue; $qs .= ($qs?'&':'')."$k=$v"; }
  $res = openssl_pkey_get_private($key);
  if (!$res) return '';
  openssl_sign($qs, $sig, $res, OPENSSL_ALGO_SHA256);
  return base64_encode($sig);
}
function alipay_verify_notify(array $p, array $cfg): bool {
  if (empty($p['sign']) || empty($cfg['public_key'])) return false;
  $key = normalize_key($cfg['public_key'], 'PUBLIC');
  $sign = $p['sign']; unset($p['sign'], $p['sign_type']);
  ksort($p); $qs = '';
  foreach ($p as $k=>$v) { if ($v === '') continue; $qs .= ($qs?'&':'')."$k=$v"; }
  $res = openssl_pkey_get_public($key);
  if (!$res) return false;
  return openssl_verify($qs, base64_decode($sign), $res, OPENSSL_ALGO_SHA256) === 1;
}
function alipay_query(string $no, array $cfg): array {
  if (empty($cfg['app_id']) || empty($cfg['private_key']) || empty($cfg['public_key'])) {
    error_log('[alipay] query skipped: missing app_id/private_key/public_key');
    return [];
  }
  $biz = json_encode(['out_trade_no'=>$no]);
  $params = ['app_id'=>$cfg['app_id'],'method'=>'alipay.trade.query','format'=>'JSON','charset'=>'utf-8','sign_type'=>'RSA2',
    'timestamp'=>date('Y-m-d H:i:s'),'version'=>'1.0','biz_content'=>$biz];
  $params['sign'] = alipay_sign($params, $cfg['private_key']);
  if ($params['sign'] === '') { error_log('[alipay] query request sign failed'); return []; }
  $gateway = $cfg['gateway'] ?? 'https://openapi.alipay.com/gateway.do';
  $raw = http_get($gateway.'?'.http_build_query($params), 15, false);
  $resp = json_decode($raw, true);
  if (!is_array($resp)) { error_log('[alipay] query bad response'); return []; }
  $node = $resp['alipay_trade_query_response'] ?? [];
  if (!is_array($node)) return [];
  // 验证支付宝网关响应签名（RSA2：对响应节点原始 JSON 文本验签）
  $sign = (string)($resp['sign'] ?? '');
  if ($sign === '') { error_log('[alipay] query response missing sign'); return []; }
  $rawNode = alipay_json_node_raw((string)$raw, 'alipay_trade_query_response');
  if ($rawNode === null) { error_log('[alipay] query response node not found'); return []; }
  $pub = openssl_pkey_get_public(normalize_key((string)$cfg['public_key'], 'PUBLIC'));
  if (!$pub) { error_log('[alipay] query bad public key'); return []; }
  if (openssl_verify($rawNode, base64_decode($sign), $pub, OPENSSL_ALGO_SHA256) !== 1) {
    error_log('[alipay] query response sign fail');
    return [];
  }
  if (!empty($node['out_trade_no']) && (string)$node['out_trade_no'] !== $no) {
    error_log('[alipay] query response out_trade_no mismatch');
    return [];
  }
  return $node;
}
/* 从支付宝网关 JSON 中截取指定响应节点的原始 JSON 文本（签名对象） */
function alipay_json_node_raw(string $raw, string $key): ?string {
  $needle = '"' . $key . '"';
  $pos = strpos($raw, $needle);
  if ($pos === false) return null;
  $i = $pos + strlen($needle);
  $len = strlen($raw);
  while ($i < $len && ($raw[$i] === ':' || $raw[$i] === ' ' || $raw[$i] === "\t" || $raw[$i] === "\n" || $raw[$i] === "\r")) $i++;
  if ($i >= $len) return null;
  $start = $i;
  $depth = 0; $inStr = false; $esc = false;
  for (; $i < $len; $i++) {
    $ch = $raw[$i];
    if ($inStr) {
      if ($esc) { $esc = false; }
      elseif ($ch === '\\') { $esc = true; }
      elseif ($ch === '"') { $inStr = false; }
      continue;
    }
    if ($ch === '"') { $inStr = true; continue; }
    if ($ch === '{' || $ch === '[') { $depth++; }
    elseif ($ch === '}' || $ch === ']') {
      $depth--;
      if ($depth === 0) return substr($raw, $start, $i - $start + 1);
    }
  }
  return null;
}
function normalize_key(string $k, string $type): string {
  $k = trim($k);
  if (str_contains($k, '-----BEGIN')) return $k;
  $body = chunk_split(preg_replace('/\s+/', '', $k), 64, "\n");
  if ($type === 'PRIVATE') return "-----BEGIN RSA PRIVATE KEY-----\n$body-----END RSA PRIVATE KEY-----\n";
  return "-----BEGIN PUBLIC KEY-----\n$body-----END PUBLIC KEY-----\n";
}
